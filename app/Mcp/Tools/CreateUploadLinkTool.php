<?php

namespace App\Mcp\Tools;

use App\Http\Controllers\McpUploadController;
use App\Models\Page;
use App\Models\Task;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;

/**
 * 2026-12-01 (`docs/agent/nghiep-vu/14-mcp.md`): agent có shell tải tệp trên máy lên mà nội dung không đi qua AI. Trả link ký, sống 10 phút,
 * nhận đúng một tệp (mã dùng một lần trong Cache); McpUploadController kiểm lại quyền lúc tải lên.
 */
#[Name('create_upload_link')]
#[Description('Get a one-time link to upload a file from this computer, for agents that can run a shell: run the returned curl command with the file path. The link takes one file and expires after 10 minutes. Give one of task_id, page_id, project_id (none = the user\'s My tasks Documents). Set inline = true for an image (png, jpeg, gif, webp) to show inside a page or a task description: it is not listed under Attachments; write ![](url) with the url the upload returns. The upload returns a batch_id that can be passed to undo.')]
class CreateUploadLinkTool extends KairoTool
{
    public function handle(Request $request): ResponseFactory
    {
        $user = $this->user($request);
        $inline = (bool) ($request->validate(['inline' => 'nullable|boolean'])['inline'] ?? false);
        $owner = $this->attachmentOwner($request, $user, 'update');
        if ($inline && ! $owner instanceof Task && ! $owner instanceof Page) {
            throw ValidationException::withMessages(['inline' => 'Inline images go into a task description or a page: give task_id or page_id.']);
        }

        $token = Str::random(40);
        $expires = now()->addMinutes(McpUploadController::MINUTES);
        Cache::put(McpUploadController::KEY.$token, ['user' => $user->id, 'type' => $owner->getMorphClass(), 'id' => $owner->getKey(), 'inline' => $inline], $expires);
        $url = URL::temporarySignedRoute('mcp.upload', $expires, ['token' => $token]);

        return Response::structured([
            'url' => $url,
            'expires_at' => $expires->copy()->tz($user->timezone)->format('Y-m-d\TH:i'),
            'command' => 'curl -sS -F "file=@<path to the file>" "'.$url.'"',
        ]);
    }

    public function schema(JsonSchema $schema): array
    {
        return self::ownerSchema($schema) + [
            'inline' => $schema->boolean()->description('true for an image to show inside a page or a task description (not listed under Attachments)'),
        ];
    }
}
