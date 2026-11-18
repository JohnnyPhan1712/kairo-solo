<?php

namespace App\Http\Controllers;

use App\Models\Task;
use App\Services\InboxService;
use App\Services\TaskPresenter;
use Illuminate\Http\Request;

/**
 * Module Việc và Inbox (UC10). Phụ trách: Quân.
 */
class InboxController extends Controller
{
    /** Đợt 25, Browser notifications: số việc trong Inbox (như số trên sidebar) và việc mới nhất. */
    public function peek(Request $request)
    {
        $q = Task::inboxOf($request->user());
        $last = (clone $q)->latest('id')->first(['id', 'title']);

        $user = $request->user();
        // Đợt 26: quiet = đang Pause, nghỉ, hoặc trong lịch Do not disturb: trình duyệt không báo
        $quiet = $user->notificationsPaused() || ! app(\App\Services\ReminderService::class)->allowedAt($user, now());

        return response()->json(['count' => $q->count(), 'last' => $last ? ['id' => $last->id, 'title' => $last->title] : null, 'quiet' => $quiet]);
    }

    public function index(Request $request, InboxService $inbox, TaskPresenter $presenter)
    {
        $data = $request->validate(['source' => ['nullable', 'string', 'max:20'], 'sort' => ['nullable', 'in:newest,oldest,due']]);
        $user = $request->user();
        $list = $inbox->list($user, $data['source'] ?? null, $data['sort'] ?? 'newest');
        $shown = $presenter->presentMany($list, $user);
        $items = $list->toBase()
            // Mục 21.3: giờ, địa điểm, link, tên môn, người tổ chức của sự kiện lịch; người gửi của email (2026-11-05)
            ->map(fn ($task, $i) => $shown[$i] + ['event' => ($e = $task->calendarEvent) ? [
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
    public function bulk(Request $request, InboxService $inbox)
    {
        $data = $request->validate([
            'ids' => ['required', 'array', 'max:500'],
            'ids.*' => ['integer', 'distinct'],
            'action' => ['required', 'in:convert,delete'],
            'project_id' => ['nullable', 'integer'],
        ]);

        return response()->json($inbox->bulk($request->user(), $data['ids'], $data['action'], $data['project_id'] ?? null));
    }
}
