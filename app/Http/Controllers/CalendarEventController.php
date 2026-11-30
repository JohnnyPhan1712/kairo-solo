<?php

namespace App\Http\Controllers;

use App\Models\CalendarEvent;
use App\Services\IcsSyncService;
use App\Services\TaskPresenter;
use Illuminate\Http\Request;

/**
 * Module Nguồn lịch .ics (UC09.03). Phụ trách: Khang. Convert to task từ ngăn Lịch (sau này cả Schedule).
 */
class CalendarEventController extends Controller
{
    public function convert(Request $request, CalendarEvent $event, IcsSyncService $ics, TaskPresenter $presenter)
    {
        // Nguồn trong Trash thì source rỗng: sự kiện không còn hiện
        abort_unless($event->source && $request->user()->can('manage', $event->source), 404);
        [$task, $created] = $ics->convert($event, $request->user());
        // 2026-11-19: khối giờ tạo theo giờ sự kiện, để Planner, lưới hiện ngay
        $block = $created ? $task->timeBlocks()->where('start_at', $event->start_at)->first() : null;

        return response()->json(['task' => $presenter->present($task, $request->user()), 'created' => $created,
            'block' => $block ? ['id' => (string) $block->id, 'task' => $task->id, 'start' => $block->start_at->toIso8601String(), 'end' => $block->end_at->toIso8601String()] : null],
            $created ? 201 : 200);
    }

    /** "Hide this event" (2026-11-07): ẩn khỏi Planner, Schedule, không tính bận; không ghi nhật ký (như đồng bộ sự kiện). */
    public function update(Request $request, CalendarEvent $event)
    {
        abort_unless($event->source && $request->user()->can('manage', $event->source), 404);
        $hidden = $request->validate(['hidden' => ['required', 'boolean']])['hidden'];
        $event->update(['hidden_at' => $hidden ? ($event->hidden_at ?? now()) : null]);

        return response()->json(['id' => $event->id, 'hidden' => (bool) $event->hidden_at]);
    }
}
