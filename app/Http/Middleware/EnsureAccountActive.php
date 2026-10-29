<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/** BR31: tài khoản vừa bị khóa thì các session đang mở bị chấm dứt ở request kế tiếp. */
class EnsureAccountActive
{
    public function handle(Request $request, Closure $next)
    {
        if ($request->user()?->is_locked) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->withErrors(['email' => 'This account has been locked. Contact an administrator.']);
        }

        return $next($request);
    }
}
