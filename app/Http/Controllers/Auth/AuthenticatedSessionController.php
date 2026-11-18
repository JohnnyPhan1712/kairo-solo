<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuthenticatedSessionController extends Controller
{
    /**
     * Display the login view.
     */
    public function create(): View
    {
        return view('auth.login');
    }

    /** Đợt 26: email đã có tài khoản chưa (Log in chưa có thì sang Sign up, Sign up có rồi thì sang Log in). */
    public function check(Request $request): JsonResponse
    {
        abort_unless(config('app.registration'), 404); // S3: tắt đăng ký thì không cho dò email nào có tài khoản
        $email = $request->validate(['email' => ['required', 'string', 'email', 'max:255']])['email'];

        return response()->json(['exists' => User::where('email', mb_strtolower($email))->exists()]);
    }

    /**
     * Handle an incoming authentication request.
     */
    public function store(LoginRequest $request): RedirectResponse
    {
        $request->authenticate();

        $request->session()->regenerate();

        return redirect()->intended(route('schedule', absolute: false));
    }

    /**
     * Destroy an authenticated session.
     */
    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();

        return redirect('/');
    }
}
