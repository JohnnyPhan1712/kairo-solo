<?php

namespace App\Mcp\Tools;

use App\Services\ProjectService;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('list_projects')]
#[Description('List projects the user is a member of, with their role (owner, editor, viewer). Archived projects are read-only and listed last. Also lists the user\'s own project templates for create_project.')]
#[IsReadOnly]
class ListProjectsTool extends KairoTool
{
    public function handle(Request $request, ProjectService $projects): ResponseFactory
    {
        $rows = $projects->listFor($this->user($request))
            ->map(fn ($p) => array_intersect_key($p, array_flip(['id', 'name', 'role', 'starred', 'archived', 'status', 'due_date', 'owner', 'members'])));

        return Response::structured(['projects' => $rows->take(self::MAX)->values()->all(), 'truncated' => $rows->count() > self::MAX,
            'templates' => $this->user($request)->projectTemplates()->latest('updated_at')->get(['id', 'name'])->toArray()]); // cho create_project
    }
}
