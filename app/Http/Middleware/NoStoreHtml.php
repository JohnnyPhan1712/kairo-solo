<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/** Trang HTML không được lưu cache: với `no-cache` mặc định, Chrome vẫn dùng lại bản cũ khi bấm back (hiện giao diện đã bỏ). */
class NoStoreHtml
{
    public function handle(Request $request, Closure $next)
    {
        $response = $next($request);
        if (str_starts_with((string) $response->headers->get('Content-Type'), 'text/html')) {
            $response->headers->set('Cache-Control', 'no-store, private');
        }

        return $response;
    }
}
