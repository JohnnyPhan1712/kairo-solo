<?php

namespace App\Mcp\Tools;

use App\Models\Task;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('search_tasks')]
#[Description('Search tasks (and subtasks) the user can see by words in the title, optionally within one project or only tasks assigned to the user.')]
#[IsReadOnly]
class SearchTasksTool extends KairoTool
{
    public function handle(Request $request): ResponseFactory
    {
        $user = $this->user($request);
        $in = $request->validate([
            'query' => 'required|string|max:100', 'project_id' => 'nullable|integer',
            'assigned_to_me' => 'nullable|boolean', 'include_completed' => 'nullable|boolean',
        ]);
        $query = Task::visibleTo($user)
            ->where('title', 'like', '%'.addcslashes(trim($in['query']), '\\%_').'%') // thoát \ % _ như SearchController
            ->when($in['project_id'] ?? null, fn ($q, $id) => $q->where('project_id', $id))
            ->when($in['assigned_to_me'] ?? false, fn ($q) => $q->where('assignee_id', $user->id))
            ->when(! ($in['include_completed'] ?? false), fn ($q) => $q->where('status', Task::TODO));

        return Response::structured($this->briefTasks($query, $this->limit($request, 20), $user));
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'query' => $schema->string()->description('Words in the task title')->required(),
            'project_id' => $schema->integer()->description('Only tasks of this project'),
            'assigned_to_me' => $schema->boolean()->description('Only tasks assigned to the user'),
            'include_completed' => $schema->boolean()->description('Also return completed tasks (default false)'),
            'limit' => self::limitSchema($schema)->description('Max items to return (1-100, default 20)'),
        ];
    }
}
