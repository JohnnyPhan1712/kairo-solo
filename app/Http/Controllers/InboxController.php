<?php

namespace App\Http\Controllers;

use App\Models\InboxNotification;
use App\Services\InboxService;
use Illuminate\Http\Request;

/**
 * Module Việc và Inbox (UC12.03). Phụ trách: Quân.
 */
class InboxController extends Controller
{
    /** Đợt 25, Browser notifications: số thông báo chưa đọc (2026-11-19) và thông báo mới nhất. */
    public function peek(Request $request, InboxService $inbox)
    {
        return response()->json($inbox->peek($request->user()));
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

    /** Inbox kiểu Asana (thông báo, 2026-11-19); JSON cho đồng bộ trực tiếp không cần F5. */
    public function index(Request $request, InboxService $inbox)
    {
        $rows = $inbox->feed($request->user());

        return $request->wantsJson() ? response()->json(['rows' => $rows]) : view('tasks.inbox', ['rows' => $rows]);
    }
}
