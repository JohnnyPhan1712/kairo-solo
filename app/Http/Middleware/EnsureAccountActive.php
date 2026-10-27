<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Module Tài khoản (UC01–UC03). Phụ trách: Phát.
 * Chặn tài khoản bị khóa (BR31). Chưa đăng ký trong bootstrap/app.php.
 */
class EnsureAccountActive
{
    public function handle(Request $request, Closure $next): Response
    {
        return $next($request);
    }
}
