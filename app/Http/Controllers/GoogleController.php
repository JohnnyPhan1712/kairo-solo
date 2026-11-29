<?php

namespace App\Http\Controllers;

use App\Jobs\PushGoogleCalendar;
use App\Models\GoogleConnection;
use App\Services\GoogleCalendarPushService;
use App\Services\GoogleCalendarService;
use App\Services\GoogleService;
use App\Services\IcsSyncService;
use App\Services\ReconnectNeeded;
use Illuminate\Http\JsonResponse;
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

    /**
     * 2026-11-29: `?return=` là đường dẫn nội bộ (một `/` đầu, không `//`, `\`, khoảng trắng; không trỏ lại /google/) thì trả về,
     * không thì null: chống open redirect và vòng lặp xin quyền.
     */
    private function safeReturn(Request $request): ?string
    {
        $r = $request->query('return');

        return is_string($r) && strlen($r) <= 500 && preg_match('#^/(?![/\\\\]|google/)[^\s\\\\]*$#D', $r) ? $r : null;
    }

    /** 2026-11-29: `?drive=1&return=/đường-dẫn` xin riêng quyền Drive (Picker) rồi quay về đúng trang đang mở. */
    public function connect(Request $request): RedirectResponse
    {
        $back = $this->safeReturn($request) ?? self::BACK[is_string($request->query('back')) ? $request->query('back') : ''] ?? self::BACK['meetings'];
        if (! config('services.google.client_id') || ! config('services.google.client_secret')) {
            return redirect($back)->with('status', ['kind' => 'error', 'text' => 'Google sign-in is not set up on this server (GOOGLE_CLIENT_ID).']);
        }
        $state = Str::random(40);
        $request->session()->put('google_state', $state);
        $request->session()->put('google_back', $back);

        return redirect()->away($this->google->authUrl($state, $request->boolean('drive') ? [GoogleService::DRIVE_SCOPE] : GoogleService::SCOPES));
    }

    /**
     * 2026-11-29: token ngắn hạn cho Google Picker (chỉ chính chủ, không bao giờ trả refresh token). Chưa kết nối, chưa cho
     * quyền Drive hoặc cần kết nối lại thì 409 kèm URL xin quyền (trình duyệt chuyển sang đó, xong quay về `return`).
     */
    public function driveToken(Request $request): JsonResponse
    {
        if (! config('services.google.api_key') || ! config('services.google.app_id')) {
            return response()->json(['message' => 'Google Drive is not set up on this server (GOOGLE_API_KEY).'], 503);
        }
        $c = GoogleConnection::where('user_id', $request->user()->id)->first();
        $connect = fn () => response()->json(['connect' => '/google/connect?'.http_build_query(['drive' => 1, 'return' => $this->safeReturn($request) ?? '/'])], 409);
        if (! $c || $c->needs_reconnect || ! $c->allows(GoogleService::DRIVE_SCOPE)) {
            return $connect();
        }
        try {
            $token = $this->google->accessToken($c);
        } catch (ReconnectNeeded) {
            return $connect();
        } catch (RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 502);
        }

        return response()->json(['token' => $token, 'apiKey' => config('services.google.api_key'), 'appId' => config('services.google.app_id')])
            ->header('Cache-Control', 'no-store');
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
     * 2026-11-27: bật, tắt ghi Due lên lịch chính. Bật: nguồn link iCal của lịch chính chuyển sang Calendar API
     * trước (file iCal không mang dấu Kairo, đọc vào sẽ trùng), rồi job ghi (nhiều sự kiện thì lâu hơn một request). Tắt: xóa ngay
     * các sự kiện Kairo đã ghi; lỗi thì để bật lại như cũ để còn dọn được.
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
                $list = $c->allows(GoogleService::CALENDAR_LIST_SCOPE) ? $calendar->calendars($user) : null;
                $primary = mb_strtolower($list ? (collect($list)->firstWhere('primary', true)['id'] ?? $c->email) : $c->email);
                $user->calendarSources()->with('user')->get()->filter(fn ($s) => ! $s->google_calendar_id && IcsSyncService::googleId($s->url) === $primary)
                    ->each(fn ($s) => $ics->switchToGoogle($s, $list));
                $c->update(['push_calendar' => true]);
                PushGoogleCalendar::send($user->id);

                return back()->with('status', 'Kairo is adding your due dates to Google Calendar. They show up in a minute or so.');
            }
            $c->update(['push_calendar' => false]);
            [, , $removed] = $push->reconcile($user);
        } catch (RuntimeException $e) {
            $on || $c->update(['push_calendar' => true]);

            return back()->with('status', ['kind' => 'error', 'text' => $e->getMessage()]);
        }

        return back()->with('status', "Removed $removed Kairo events from Google Calendar.");
    }

    public function disconnect(Request $request, GoogleCalendarPushService $push): RedirectResponse
    {
        $c = GoogleConnection::where('user_id', $request->user()->id)->first();
        if ($c) {
            // dọn sự kiện Kairo trước khi mất quyền; không dọn được thì giữ kết nối (ngắt rồi Kairo không xóa được nữa)
            if ($push->enabled($c)) {
                $c->update(['push_calendar' => false]);
                try {
                    $push->reconcile($request->user());
                } catch (RuntimeException $e) {
                    $c->update(['push_calendar' => true]);

                    return back()->with('status', ['kind' => 'error', 'text' => 'Kairo could not remove its events from your Google Calendar ('.$e->getMessage().'). Google is still connected; try again.']);
                }
            }
            $this->google->disconnect($c);
        }

        return back()->with('status', 'Google disconnected');
    }
}
