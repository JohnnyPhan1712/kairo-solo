<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/**
 * Trang HTML và JSON thuộc nhóm web không được lưu HTTP disk cache và tách theo `Vary: Accept`:
 * tránh Chrome khôi phục tab bị giải phóng RAM (Memory Saver) hoặc bấm Back bằng bản JSON cũ
 * của cùng URL do `live-sync`/`organize.js` gọi nền với `Accept: application/json`.
 */
class NoStoreHtml
{
    public function handle(Request $request, Closure $next)
    {
        $response = $next($request);
        $contentType = (string) $response->headers->get('Content-Type');
        if (str_starts_with($contentType, 'text/html') || str_starts_with($contentType, 'application/json')) {
            $response->headers->set('Cache-Control', 'no-store, private');
            $response->setVary('Accept', false);
        }

        return $response;
    }
}
