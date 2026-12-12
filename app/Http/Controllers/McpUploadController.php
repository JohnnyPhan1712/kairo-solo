<?php

namespace App\Http\Controllers;

use App\Models\Page;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use App\Services\AuditService;
use App\Services\DocumentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

/**
 * Nhận tệp qua link của tool MCP `create_upload_link` (2026-12-01, `docs/agent/nghiep-vu/14-mcp.md`). Ngoài nhóm web (curl không có phiên,
 * CSRF): link ký là chìa khóa, nên kiểm chữ ký, hạn, mã chưa dùng, rồi kiểm lại tài khoản và quyền như lúc xin link.
 */
class McpUploadController extends Controller
{
    public const KEY = 'mcp-upload:';

    public const MINUTES = 10;

    private const IMAGES = ['image/png', 'image/jpeg', 'image/gif', 'image/webp'];

    public function __invoke(Request $request, string $token, DocumentService $docs, AuditService $audit): JsonResponse
    {
        $request->headers->set('Accept', 'application/json'); // curl: lỗi trả JSON, không chuyển hướng
        abort_unless($request->hasValidSignature(), 403, 'This upload link is invalid or has expired.');
        $gone = 'This upload link was already used or has expired: call create_upload_link for a new one.';
        $grant = Cache::get(self::KEY.$token);
        abort_unless(is_array($grant), 410, $gone);

        $user = User::find($grant['user']);
        abort_if(! $user || $user->is_locked, 403, 'This account cannot upload.');
        $owner = match ($grant['type']) {
            'task' => Task::find($grant['id']),
            'page' => Page::find($grant['id']),
            'project' => Project::find($grant['id']),
            default => $user, // My files của chính người xin link
        };
        $allowed = $owner instanceof User || ($owner && $user->can($owner instanceof Project ? 'edit' : 'update', $owner));
        abort_unless($allowed, 403, 'You can no longer add files here.');

        $request->validate(['file' => ['required', 'file']]);
        $file = $request->file('file');
        if ($grant['inline'] && ! in_array($file->getMimeType(), self::IMAGES, true)) {
            abort(422, 'Inline uploads take png, jpeg, gif or webp images only.');
        }
        // dùng một lần, tiêu mã sau khi tệp qua kiểm (gửi thiếu tệp thì gửi lại được): khóa để hai lần gửi cùng lúc chỉ một lần có mã
        abort_unless(Cache::lock(self::KEY.$token.':lock', 10)->get(fn () => Cache::pull(self::KEY.$token)), 410, $gone);

        $out = [];
        // closure thường (không dùng fn): fn chụp $out theo giá trị nên kết quả không ra ngoài được
        $audit->as($user, function () use ($docs, $audit, $owner, $user, $file, $grant, &$out) {
            $audit->batch(function () use ($docs, $audit, $owner, $user, $file, $grant, &$out) {
                $attachment = $docs->upload($owner, $user, $file, $grant['inline']);
                $out = ['attachment_id' => $attachment->id, 'name' => $attachment->name, 'url' => route('attachments.show', $attachment, false), 'batch_id' => $audit->batchId()];
            });
        });

        return response()->json($out, 201);
    }
}
