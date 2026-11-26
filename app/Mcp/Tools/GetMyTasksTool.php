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

#[Name('get_my_tasks')]
#[Description('List tasks assigned to the user (My tasks) across all projects, including subtasks (parent_id set), incomplete first, by due date. Also returns the user\'s own My tasks fields (section included) for field_values.')]
#[IsReadOnly]
class GetMyTasksTool extends KairoTool
{
    public function handle(Request $request): ResponseFactory
    {
        $user = $this->user($request);
        $done = $request->validate(['include_completed' => 'nullable|boolean'])['include_completed'] ?? false;
        $query = Task::visibleTo($user)->where('assignee_id', $user->id)->when(! $done, fn ($q) => $q->where('status', Task::TODO));

        return Response::structured(['fields' => $this->fields($user, $user)] + $this->briefTasks($query, $this->limit($request), $user));
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'include_completed' => $schema->boolean()->description('Also return completed tasks (default false)'),
            'limit' => self::limitSchema($schema),
        ];
    }
}
