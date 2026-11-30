<?php

namespace App\Mcp\Tools;

use App\Services\AuditService;
use App\Services\DocumentService;
use App\Support\PageMarkdown;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Validation\ValidationException;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;

#[Name('update_page')]
#[Description('Rename a page and/or add Markdown at its end. It never rewrites existing content: to rewrite a page, use create_page with based_on. Adding is refused while someone has the page open for editing. The batch_id can be passed to undo.')]
class UpdatePageTool extends KairoTool
{
    public function handle(Request $request, DocumentService $docs, AuditService $audit): ResponseFactory
    {
        $user = $this->user($request);
        $in = $request->validate(['page_id' => 'required|integer', 'title' => 'sometimes|string|max:255',
            'append_markdown' => 'sometimes|string|max:'.CreatePageTool::MAX_MARKDOWN]);
        $page = $this->findPage($in['page_id'], $user);
        if ($user->cannot('update', $page)) {
            throw ValidationException::withMessages(['page_id' => 'You cannot edit this page.']);
        }
        // Ai đang mở page để sửa thì không ghi vào nội dung họ đang soạn (stop: không ghi mình là người đang sửa)
        $others = isset($in['append_markdown']) ? $docs->editing($page, $user, true) : [];
        if ($others) {
            throw ValidationException::withMessages(['page_id' => implode(', ', $others).' is editing this page now. Try again later.']);
        }
        $data = array_intersect_key($in, ['title' => 0]);
        if (isset($in['append_markdown'])) {
            $blocks = array_values(array_filter($page->content['content'] ?? [], fn ($b) => $b !== ['type' => 'paragraph'])); // bỏ đoạn trống
            $content = ['type' => 'doc', 'content' => [...$blocks, ...PageMarkdown::fromMarkdown($in['append_markdown'])['content']]];
            CreatePageTool::checkSize($content);
            $data += ['content' => $content, 'content_text' => PageMarkdown::text($content), 'version' => $page->version];
        }
        try {
            $batch = $audit->batch(fn () => $docs->updatePage($page, $user, $data));
        } catch (HttpResponseException) { // BR05.02: có người vừa lưu giữa lúc đọc và ghi
            throw ValidationException::withMessages(['page_id' => 'This page was just changed. Try again.']);
        }

        return Response::structured(['page' => ['id' => $page->id, 'title' => $page->title], 'batch_id' => $batch]);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'page_id' => $schema->integer()->required(),
            'title' => $schema->string(),
            'append_markdown' => $schema->string()->description('Markdown added after the current content'),
        ];
    }
}
