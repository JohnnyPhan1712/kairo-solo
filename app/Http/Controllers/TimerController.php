<?php

namespace App\Http\Controllers;

use App\Models\Task;
use App\Models\TimeEntry;
use App\Services\TimerService;
use Illuminate\Http\Request;

/** Đồng hồ ghi giờ (UC07.02, BR07.02). Mỗi câu trả lời: đồng hồ đang chạy của mình và cái vừa dừng. */
class TimerController extends Controller
{
    public function __construct(private TimerService $timers) {}

    public function show(Request $request)
    {
        return $this->answer($request);
    }

    public function start(Request $request, Task $task)
    {
        $this->authorize('create', [TimeEntry::class, $task]);

        return $this->answer($request, $this->timers->start($request->user(), $task));
    }

    public function stop(Request $request)
    {
        return $this->answer($request, $this->timers->stop($request->user(), $request->validate(['task' => ['sometimes', 'integer']])['task'] ?? null));
    }

    private function answer(Request $request, ?array $stopped = null)
    {
        return response()->json(['timer' => $this->timers->running($request->user()), 'stopped' => $stopped]);
    }
}
