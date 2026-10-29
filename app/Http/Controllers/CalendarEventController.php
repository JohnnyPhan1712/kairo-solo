<?php

namespace App\Http\Controllers;

use App\Models\CalendarEvent;
use App\Services\IcsSyncService;
use App\Services\TaskService;
use Illuminate\Http\Request;

/**
 * Module Nguồn lịch .ics (UC27). Phụ trách: Khang. Convert to task từ ngăn Lịch (sau này cả Schedule).
 */
class CalendarEventController extends Controller
{
    public function convert(Request $request, CalendarEvent $event, IcsSyncService $ics, TaskService $tasks)
    {
        // Nguồn trong Trash thì source rỗng: sự kiện không còn hiện
        abort_unless($event->source && $request->user()->can('manage', $event->source), 404);
        [$task, $created] = $ics->convert($event, $request->user());

        return response()->json(['task' => $tasks->present($task, $request->user()), 'created' => $created], $created ? 201 : 200);
    }
}
