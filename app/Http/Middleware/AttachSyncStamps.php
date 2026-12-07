<?php

namespace App\Http\Middleware;

use App\Services\SyncService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Đẩy các phạm vi sync_stamps vừa đổi trong request ghi và gắn header X-Sync-Stamps cho chính tab đang gửi request,
 * để trình duyệt biết phiên bản do chính mình vừa tạo và không tự tải lại dữ liệu của chính mình ở nhịp poll tiếp theo.
 */
class AttachSyncStamps
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (! $request->isMethodSafe() && $response->getStatusCode() < 500) {
            $sync = app(SyncService::class);
            if ($sync->hasPending()) {
                $uid = $request->user()?->id;
                $stamps = $sync->flush($uid);
                if ($uid && $stamps) {
                    $response->headers->set('X-Sync-Stamps', json_encode($stamps, JSON_THROW_ON_ERROR));
                }
            }
        }

        return $response;
    }
}
