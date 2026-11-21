<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/** 2026-11-21: tài khoản do quản trị viên cấp (mật khẩu tự sinh gửi qua email) phải đặt mật khẩu mới trước khi dùng. */
class EnsurePasswordChanged
{
    public function handle(Request $request, Closure $next)
    {
        if ($request->user()?->must_change_password && ! $request->routeIs('password.first', 'password.first.store', 'logout')) {
            return $request->expectsJson()
                ? response()->json(['message' => 'Choose a new password first.'], 403)
                : redirect()->route('password.first');
        }

        return $next($request);
    }
}
