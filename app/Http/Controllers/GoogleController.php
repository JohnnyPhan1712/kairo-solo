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
    public function __construct(private GoogleService $google) {}

    public function connect(Request $request): RedirectResponse
    {
        if (! config('services.google.client_id') || ! config('services.google.client_secret')) {
            return redirect('/my-tasks?view=meetings')->with('status', ['kind' => 'error', 'text' => 'Google sign-in is not set up on this server (GOOGLE_CLIENT_ID).']);
        }
        $state = Str::random(40);
        $request->session()->put('google_state', $state);

        return redirect()->away($this->google->authUrl($state));
    }

    /** Google gửi về ?code=&state= (hoặc ?error=access_denied khi người dùng bấm Hủy). */
    public function callback(Request $request): RedirectResponse
    {
        $state = $request->session()->pull('google_state');
        if (! $state || ! is_string($request->query('state')) || ! hash_equals($state, $request->query('state'))) {
            return redirect('/my-tasks?view=meetings')->with('status', ['kind' => 'error', 'text' => 'That Google sign-in link expired. Try connecting again.']);
        }
        if ($request->query('error') || ! is_string($request->query('code'))) {
            return redirect('/my-tasks?view=meetings')->with('status', 'Google Meet was not connected');
        }
        try {
            $c = $this->google->connect($request->user(), $request->query('code'));
        } catch (ValidationException $e) {
            return redirect('/my-tasks?view=meetings')->with('status', ['kind' => 'error', 'text' => $e->getMessage()]);
        }

        return redirect('/my-tasks?view=meetings&tab=previous')->with('status', "Google Meet connected ({$c->email}). New transcripts show up here a few minutes after a call.");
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
