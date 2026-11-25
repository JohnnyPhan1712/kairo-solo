<?php

namespace App\Mcp\Tools;

use App\Http\Requests\TaskRequest;
use App\Models\Project;
use App\Services\TaskPresenter;
use App\Services\TaskService;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;

#[Name('create_tasks')]
#[Description('Create 1-50 tasks in My tasks (no project_id) or in a project where the user is an editor or owner. Each result says ok or why that task failed; other tasks still get created. A task in My tasks can only be assigned to the user.')]
class CreateTasksTool extends KairoTool
{
    public function handle(Request $request, TaskService $tasks): ResponseFactory
    {
        $user = $this->user($request);

        return Response::structured($this->eachTask($request, function (array $item) use ($user, $tasks) {
            // Luật chép từ TaskRequest (tạo việc ở giao diện)
            $data = Validator::make($item, [
                'title' => ['required', 'string', 'max:255'],
                'description' => ['nullable', 'string', 'max:65535'],
                'project_id' => ['nullable', 'integer'],
                'assignee_id' => ['nullable', 'integer', 'exists:users,id'],
                'due' => ['nullable', ...TaskRequest::DATE],
            ])->validate();
            if ($data['project_id'] ?? null) {
                $project = Project::find($data['project_id']);
                if (! $project || $user->cannot('view', $project)) {
                    throw ValidationException::withMessages(['project_id' => 'Project not found.']);
                }
                if ($user->cannot('edit', $project)) {
                    throw ValidationException::withMessages(['project_id' => 'You cannot add tasks to this project (viewer or archived).']);
                }
            }
            $task = $tasks->create($user, array_diff_key($data, ['assignee_id' => 0]));
            // BR04: việc dự án tạo ra chưa giao ai; giao ngay trong cùng savepoint như giao diện
            if (($data['assignee_id'] ?? null) && (int) $data['assignee_id'] !== $task->assignee_id) {
                $tasks->update($task, $user, ['assignee_id' => $data['assignee_id']]);
            }

            return ['task' => TaskPresenter::brief($task->fresh(TaskPresenter::BRIEF_WITH), $user)];
        }));
    }

    public function schema(JsonSchema $schema): array
    {
        return ['tasks' => self::itemSchema($schema, [
            'title' => $schema->string()->required(),
            'description' => $schema->string()->description('HTML or plain text'),
            'project_id' => $schema->integer()->description('Omit for My tasks'),
            'assignee_id' => $schema->integer()->description('A project member who is not a viewer (see get_project_tasks)'),
            'due' => $schema->string()->description('"YYYY-MM-DD" or "YYYY-MM-DDTHH:MM" in the user\'s timezone'),
        ])];
    }
}
