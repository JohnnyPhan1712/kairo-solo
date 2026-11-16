<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Đợt 25: Settings là hộp nổi như Asana (components/settings-dialog). Các trang cũ chỉ còn trả phần thân khi hộp tải
 * (?partial=1, <x-app-shell> in mỗi slot); mở thẳng link cũ (email nhắc việc, dấu trang) thì về My tasks kèm hộp ở đúng mục.
 */
class SettingsPage
{
    public function handle(Request $request, Closure $next, string $section): Response
    {
        if ($request->isMethod('GET') && ! $request->boolean('partial') && ! $request->wantsJson()) {
            return redirect('/my-tasks?'.http_build_query(['settings' => $section] + $request->query()));
        }

        return $next($request);
    }
}
