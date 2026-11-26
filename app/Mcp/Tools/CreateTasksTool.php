<?php

namespace App\Mcp\Tools;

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
#[Description('Create 1-50 tasks in My tasks (no project_id), in a project where the user is an editor or owner, or as subtasks (parent_id). Each result says ok or why that task failed; other tasks still get created. A task in My tasks can only be assigned to the user. The batch_id can be passed to undo.')]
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
                'parent_id' => ['nullable', 'integer'],
                'assignee_id' => ['nullable', 'integer', 'exists:users,id'],
            ] + self::taskRules())->validate();
            if ($data['parent_id'] ?? null) { // như TaskController::store: việc con theo dự án của việc cha
                $this->findTask($data['parent_id'], $user, 'update');
            } elseif ($data['project_id'] ?? null) {
                $project = Project::find($data['project_id']);
                if (! $project || $user->cannot('view', $project)) {
                    throw ValidationException::withMessages(['project_id' => 'Project not found.']);
                }
                if ($user->cannot('edit', $project)) {
                    throw ValidationException::withMessages(['project_id' => 'You cannot add tasks to this project (viewer or archived).']);
                }
            }
            $task = $tasks->create($user, self::serviceData($data, ['title', 'description', 'project_id', 'parent_id', 'due', 'start_date', 'repeat', 'is_milestone', 'field_values']));
            // BR04: việc dự án tạo ra chưa giao ai; giao ngay trong cùng savepoint như giao diện. Ước tính là của người
            // phụ trách nên đặt sau khi giao (TaskDates::setPlanned)
            $after = [];
            if (($data['assignee_id'] ?? null) && (int) $data['assignee_id'] !== $task->assignee_id) {
                $after['assignee_id'] = $data['assignee_id'];
            }
            if (isset($data['estimate'])) {
                $after['estimate'] = $data['estimate'];
            }
            $after && $tasks->update($task, $user, $after);

            return ['task' => TaskPresenter::brief($task->fresh(TaskPresenter::BRIEF_WITH), $user)];
        }));
    }

    public function schema(JsonSchema $schema): array
    {
        return ['tasks' => self::itemSchema($schema, [
            'title' => $schema->string()->required(),
            'description' => $schema->string()->description('HTML or plain text'),
            'project_id' => $schema->integer()->description('Omit for My tasks'),
            'parent_id' => $schema->integer()->description('Create as a subtask of this task (one level only); the project follows the parent'),
            'assignee_id' => $schema->integer()->description('A project member who is not a viewer (see get_project_tasks)'),
        ] + self::taskSchema($schema))];
    }
}
