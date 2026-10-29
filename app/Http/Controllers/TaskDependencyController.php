<?php

namespace App\Http\Controllers;

use App\Models\Task;
use App\Services\TaskService;
use Illuminate\Http\Request;

/**
 * Module Việc và Inbox (UC08, BR08). Phụ trách: Quân.
 */
class TaskDependencyController extends Controller
{
    public function __construct(private TaskService $tasks) {}

    public function store(Request $request, Task $task)
    {
        $this->authorize('update', $task);
        $blocker = Task::findOrFail($request->validate(['blocked_by_id' => ['required', 'integer']])['blocked_by_id']);
        $this->tasks->addDependency($task, $blocker);

        return response()->json($this->tasks->present($task->fresh(), $request->user()), 201);
    }

    public function destroy(Request $request, Task $task, Task $blocker)
    {
        $this->authorize('update', $task);
        $this->tasks->removeDependency($task, $blocker);

        return response()->json($this->tasks->present($task->fresh(), $request->user()));
    }
}
