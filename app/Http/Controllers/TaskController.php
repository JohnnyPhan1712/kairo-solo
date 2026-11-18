<?php

namespace App\Http\Controllers;

use App\Http\Requests\TaskRequest;
use App\Models\Project;
use App\Models\Task;
use App\Services\TaskCopyService;
use App\Services\TaskPresenter;
use App\Services\TaskService;
use Illuminate\Http\Request;

/**
 * Module Việc và Inbox (UC04–UC10). Phụ trách: Quân. JSON cho panel việc, dòng List, Inbox.
 */
class TaskController extends Controller
{
    public function __construct(private TaskService $tasks, private TaskPresenter $presenter) {}

    /** UC04, UC07: Add task, Milestone, Add subtask. */
    public function store(TaskRequest $request)
    {
        $data = $request->validated();
        $user = $request->user();
        if ($data['parent_id'] ?? null) {
            $this->authorize('update', Task::findOrFail($data['parent_id']));
        } elseif ($data['project_id'] ?? null) {
            $this->authorize('edit', Project::find($data['project_id'])); // id lạ: Gate nhận null thì từ chối (403) như cũ
        }

        return response()->json($this->presenter->present($this->tasks->create($user, $data), $user), 201);
    }

    public function show(Request $request, Task $task)
    {
        $this->authorize('view', $task);

        return response()->json($this->presenter->present($task, $request->user()));
    }

    /** UC05: tự lưu từng thay đổi từ panel hoặc ô của dòng. */
    public function update(TaskRequest $request, Task $task)
    {
        $this->authorize('update', $task);
        $shifted = $this->tasks->update($task, $request->user(), $request->validated());

        return response()->json($this->presenter->present($task->fresh(), $request->user()) + ['shifted' => $this->shifted($shifted, $request->user())]);
    }

    /** Đợt 12: kéo nhóm việc đã chọn trên Timeline; một việc không hợp lệ thì không việc nào dời (TaskService::moveDates). */
    public function dates(Request $request)
    {
        $data = $request->validate([
            'tasks' => ['required', 'array', 'max:200'],
            'tasks.*.id' => ['required', 'integer', 'distinct'],
            'tasks.*.start_date' => ['nullable', ...TaskRequest::DATE], // rà soát S5: cùng luật với sửa một việc
            'tasks.*.due' => ['nullable', ...TaskRequest::DATE],
            'shift' => ['sometimes', 'boolean'], // false: Undo đặt lại ngày cũ, không dời theo lần nữa
        ]);
        $user = $request->user();
        $rows = collect($data['tasks'])->map(fn ($row) => [Task::findOrFail($row['id']), $row]);
        $rows->each(fn ($r) => $this->authorize('update', $r[0]));

        [$moved, $shifted] = $this->tasks->moveDates($user, $rows->all(), $data['shift'] ?? true);

        return response()->json(['tasks' => $moved->map(fn ($t) => $this->presenter->present($t, $user))->values(), 'shifted' => $this->shifted($shifted, $user)]);
    }

    /** Đợt 16: việc chờ bị dời theo (kèm ngày cũ cho Undo). */
    private function shifted(array $shifted, $user): array
    {
        return collect($shifted)->map(fn ($s) => ['task' => $this->presenter->present($s['task']->fresh(), $user), 'before' => $s['before']])->values()->all();
    }

    /** UC09: trả batch_id cho thông báo Undo (UC37). */
    public function destroy(Task $task)
    {
        $this->authorize('delete', $task);

        return response()->json([
            'message' => "Task '".str($task->title)->limit(40)."' deleted",
            'batch_id' => $this->tasks->delete($task),
        ]);
    }

    /** UC06, UC10: complete, reopen, convert, accept, decline. */
    public function status(Request $request, Task $task)
    {
        $action = $request->validate(['action' => ['required', 'in:complete,reopen,convert,accept,decline']])['action'];
        $this->authorize(in_array($action, ['accept', 'decline']) ? 'respond' : 'update', $task);
        $next = $this->tasks->setStatus($task, $request->user(), $action); // việc lặp: lần kế tiếp vừa sinh (Đợt 9)

        return response()->json($this->presenter->present($task->fresh(), $request->user())
            + ($next ? ['next' => $this->presenter->present($next->fresh(), $request->user())] : []));
    }

    /** Mục #13 (2026-11-08): nhân bản việc kèm việc con và giá trị field. */
    public function duplicate(Request $request, Task $task, TaskCopyService $copies)
    {
        $user = $request->user();
        $this->authorize('view', $task);
        if ($task->project_id) {
            $this->authorize('edit', $task->project); // dự án trong thùng rác: null, 403 như cũ
        }

        return response()->json($this->presenter->present($copies->duplicate($user, $task), $user), 201);
    }
}
