<?php

namespace App\Http\Controllers;

use App\Models\InboxNotification;
use App\Models\ProjectMember;
use App\Models\StatusUpdate;
use App\Services\InboxService;
use App\Services\ReminderService;
use Illuminate\Http\Request;

/**
 * Module Việc và Inbox (UC12.03). Phụ trách: Quân.
 */
class InboxController extends Controller
{
    /** Đợt 25, Browser notifications: số thông báo chưa đọc (2026-11-19) và thông báo mới nhất. */
    public function peek(Request $request)
    {
        $user = $request->user();
        $q = InboxNotification::where('user_id', $user->id)->whereNull('read_at')->whereNull('archived_at')
            ->where(fn ($q) => $q->whereNull('task_id')->orWhereHas('task'))
            // như InboxService::feed: dòng budget chỉ Chủ dự án còn thấy
            ->where(fn ($q) => $q->where('type', '!=', 'budget')
                ->orWhereIn('data->project_id', $user->memberships()->where('role', ProjectMember::OWNER)->whereHas('project')->pluck('project_id')));
        $gone = InboxService::hiddenMessages($user, (clone $q)->whereIn('type', ['message', 'mention'])->get(['id', 'data']));
        $gone && $q->where(fn ($q) => $q->whereNull('data->message_id')->orWhereNotIn('data->message_id', $gone));
        $old = InboxService::hiddenMessages($user, (clone $q)->where('type', 'status')->get(['id', 'data']), StatusUpdate::class, 'update_id');
        $old && $q->where(fn ($q) => $q->where('type', '!=', 'status')->orWhereNotIn('data->update_id', $old));
        $last = (clone $q)->with('task:id,title')->latest('id')->first();
        // Đợt 26: quiet = đang Pause, nghỉ, hoặc trong lịch Do not disturb: trình duyệt không báo
        $quiet = $user->notificationsPaused() || ! app(ReminderService::class)->allowedAt($user, now());

        return response()->json(['count' => $q->count(), 'last' => $last ? ['id' => $last->id, 'title' => $last->task?->title ?? ($last->data['title'] ?? $last->data['project'] ?? '')] : null, 'quiet' => $quiet]);
    }

    /** 2026-11-19: đánh dấu đã đọc/chưa đọc, Bookmark, Archive một dòng. */
    public function update(Request $request, InboxNotification $notification, InboxService $inbox)
    {
        abort_unless($notification->user_id === $request->user()->id, 404);
        $inbox->set($notification, $request->validate(['read' => 'sometimes|boolean', 'bookmarked' => 'sometimes|boolean', 'archived' => 'sometimes|boolean']));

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
