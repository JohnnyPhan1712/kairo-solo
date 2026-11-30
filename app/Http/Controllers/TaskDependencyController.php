<?php

namespace App\Http\Controllers;

use App\Models\Task;
use App\Services\TaskDependencyService;
use App\Services\TaskPresenter;
use Illuminate\Http\Request;

/**
 * Module Việc và Inbox (UC02.06, BR02.11). Phụ trách: Quân.
 */
class TaskDependencyController extends Controller
{
    public function __construct(private TaskDependencyService $dependencies, private TaskPresenter $presenter) {}

    public function store(Request $request, Task $task)
    {
        $this->authorize('update', $task);
        $blocker = Task::findOrFail($request->validate(['blocked_by_id' => ['required', 'integer']])['blocked_by_id']);
        $this->dependencies->add($task, $blocker);

        return response()->json($this->presenter->present($task->fresh(), $request->user()), 201);
    }

    public function destroy(Request $request, Task $task, Task $blocker)
    {
        $this->authorize('update', $task);
        $this->dependencies->remove($task, $blocker);

        return response()->json($this->presenter->present($task->fresh(), $request->user()));
    }
}
