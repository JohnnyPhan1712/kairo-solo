<?php

namespace App\Http\Controllers;

use App\Models\GoogleConnection;
use App\Services\GoogleService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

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

    public function disconnect(Request $request): RedirectResponse
    {
        $c = GoogleConnection::where('user_id', $request->user()->id)->first();
        if ($c) {
            $this->google->disconnect($c);
        }

        return back()->with('status', 'Google Meet disconnected');
    }
}
