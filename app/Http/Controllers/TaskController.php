<?php

namespace App\Http\Controllers;

use App\Http\Requests\TaskRequest;
use App\Models\Project;
use App\Models\Task;
use App\Services\MyTasksService;
use App\Services\TaskCopyService;
use App\Services\TaskPresenter;
use App\Services\TaskService;
use Illuminate\Http\Request;

/**
 * Module Việc và Inbox (UC02.01, UC02.03–UC02.06, UC02.08–UC02.09). Phụ trách: Quân. JSON cho panel việc, dòng List, Inbox.
 */
class TaskController extends Controller
{
    public function __construct(private TaskService $tasks, private TaskPresenter $presenter) {}

    /** UC02.01, UC02.05: Add task, Milestone, Add subtask. */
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

    /**
     * P1 (2026-11-19): trang việc đã xong kế tiếp của My tasks (?project trống) hoặc của dự án; before là JSON {at, id} của
     * việc cuối đã có. Kèm việc con của chúng (dòng con, panel), như state.
     */
    public function done(Request $request, MyTasksService $myTasks)
    {
        $data = $request->validate(['project' => ['nullable', 'integer'], 'before' => ['nullable', 'json']]);
        $project = isset($data['project']) ? Project::findOrFail($data['project']) : null;
        $project && $this->authorize('view', $project);
        $before = isset($data['before']) ? json_decode($data['before'], true) : null;
        if ($before !== null && ! (is_array($before) && is_string($before['at'] ?? null) && strtotime($before['at']) && is_int($before['id'] ?? null))) {
            abort(422, 'Invalid page cursor.');
        }
        $user = $request->user();
        [$ids, $next] = $myTasks->donePage($user, $project, $before);
        $tasks = Task::whereIn('id', $ids->merge(Task::whereIn('parent_id', $ids)->pluck('id')))->with('project')->withCount('comments')->get()
            ->filter(fn ($t) => $user->can('view', $t));

        return response()->json(['tasks' => $this->presenter->presentMany($tasks, $user)->values(), 'next' => $next, 'more' => (bool) $next]);
    }

    /** UC02.03: tự lưu từng thay đổi từ panel hoặc ô của dòng. */
    public function update(TaskRequest $request, Task $task)
    {
        $this->authorize('update', $task);
        // batch_id: chỉ khi đổi dự án, cho toast "Moved to … · Undo" (kế hoạch Undo bước 6)
        [$shifted, $batch] = $this->tasks->update($task, $request->user(), $request->validated());

        return response()->json($this->presenter->present($task->fresh(), $request->user())
            + ['shifted' => $this->shifted($shifted, $request->user()), 'batch_id' => $batch]);
    }

    /** 2026-11-19: Convert to › Subtask, Remove as subtask, kéo thả một việc vào việc khác. */
    public function parent(Request $request, Task $task)
    {
        $data = $request->validate(['parent_id' => ['present', 'nullable', 'integer']]);
        $this->authorize('update', $task);
        $batch = $this->tasks->setParent($task, $request->user(), $data['parent_id'] ? Task::findOrFail($data['parent_id']) : null); // quyền trên việc cha: TaskService

        return response()->json($this->presenter->present($task->fresh(), $request->user()) + ['batch_id' => $batch]);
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

    /** UC02.08: trả batch_id cho thông báo Undo (UC12.01). */
    public function destroy(Task $task)
    {
        $this->authorize('delete', $task);

        return response()->json([
            'message' => "Task '".str($task->title)->limit(40)."' deleted",
            'batch_id' => $this->tasks->delete($task),
        ]);
    }

    /** UC02.04: complete, reopen. */
    public function status(Request $request, Task $task)
    {
        $action = $request->validate(['action' => ['required', 'in:complete,reopen']])['action'];
        $this->authorize('update', $task);
        // việc lặp: lần kế tiếp vừa sinh (Đợt 9); batch_id cho toast "Task completed · Undo" (kế hoạch Undo bước 5)
        [$next, $batch] = $this->tasks->setStatus($task, $request->user(), $action);

        return response()->json($this->presenter->present($task->fresh(), $request->user()) + ['batch_id' => $batch]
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
