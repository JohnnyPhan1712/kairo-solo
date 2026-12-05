<?php

namespace App\Http\Controllers;

use App\Models\Task;
use App\Models\TimeBlock;
use App\Services\AuditService;
use App\Services\PlannerService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/**
 * Module Lập kế hoạch (UC06.02, UC06.03). Phụ trách: Khang. Khối giờ: tạo bằng kéo thả hoặc ô trống đầu tiên (trình duyệt tính
 * theo lưới đang có), dời, đổi độ dài, xóa. Trả kèm cảnh báo chồng giờ, sau hạn (BR06.03, BR06.04).
 */
class TimeBlockController extends Controller
{
    public function __construct(private PlannerService $planner) {}

    public function index(Request $request)
    {
        $data = $request->validate(['from' => ['required', 'date'], 'to' => ['required', 'date', 'after:from']]);

        return response()->json($request->user()->timeBlocks()->with('task.project:id,name,color')->whereHas('task')
            ->where('end_at', '>', Carbon::parse($data['from']))->where('start_at', '<', Carbon::parse($data['to']))
            ->get()->map(fn ($b) => $this->planner->event($b)));
    }

    public function store(Request $request)
    {
        $data = $request->validate(['task_id' => ['required', 'integer'], 'start' => ['required', 'date'], 'end' => ['required', 'date']]);
        $task = Task::findOrFail($data['task_id']);
        $this->authorize('update', $task);
        $block = $this->planner->create($request->user(), $task, Carbon::parse($data['start']), Carbon::parse($data['end']));

        return response()->json($this->row($block), 201);
    }

    /** UC06.03: dời hoặc đổi độ dài (bước 15 phút do lưới lo). */
    public function update(Request $request, TimeBlock $block)
    {
        $this->authorize('manage', $block);
        $data = $request->validate(['start' => ['required', 'date'], 'end' => ['required', 'date']]);

        return response()->json($this->row($this->planner->move($block, Carbon::parse($data['start']), Carbon::parse($data['end']))));
    }

    /** UC06.03 1a, 2b: xóa hẳn (không vào Trash, BR15.07), có ghi nhật ký nên Undo được. */
    public function destroy(TimeBlock $block, AuditService $audit)
    {
        $this->authorize('manage', $block);

        return response()->json(['batch_id' => $audit->batch(fn () => $block->delete())]);
    }

    private function row(TimeBlock $block): array
    {
        return $this->planner->event($block->load('task.project:id,name,color')) + ['warnings' => $this->planner->warnings($block)];
    }
}
