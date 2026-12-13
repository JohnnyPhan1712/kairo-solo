<?php

namespace App\Mcp\Tools;

use App\Models\View;
use App\Services\MyTasksService;
use App\Support\Html;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('get_project')]
#[Description('Get one project: settings (status, due date, color, work days, archived, description), the latest status update, the user\'s role, members with role and email, fields with option ids and version (the section is one), and its view tabs (id, key, name, type, is_default, config) with tabs_version. Tasks are in get_project_tasks.')]
#[IsReadOnly]
class GetProjectTool extends KairoTool
{
    public function handle(Request $request): ResponseFactory
    {
        $user = $this->user($request);
        $project = $this->findProject($request->validate(['project_id' => 'required|integer'])['project_id'], $user);

        $views = $project->views()->orderBy('position')->get();

        return Response::structured([
            'project' => $project->only('id', 'name', 'color', 'status', 'work_days', 'dependency_shift') + [
                'due_date' => $project->due_date?->toDateString(),
                'archived' => (bool) $project->archived_at,
                'role' => $project->roleOf($user),
                'description' => Html::plain($project->description),
            ],
            'status_update' => ($u = $project->statusUpdates()->with('author:id,name')->latest('id')->first())
                ? $u->only('title', 'status') + ['text' => Html::plain($u->body), 'author' => $u->author?->name, 'at' => $u->created_at->toIso8601String()] : null,
            'members' => $project->members()->with('user:id,name,email')->get()
                ->map(fn ($m) => ['id' => $m->user_id, 'name' => $m->user?->name, 'email' => $m->user?->email, 'role' => $m->role])->all(),
            'fields' => $this->fields($project, $user),
            'tabs' => $views->map(fn (View $v) => $this->presentView($v))->all(),
            'tabs_version' => MyTasksService::version($views),
        ]);
    }

    public function schema(JsonSchema $schema): array
    {
        return ['project_id' => $schema->integer()->description('Project id (from list_projects)')->required()];
    }
}
