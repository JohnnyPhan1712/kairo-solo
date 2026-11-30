<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Module Quản trị (UC13.01–UC13.02): chỉ quản trị viên đi tiếp, người khác 403. Bí danh `admin` ở bootstrap/app.php. */
class EnsureUserIsAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless($request->user()?->isAdmin(), 403);

        return $next($request);
    }
}
