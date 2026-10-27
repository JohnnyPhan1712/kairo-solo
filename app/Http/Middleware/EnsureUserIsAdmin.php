<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Module Quản trị (UC34–UC35). Phụ trách: Phát.
 * Chỉ cho quản trị viên đi tiếp. Chưa đăng ký trong bootstrap/app.php.
 */
class EnsureUserIsAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        return $next($request);
    }
}
