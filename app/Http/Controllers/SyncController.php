<?php

namespace App\Http\Controllers;

use App\Models\Meeting;
use App\Services\InboxService;
use App\Services\SyncService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Đầu mối hỏi mốc thay đổi siêu nhẹ (GET /sync/pulse) cho cơ chế đồng bộ trực tiếp trên giao diện.
 * Kiểm tra quyền chặt chẽ trên từng scope (NFR02) để chống dò ID dự án hoặc cuộc họp của người khác; trả thêm số
 * thông báo Inbox chưa đọc khi phạm vi inbox của người dùng có thay đổi (hoặc khi client không truyền mốc iv).
 */
class SyncController extends Controller
{
    private const MAX_SCOPES = 25;

    public function __construct(private SyncService $sync, private InboxService $inbox) {}

    public function pulse(Request $request): JsonResponse
    {
        $user = $request->user();
        $raw = $request->query('scopes', '');
        $requested = is_array($raw)
            ? array_values(array_filter(array_map('strval', $raw)))
            : array_values(array_filter(explode(',', (string) $raw)));
        $requested = array_slice(array_values(array_unique($requested)), 0, self::MAX_SCOPES);

        $allowed = [];
        $projectIds = [];
        $meetingIds = [];
        $denied = [];

        foreach ($requested as $scope) {
            if (! preg_match('/^(user|inbox|schedule|timesheets|project|meeting):(\d+)$/', $scope, $m)) {
                continue;
            }
            $kind = $m[1];
            $id = (int) $m[2];
            if (in_array($kind, ['user', 'inbox', 'schedule', 'timesheets'], true)) {
                if ($id === $user->id) {
                    $allowed[] = $scope;
                } else {
                    $denied[] = $scope;
                }
            } elseif ($kind === 'project') {
                $projectIds[] = $id;
            } else {
                $meetingIds[] = $id;
            }
        }

        if ($projectIds) {
            $mine = DB::table('project_members')
                ->join('projects', 'projects.id', '=', 'project_members.project_id')
                ->where('project_members.user_id', $user->id)
                ->whereIn('project_members.project_id', $projectIds)
                ->whereNull('projects.deleted_at')
                ->pluck('project_members.project_id')
                ->map(fn ($id) => (int) $id)
                ->all();
            foreach ($projectIds as $pid) {
                if (in_array($pid, $mine, true)) {
                    $allowed[] = "project:$pid";
                } else {
                    $denied[] = "project:$pid";
                }
            }
        }

        if ($meetingIds) {
            $meetings = Meeting::whereIn('id', $meetingIds)->with('project')->get()->keyBy('id');
            foreach ($meetingIds as $mid) {
                $meeting = $meetings->get($mid);
                if ($meeting && $user->can('view', $meeting)) {
                    $allowed[] = "meeting:$mid";
                } else {
                    $denied[] = "meeting:$mid";
                }
            }
        }

        $inboxScope = "inbox:{$user->id}";
        $stamps = $this->sync->stamps($allowed);

        // Nếu client gửi mốc inbox hiện tại (iv) và mốc chưa đổi, bỏ qua truy vấn đếm Inbox để nhịp poll chỉ còn 1 câu SELECT
        $iv = $request->query('iv');
        $needUnread = $iv === null || ! is_numeric($iv) || ! array_key_exists($inboxScope, $stamps) || $stamps[$inboxScope] !== (int) $iv;

        $payload = [
            'stamps' => (object) $stamps,
        ];
        if ($needUnread) {
            $payload['unread'] = $this->inbox->unreadCount($user);
        }
        if ($denied) {
            $payload['denied'] = $denied;
        }

        return response()->json($payload);
    }
}
