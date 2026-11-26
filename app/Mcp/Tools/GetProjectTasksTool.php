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

#[Name('get_project_tasks')]
#[Description('List top-level tasks of a project (subtasks are in get_task), plus its members (id, name, role) so you know who tasks can be assigned to, and its fields (section included, with option ids) for field_values. Viewers cannot be assignees.')]
#[IsReadOnly]
class GetProjectTasksTool extends KairoTool
{
    public function handle(Request $request): ResponseFactory
    {
        $user = $this->user($request);
        $in = $request->validate(['project_id' => 'required|integer', 'include_completed' => 'nullable|boolean']);
        $project = $this->findProject($in['project_id'], $user);
        $query = Task::where('project_id', $project->id)->whereNull('parent_id')
            ->when(! ($in['include_completed'] ?? false), fn ($q) => $q->where('status', Task::TODO));

        return Response::structured([
            'project' => $project->only('id', 'name') + ['archived' => (bool) $project->archived_at, 'role' => $project->roleOf($user)],
            'members' => $project->members()->with('user:id,name')->get()
                ->map(fn ($m) => ['id' => $m->user_id, 'name' => $m->user?->name, 'role' => $m->role])->all(),
            'fields' => $this->fields($project, $user),
        ] + $this->briefTasks($query, $this->limit($request), $user));
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'project_id' => $schema->integer()->description('Project id (from list_projects)')->required(),
            'include_completed' => $schema->boolean()->description('Also return completed tasks (default false)'),
            'limit' => self::limitSchema($schema),
        ];
    }
}
