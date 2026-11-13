<?php

namespace App\Http\Controllers;

use App\Services\TaskService;
use Illuminate\Http\Request;

/**
 * Module Việc và Inbox (UC10). Phụ trách: Quân.
 */
class InboxController extends Controller
{
    public function index(Request $request, TaskService $tasks)
    {
        $data = $request->validate(['source' => ['nullable', 'string', 'max:20'], 'sort' => ['nullable', 'in:newest,oldest,due']]);
        $user = $request->user();
        $items = $tasks->inbox($user, $data['source'] ?? null, $data['sort'] ?? 'newest')
            // Mục 21.3: giờ, địa điểm, link, tên môn, người tổ chức của sự kiện lịch; người gửi của email (2026-11-05)
            ->map(fn ($task) => $tasks->present($task, $user) + ['event' => ($e = $task->calendarEvent) ? [
                'start' => $e->start_at->toIso8601String(), 'end' => $e->end_at?->toIso8601String(), 'all_day' => $e->all_day,
                'location' => $e->location, 'url' => $e->link(), 'categories' => $e->categories,
                'organizer' => $e->organizer, 'attendees' => $e->attendees,
            ] : null, 'sender' => $task->inboundEmail?->sender])->all();

        return $request->wantsJson() ? response()->json($items) : view('tasks.inbox', [
            'items' => $items,
            'sources' => $user->calendarSources()->get(['id', 'name', 'color'])->keyBy('id'),
            // UC10 3a: chỉ dự án mình Biên tập trở lên, chưa lưu trữ
            'projects' => $user->projects()->whereNull('archived_at')
                ->wherePivotIn('role', ['owner', 'editor'])->orderBy('name')->get(['projects.id', 'projects.name']),
        ]);
    }

    /** Mục 21.5: Convert hoặc Delete nhiều mục; trả mục đã làm, mục bỏ qua kèm lý do và batch_id cho một Undo. */
    public function bulk(Request $request, TaskService $tasks)
    {
        $data = $request->validate([
            'ids' => ['required', 'array', 'max:500'],
            'ids.*' => ['integer', 'distinct'],
            'action' => ['required', 'in:convert,delete'],
            'project_id' => ['nullable', 'integer'],
        ]);

        return response()->json($tasks->bulkInbox($request->user(), $data['ids'], $data['action'], $data['project_id'] ?? null));
    }
}
