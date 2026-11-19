<?php

namespace App\Http\Controllers;

use App\Models\InboxNotification;
use App\Services\InboxService;
use Illuminate\Http\Request;

/**
 * Module Việc và Inbox (UC10). Phụ trách: Quân.
 */
class InboxController extends Controller
{
    /** Đợt 25, Browser notifications: số thông báo chưa đọc (2026-11-19) và thông báo mới nhất. */
    public function peek(Request $request)
    {
        $user = $request->user();
        $q = InboxNotification::where('user_id', $user->id)->whereNull('read_at')->whereNull('archived_at')
            ->where(fn ($q) => $q->whereNull('task_id')->orWhereHas('task'));
        $last = (clone $q)->with('task:id,title')->latest('id')->first();
        // Đợt 26: quiet = đang Pause, nghỉ, hoặc trong lịch Do not disturb: trình duyệt không báo
        $quiet = $user->notificationsPaused() || ! app(\App\Services\ReminderService::class)->allowedAt($user, now());

        return response()->json(['count' => $q->count(), 'last' => $last ? ['id' => $last->id, 'title' => $last->task?->title ?? ($last->data['title'] ?? '')] : null, 'quiet' => $quiet]);
    }

    /** 2026-11-19: đánh dấu đã đọc/chưa đọc, Bookmark, Archive một dòng. */
    public function update(Request $request, InboxNotification $notification)
    {
        abort_unless($notification->user_id === $request->user()->id, 404);
        $data = $request->validate(['read' => 'sometimes|boolean', 'bookmarked' => 'sometimes|boolean', 'archived' => 'sometimes|boolean']);
        foreach (['read' => 'read_at', 'bookmarked' => 'bookmarked_at', 'archived' => 'archived_at'] as $key => $col) {
            if (array_key_exists($key, $data)) {
                $notification->$col = $data[$key] ? ($notification->$col ?? now()) : null;
            }
        }
        ! empty($data['archived']) && $notification->read_at ??= now();
        $notification->save();

        return response()->json(['saved' => true]);
    }

    /** Mark all as read, Archive all notifications. */
    public function markAll(Request $request, InboxService $inbox, string $what)
    {
        $inbox->markAll($request->user(), $what);

        return response()->json(['saved' => true]);
    }

    /** Inbox kiểu Asana (thông báo, 2026-11-19). */
    public function index(Request $request, InboxService $inbox)
    {
        return view('tasks.inbox', ['rows' => $inbox->feed($request->user())]);
    }
}
