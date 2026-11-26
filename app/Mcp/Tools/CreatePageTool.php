<?php

namespace App\Mcp\Tools;

use App\Models\User;
use App\Services\AuditService;
use App\Services\DocumentService;
use App\Support\PageMarkdown;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Validation\ValidationException;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;

#[Name('create_page')]
#[Description('Create a page from Markdown (GFM tables and checklists, $x$ and $$x$$ for math; links must be http(s); images only from Kairo (/attachments/<id>), other images become links; up to 60,000 characters) in a project or in the user\'s My tasks. To update an old document: get_page, write the new version, create_page with based_on (same place, category and icon, images copied, title "<old title> (updated <date>)" unless given), let the user check it, then delete_page the old one with replaced_by. The batch_id can be passed to undo.')]
class CreatePageTool extends KairoTool
{
    /** Markdown dày (nhiều mark) cần ~1 KB bộ nhớ mỗi ký tự khi đọc: 60 KB vẫn dưới 128 MB của PHP (rà soát bảo mật 2b). */
    const MAX_MARKDOWN = 60000;

    /** Như DocumentController::maxContent (S5): nội dung page tối đa 1 MB. */
    public static function checkSize(array $content): void
    {
        if (strlen(json_encode($content)) > 1048576) {
            throw ValidationException::withMessages(['markdown' => 'The page would be too large (max 1 MB).']);
        }
    }

    public function handle(Request $request, DocumentService $docs, AuditService $audit): ResponseFactory
    {
        $user = $this->user($request);
        $in = $request->validate(['markdown' => 'required|string|max:'.self::MAX_MARKDOWN, 'title' => 'nullable|string|max:255',
            'project_id' => 'nullable|integer', 'based_on' => 'nullable|integer']);
        $old = isset($in['based_on']) ? $this->findPage($in['based_on'], $user) : null;
        if ($old?->meeting()->exists()) {
            throw ValidationException::withMessages(['based_on' => 'Meeting minutes are kept with their meeting; create a new page without based_on.']);
        }
        if ($old && isset($in['project_id']) && $in['project_id'] !== $old->project_id) {
            throw ValidationException::withMessages(['project_id' => 'A page based on another one goes in the same place; leave project_id out.']);
        }
        $owner = $old ? ($old->project ?? $old->user) : (($in['project_id'] ?? null) ? $this->findProject($in['project_id'], $user) : $user);
        // như DocumentController::storePage: Biên tập dự án, hoặc My tasks của chính mình
        if (! $owner || ($owner instanceof User ? $owner->id !== $user->id : $user->cannot('edit', $owner))) {
            throw ValidationException::withMessages(['project_id' => 'You cannot add pages there.']);
        }
        $content = PageMarkdown::fromMarkdown($in['markdown']);
        self::checkSize($content);
        $title = trim($in['title'] ?? '') ?: ($old ? $old->title.' (updated '.now($user->timezone)->format('j M').')' : 'Untitled page');

        $page = null;
        $batch = $audit->batch(function () use ($docs, $owner, $user, $old, $content, $title, &$page) {
            $page = $docs->createPage($owner, $user, ['title' => $title, 'icon' => $old?->icon, 'content' => $content]);
            if ($old) { // ảnh trong văn bản của page cũ chép sang để page mới không mất ảnh khi page cũ bị xóa
                $page->fill(['category' => $old->category, 'wide' => $old->wide, 'based_on_id' => $old->id, 'content' => $docs->copyInlineImages($old, $page, $user, $content)]);
            }
            $page->content_text = PageMarkdown::text($page->content);
            $page->save();
        });

        return Response::structured(['page' => ['id' => $page->id, 'title' => $page->title, 'place' => $page->project?->only('id', 'name') ?? 'My tasks'], 'batch_id' => $batch]);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'markdown' => $schema->string()->description('The page content')->required(),
            'title' => $schema->string(),
            'project_id' => $schema->integer()->description('Omit for My tasks, or when using based_on'),
            'based_on' => $schema->integer()->description('Id of the page this one replaces'),
        ];
    }
}
