<?php

namespace App\Http\Controllers;

use App\Models\CalendarEvent;
use App\Services\IcsSyncService;
use App\Services\TaskPresenter;
use Illuminate\Http\Request;

/**
 * Module Nguồn lịch .ics (UC30). Phụ trách: Khang. Convert to task từ ngăn Lịch (sau này cả Schedule).
 */
class CalendarEventController extends Controller
{
    public function convert(Request $request, CalendarEvent $event, IcsSyncService $ics, TaskPresenter $presenter)
    {
        // Nguồn trong Trash thì source rỗng: sự kiện không còn hiện
        abort_unless($event->source && $request->user()->can('manage', $event->source), 404);
        [$task, $created] = $ics->convert($event, $request->user());

        return response()->json(['task' => $presenter->present($task, $request->user()), 'created' => $created], $created ? 201 : 200);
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
