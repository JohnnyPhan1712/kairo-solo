<?php

namespace App\Http\Controllers;

use App\Models\GoogleConnection;
use App\Services\GoogleCalendarPushService;
use App\Services\GoogleCalendarService;
use App\Services\GoogleService;
use App\Services\IcsSyncService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;

/** 2026-11-26, Meeting bước 4: Kết nối / ngắt kết nối Google Meet. Không có Policy: chỉ đụng kết nối của người đăng nhập. */
class GoogleController extends Controller
{
    /** 2026-11-27: trang quay về sau khi Google trả lời (`?back=`); chỉ các trang này, không nhận URL tùy ý (open redirect). */
    const BACK = ['meetings' => '/my-tasks?view=meetings', 'apps' => '/settings/apps', 'calendars' => '/calendar-sources'];

    public function __construct(private GoogleService $google) {}

    public function connect(Request $request): RedirectResponse
    {
        $back = self::BACK[(string) $request->query('back')] ?? self::BACK['meetings'];
        if (! config('services.google.client_id') || ! config('services.google.client_secret')) {
            return redirect($back)->with('status', ['kind' => 'error', 'text' => 'Google sign-in is not set up on this server (GOOGLE_CLIENT_ID).']);
        }
        $state = Str::random(40);
        $request->session()->put('google_state', $state);
        $request->session()->put('google_back', $back);

        return redirect()->away($this->google->authUrl($state));
    }

    /** Google gửi về ?code=&state= (hoặc ?error=access_denied khi người dùng bấm Hủy). */
    public function callback(Request $request): RedirectResponse
    {
        $state = $request->session()->pull('google_state');
        $back = $request->session()->pull('google_back', self::BACK['meetings']);
        if (! $state || ! is_string($request->query('state')) || ! hash_equals($state, $request->query('state'))) {
            return redirect($back)->with('status', ['kind' => 'error', 'text' => 'That Google sign-in link expired. Try connecting again.']);
        }
        if ($request->query('error') || ! is_string($request->query('code'))) {
            return redirect($back)->with('status', 'Google was not connected');
        }
        try {
            $c = $this->google->connect($request->user(), $request->query('code'));
        } catch (ValidationException $e) {
            return redirect($back)->with('status', ['kind' => 'error', 'text' => $e->getMessage()]);
        }

        return redirect($back)->with('status', "Google connected ({$c->email}).");
    }

    /**
     * 2026-11-27: bật, tắt ghi Due + Planned có giờ lên lịch chính. Bật: nguồn link iCal của lịch chính chuyển sang Calendar API
     * trước (file iCal không mang dấu Kairo, đọc vào sẽ trùng); lỗi thì không bật. Tắt: xóa các sự kiện Kairo đã ghi.
     */
    public function push(Request $request, IcsSyncService $ics, GoogleCalendarService $calendar, GoogleCalendarPushService $push): RedirectResponse
    {
        $user = $request->user();
        $c = GoogleConnection::where('user_id', $user->id)->firstOrFail();
        $on = $request->boolean('on');
        try {
            if ($on) {
                if (! $c->allows(GoogleService::CALENDAR_WRITE_SCOPE)) {
                    throw new RuntimeException('Allow Kairo to write to your Google Calendar first (Allow the rest).');
                }
                $primary = mb_strtolower($c->allows(GoogleService::CALENDAR_LIST_SCOPE)
                    ? (collect($calendar->calendars($user))->firstWhere('primary', true)['id'] ?? $c->email) : $c->email);
                $user->calendarSources()->get()->filter(fn ($s) => ! $s->google_calendar_id && IcsSyncService::googleId($s->url) === $primary)
                    ->each(fn ($s) => $ics->switchToGoogle($s));
            }
            $c->update(['push_calendar' => $on]);
            [$added, , $removed] = $push->reconcile($user);
        } catch (RuntimeException $e) {
            return back()->with('status', ['kind' => 'error', 'text' => $e->getMessage()]);
        }

        return back()->with('status', $on ? "Google Calendar now shows your Due and Planned times ($added added)." : "Removed $removed Kairo events from Google Calendar.");
    }

    public function disconnect(Request $request, GoogleCalendarPushService $push): RedirectResponse
    {
        $c = GoogleConnection::where('user_id', $request->user()->id)->first();
        if ($c) {
            if ($c->push_calendar) { // dọn sự kiện Kairo trước khi mất quyền; lỗi mạng thì vẫn ngắt
                $c->update(['push_calendar' => false]);
                try {
                    $push->reconcile($request->user());
                } catch (RuntimeException) {
                }
            }
            $this->google->disconnect($c);
        }

        return back()->with('status', 'Google disconnected');
    }
}
