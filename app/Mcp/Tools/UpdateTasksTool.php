<?php

namespace App\Mcp\Tools;

use App\Http\Requests\TaskRequest;
use App\Models\Task;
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

#[Name('update_tasks')]
#[Description('Update 1-50 tasks: title, description (replaces the whole description), due date, assignee, or completed/reopened. Only the fields you send change; send null to clear due or assignee. Completing a repeating task creates its next occurrence.')]
class UpdateTasksTool extends KairoTool
{
    public function handle(Request $request, TaskService $tasks): ResponseFactory
    {
        $user = $this->user($request);

        return Response::structured($this->eachTask($request, function (array $item) use ($user, $tasks) {
            $data = Validator::make($item, [
                'task_id' => ['required', 'integer'],
                'title' => ['sometimes', 'string', 'max:255'],
                'description' => ['sometimes', 'nullable', 'string', 'max:65535'],
                'due' => ['sometimes', 'nullable', ...TaskRequest::DATE],
                'assignee_id' => ['sometimes', 'nullable', 'integer', 'exists:users,id'],
                'completed' => ['sometimes', 'boolean'],
            ])->validate();
            $task = $this->findTask($data['task_id'], $user);
            if ($user->cannot('update', $task)) {
                throw ValidationException::withMessages(['task_id' => 'You cannot edit this task.']);
            }
            $tasks->update($task, $user, array_intersect_key($data, array_flip(['title', 'description', 'due', 'assignee_id'])));
            $next = null;
            if (array_key_exists('completed', $data) && $data['completed'] !== ($task->status === Task::DONE)) {
                $next = $tasks->setStatus($task, $user, $data['completed'] ? 'complete' : 'reopen');
            }

            return ['task' => TaskPresenter::brief($task->fresh(TaskPresenter::BRIEF_WITH), $user), 'next_task_id' => $next?->id];
        }));
    }

    public function schema(JsonSchema $schema): array
    {
        return ['tasks' => self::itemSchema($schema, [
            'task_id' => $schema->integer()->required(),
            'title' => $schema->string(),
            'description' => $schema->string()->description('New full description, HTML or plain text'),
            'due' => $schema->string()->description('"YYYY-MM-DD" or "YYYY-MM-DDTHH:MM" in the user\'s timezone, or null'),
            'assignee_id' => $schema->integer()->description('A project member who is not a viewer, or null to unassign'),
            'completed' => $schema->boolean()->description('true to complete, false to reopen'),
        ])];
    }
}
