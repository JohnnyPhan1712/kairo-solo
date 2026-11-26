<?php

namespace App\Mcp\Tools;

use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('list_pages')]
#[Description('List the pages (documents) of a project, or of the user\'s My tasks without project_id, most recently edited first. Read one with get_page. Meeting minutes are not listed.')]
#[IsReadOnly]
class ListPagesTool extends KairoTool
{
    public function handle(Request $request): ResponseFactory
    {
        $user = $this->user($request);
        $id = $request->validate(['project_id' => 'nullable|integer|min:1'])['project_id'] ?? null;
        $owner = $id ? $this->findProject($id, $user) : $user;
        $limit = $this->limit($request);
        // như DocumentController::index: biên bản họp đi theo meeting
        $rows = $owner->pages()->whereDoesntHave('meeting')->with('creator:id,name')->orderByDesc('updated_at')->limit($limit + 1)->get();

        return Response::structured([
            'pages' => $rows->take($limit)->map(fn ($p) => ['id' => $p->id, 'title' => $p->title, 'category' => $p->category,
                'created_by' => $p->creator?->name, 'updated_at' => $p->updated_at?->toIso8601String(), 'excerpt' => mb_substr($p->content_text ?? '', 0, 200)])->values()->all(),
            'truncated' => $rows->count() > $limit,
        ]);
    }

    public function schema(JsonSchema $schema): array
    {
        return ['project_id' => $schema->integer()->description('Omit for My tasks'), 'limit' => self::limitSchema($schema)];
    }
}
