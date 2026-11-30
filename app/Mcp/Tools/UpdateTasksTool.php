<?php

namespace App\Mcp\Tools;

use App\Models\Task;
use App\Models\User;
use App\Services\CollaboratorService;
use App\Services\TaskDependencyService;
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
#[Description('Update 1-50 tasks: title, description (replaces the whole description), dates, repeat, estimate, milestone, field values (section included), assignee, project, parent, the tasks it waits for, collaborators (project members who follow the task), or completed/reopened. Only the fields you send change; send null to clear. Completing a repeating task creates its next occurrence. The batch_id can be passed to undo.')]
class UpdateTasksTool extends KairoTool
{
    public function handle(Request $request, TaskService $tasks, TaskDependencyService $dependencies, CollaboratorService $collaborators): ResponseFactory
    {
        $user = $this->user($request);

        return Response::structured($this->eachTask($request, function (array $item) use ($user, $tasks, $dependencies, $collaborators) {
            $data = Validator::make($item, [
                'task_id' => ['required', 'integer'],
                'title' => ['sometimes', 'string', 'max:255'],
                'description' => ['sometimes', 'nullable', 'string', 'max:65535'],
                'assignee_id' => ['sometimes', 'nullable', 'integer', 'exists:users,id'],
                'project_id' => ['sometimes', 'nullable', 'integer'],
                'parent_id' => ['sometimes', 'nullable', 'integer'],
                'blocked_by' => ['sometimes', 'nullable', 'array', 'max:50'],
                'blocked_by.*' => ['integer', 'distinct'],
                'completed' => ['sometimes', 'boolean'],
                'add_collaborators' => ['sometimes', 'array', 'max:50'],
                'add_collaborators.*' => ['integer'],
                'remove_collaborators' => ['sometimes', 'array', 'max:50'],
                'remove_collaborators.*' => ['integer'],
            ] + self::taskRules())->validate();
            $task = $this->findTask($data['task_id'], $user);
            $this->setCollaborators($task, $user, $data, $collaborators);
            // chỉ đổi collaborator thì như web: Commenter cũng làm được (BR02.05), không cần quyền sửa việc
            if (array_diff(array_keys($data), ['task_id', 'add_collaborators', 'remove_collaborators']) && $user->cannot('update', $task)) {
                throw ValidationException::withMessages(['task_id' => 'You cannot edit this task.']);
            }
            if (array_key_exists('parent_id', $data)) { // trước khi sửa cột: chuyển việc cha có thể đổi dự án
                $tasks->setParent($task, $user, $data['parent_id'] ? $this->findTask($data['parent_id'], $user) : null);
            }
            $tasks->update($task, $user, self::serviceData($data, ['title', 'description', 'assignee_id', 'project_id', 'due', 'start_date', 'repeat', 'estimate', 'is_milestone', 'field_values']));
            if (array_key_exists('blocked_by', $data)) {
                $this->setBlockers($task, $user, $data['blocked_by'] ?? [], $dependencies);
            }
            $next = null;
            if (array_key_exists('completed', $data) && $data['completed'] !== ($task->status === Task::DONE)) {
                [$next] = $tasks->setStatus($task, $user, $data['completed'] ? 'complete' : 'reopen');
            }

            return ['task' => TaskPresenter::brief($task->fresh(TaskPresenter::BRIEF_WITH), $user), 'next_task_id' => $next?->id];
        }));
    }

    /** Như hộp Members trên web: thêm, bỏ người khác cần quyền bình luận; tự thêm, tự bỏ mình chỉ cần xem được việc. */
    private function setCollaborators(Task $task, User $user, array $data, CollaboratorService $collaborators): void
    {
        foreach ([...$data['add_collaborators'] ?? [], ...$data['remove_collaborators'] ?? []] as $id) {
            if ($user->cannot('collaborate', [$task, (int) $id])) {
                throw ValidationException::withMessages(['task_id' => 'You cannot change who follows this task.']);
            }
        }
        foreach ($data['add_collaborators'] ?? [] as $id) {
            $collaborators->add($task, User::find($id) ?? throw ValidationException::withMessages(['add_collaborators' => 'Only members of this project can be collaborators.']));
        }
        foreach ($data['remove_collaborators'] ?? [] as $id) {
            $collaborators->remove($task, (int) $id);
        }
    }

    /** Đặt cả danh sách việc chặn (như Asana): thiếu trong danh sách thì gỡ, mới thì thêm; luật ở TaskDependencyService (BR02.11). */
    private function setBlockers(Task $task, User $user, array $ids, TaskDependencyService $dependencies): void
    {
        $current = $task->blockedBy()->pluck('tasks.id')->all();
        foreach (array_diff($current, $ids) as $id) {
            $dependencies->remove($task, Task::find($id));
        }
        foreach (array_diff($ids, $current) as $id) {
            $dependencies->add($task, $this->findTask($id, $user));
        }
    }

    public function schema(JsonSchema $schema): array
    {
        return ['tasks' => self::itemSchema($schema, [
            'task_id' => $schema->integer()->required(),
            'title' => $schema->string(),
            'description' => $schema->string()->description('New full description, HTML or plain text'),
            'assignee_id' => $schema->integer()->description('A project member who is not a viewer, or null to unassign'),
            'project_id' => $schema->integer()->description('Move a top-level task to this project, or null to move it to the user\'s My tasks'),
            'parent_id' => $schema->integer()->description('Make it a subtask of this task, or null to make it a top-level task'),
            'blocked_by' => $schema->array()->items($schema->integer())->description('The full list of task ids (same project) this task waits for; ids missing from the list are unlinked, [] removes all'),
            'completed' => $schema->boolean()->description('true to complete, false to reopen'),
            'add_collaborators' => $schema->array()->items($schema->integer())->description('User ids of project members to add as collaborators: they get Inbox and email updates on comments, files and completion'),
            'remove_collaborators' => $schema->array()->items($schema->integer())->description('User ids to remove as collaborators'),
        ] + self::taskSchema($schema))];
    }
}
