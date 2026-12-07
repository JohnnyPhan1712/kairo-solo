<?php

namespace App\Services;

use App\Models\InboxNotification;
use App\Models\Message;
use App\Models\ProjectMember;
use App\Models\StatusUpdate;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

/** Inbox kiểu Asana (UC12.03, 2026-11-19): danh sách thông báo; không còn mục chờ xử lý (bỏ Inbox, Pending). */
class InboxService
{
    // shortcut: chỉ 300 thông báo mới nhất; cần xem cũ hơn thì thêm "Load more" theo con trỏ như việc đã xong
    const FEED_LIMIT = 300;

    /**
     * Mọi thông báo của $user (cả Archive), mới trước, dạng sẵn cho trang. Bỏ dòng có việc đã vào Trash hoặc mình không còn
     * xem được.
     *
     * @return list<array>
     */
    public function feed(User $user): array
    {
        $rows = InboxNotification::where('user_id', $user->id)
            ->where(fn ($q) => $q->whereNull('task_id')->orWhereHas('task'))
            ->with(['actor:id,name', 'task.project:id,name'])
            ->latest()->latest('id')->limit(self::FEED_LIMIT)->get()
            ->filter(fn ($n) => ! $n->task || $user->can('view', $n->task))->values();
        // "added", "budget": bỏ dòng của dự án mình đã rời, đã bị gỡ hoặc dự án đã xóa
        $mine = $rows->whereIn('type', ['added', 'budget', 'status_reminder'])->isNotEmpty() ? $user->memberships()->whereHas('project')->pluck('role', 'project_id') : collect(); // whereHas: dự án trong Trash
        $gone = self::hiddenMessages($user, $rows);
        $old = self::hiddenMessages($user, $rows, StatusUpdate::class, 'update_id');
        $rows = $rows->reject(fn ($n) => match ($n->type) {
            'message', 'mention' => in_array($n->data['message_id'] ?? null, $gone, true),
            'status' => in_array($n->data['update_id'] ?? null, $old, true),
            'added', 'status_reminder' => ! $mine->has($n->data['project_id'] ?? 0),
            'budget' => $mine->get($n->data['project_id'] ?? 0) !== ProjectMember::OWNER, // G2: không còn là Chủ dự án thì không thấy
            default => false,
        })->values();
        $tz = $user->timezone;
        $now = now($tz);

        return $rows->map(function (InboxNotification $n) use ($tz, $now) {
            $t = $n->task;
            $d = $n->data ?? [];
            $who = $n->actor?->name ?? 'Someone';
            $from = isset($d['sender']) ? " from {$d['sender']}" : '';
            $count = $d['count'] ?? 0;
            $titles = $d['titles'] ?? null; // calendar_batch: tên các việc mới (tối đa IcsSyncService::BATCH_TITLES)
            $text = match ($n->type) {
                'email_task' => "Email{$from} became a task in My tasks",
                'email_project' => "Email{$from} became a task in ".($t?->project?->name ?? 'a project'),
                'email_issue' => "Email{$from}: your address for ".($d['project'] ?? 'that project').' can no longer add tasks, so it went to My tasks',
                'assigned' => "$who assigned you this task".($t?->project ? " in {$t->project->name}" : ''),
                'calendar_batch' => "$count new task".($count === 1 ? '' : 's').' from '.($d['source'] ?? 'your calendar').' in My tasks',
                'calendar' => 'New from your calendar', // loại cũ trước khi bỏ Inbox, Pending
                'comment' => "$who commented",
                'mention' => "$who mentioned you",
                'message' => "$who ".(! empty($d['reply']) ? 'replied' : 'sent a message').(isset($d['project']) ? " in {$d['project']}" : ''),
                'status' => "$who set the status of ".($d['project'] ?? 'a project').' to '.ucfirst(str_replace('_', ' ', $d['status'] ?? '')),
                'status_reminder' => 'Time to post a status update for '.($d['project'] ?? 'your project'),
                'unblocked' => "$who completed “".($d['done'] ?? 'a task').'”. You can start this task',
                // 2026-12-01, như Asana (collaborator)
                'collaborator' => "$who added you as a collaborator",
                'completed' => "$who completed this task",
                'attachment' => "$who attached “".($d['name'] ?? 'a file').'”',
                'added' => ($d['role'] ?? '') === 'owner' ? "$who made you the owner of this project"
                    : "$who added you to this project as ".ProjectMember::as($d['role'] ?? ProjectMember::VIEWER),
                'budget' => (($d['kind'] ?? '') === 'time' ? 'Logged time' : 'The cost of logged time').' reached '.($d['percent'] ?? 100).'% of the budget',
                'timesheet' => 'Submit your timesheet for the week of '.CarbonImmutable::parse($d['week'])->format('M j'),
                'timesheet_status' => self::timesheetText($who, $d),
                'timer' => 'Your timer stopped after 12 hours. '.($d['note'] ?? 'Check the time it saved'),
                'meeting' => match (true) {
                    ! empty($d['reconnect']) => 'Google access ended. Connect Google Meet again so Kairo keeps getting your transcripts',
                    ! empty($d['failed']) => "Kairo couldn't write the minutes of this meeting",
                    default => 'Your meeting minutes are ready',
                },
                default => '',
            };
            if (! empty($d['skipped'])) {
                $text .= " · {$d['skipped']} attachment".($d['skipped'] > 1 ? 's' : '').' skipped (wrong type or too large)';
            }
            $top = $t ? ($t->parent_id ?? $t->id) : null; // việc con mở panel của việc cha (như ô tìm kiếm)
            $at = $n->created_at->copy()->tz($tz);

            return [
                'id' => $n->id, 'type' => $n->type, 'task' => $t?->id, 'title' => $t?->title ?? ($d['title'] ?? ($d['project'] ?? ($d['source'] ?? ''))),
                'url' => $t ? ($t->project_id ? "/projects/{$t->project_id}" : '/my-tasks')."?task=$top" : ($d['url'] ?? (isset($d['project_id']) ? "/projects/{$d['project_id']}" : null)),
                'text' => $text,
                'excerpt' => $d['excerpt'] ?? null,
                // calendar_batch: mỗi việc một dòng (bullet ở Detailed), `more` = số việc không kể tên
                'items' => $titles ?? [], 'more' => $titles ? max(0, $count - count($titles)) : 0,
                // Như Asana: Today / Past 7 days / Earlier theo múi giờ Profile
                'at' => $n->created_at->toIso8601String(), 'ago' => $at->diffForHumans(),
                'group' => $at->isSameDay($now) ? 0 : ($at->gte($now->copy()->startOfDay()->subDays(7)) ? 1 : 2),
                'read' => (bool) $n->read_at, 'bookmarked' => (bool) $n->bookmarked_at, 'archived' => (bool) $n->archived_at,
            ];
        })->all();
    }

    /**
     * Message (hoặc bài cập nhật trạng thái) của các dòng mà $user không còn xem được: đã rời dự án, nó hoặc dự án trong Trash.
     *
     * @param  Collection<int, InboxNotification>  $rows
     * @param  class-string<Message|StatusUpdate>  $class
     * @return list<int>
     */
    public static function hiddenMessages(User $user, Collection $rows, string $class = Message::class, string $key = 'message_id'): array
    {
        $ids = $rows->map(fn ($n) => $n->data[$key] ?? null)->filter()->unique()->values();

        return $ids->isEmpty() ? [] : $ids->diff($class::whereIn('id', $ids)->whereIn('project_id', $user->memberships()->whereHas('project')->select('project_id'))->pluck('id'))->values()->all();
    }

    /** Đánh dấu đã đọc/chưa đọc, Bookmark, Archive một dòng (Archive thì cũng là đã đọc); tách từ InboxController::update cho MCP. */
    public function set(InboxNotification $notification, array $data): void
    {
        foreach (['read' => 'read_at', 'bookmarked' => 'bookmarked_at', 'archived' => 'archived_at'] as $key => $col) {
            if (array_key_exists($key, $data)) {
                $notification->$col = $data[$key] ? ($notification->$col ?? now()) : null;
            }
        }
        ! empty($data['archived']) && $notification->read_at ??= now();
        $notification->save();
    }

    /** Mark all as read, Archive all. */
    public function markAll(User $user, string $what): void
    {
        InboxNotification::where('user_id', $user->id)->whereNull($what === 'read' ? 'read_at' : 'archived_at')
            ->update($what === 'read' ? ['read_at' => now()] : ['archived_at' => now(), 'read_at' => now()]);
        app(SyncService::class)->touch("inbox:$user->id");
    }

    /**
     * Truy vấn thông báo chưa đọc, chưa lưu trữ và còn quyền xem (dùng chung cho Inbox badge, /sync/pulse và /inbox/peek).
     *
     * @return Builder<InboxNotification>
     */
    public function unreadQuery(User $user): Builder
    {
        $q = InboxNotification::where('user_id', $user->id)->whereNull('read_at')->whereNull('archived_at')
            ->where(fn ($q) => $q->whereNull('task_id')->orWhereHas('task'));
        $check = (clone $q)->whereIn('type', ['budget', 'message', 'mention', 'status'])->get(['id', 'type', 'data']);
        if ($check->isEmpty()) {
            return $q;
        }
        if ($check->contains('type', 'budget')) {
            $owned = $user->memberships()->where('role', ProjectMember::OWNER)->whereHas('project')->pluck('project_id');
            $q->where(fn ($q) => $q->where('type', '!=', 'budget')->orWhereIn('data->project_id', $owned));
        }
        $gone = self::hiddenMessages($user, $check->whereIn('type', ['message', 'mention']));
        $gone && $q->where(fn ($q) => $q->whereNull('data->message_id')->orWhereNotIn('data->message_id', $gone));
        $old = self::hiddenMessages($user, $check->where('type', 'status'), StatusUpdate::class, 'update_id');
        $old && $q->where(fn ($q) => $q->where('type', '!=', 'status')->orWhereNotIn('data->update_id', $old));

        return $q;
    }

    /** Số thông báo chưa đọc hiện trên chấm báo Inbox ở thanh bên. */
    public function unreadCount(User $user): int
    {
        return $this->unreadQuery($user)->count();
    }

    /** Đợt 25, Browser notifications: số thông báo chưa đọc, thông báo mới nhất và trạng thái im lặng. */
    public function peek(User $user): array
    {
        $q = $this->unreadQuery($user);
        $last = (clone $q)->with('task:id,title')->latest('id')->first();
        $quiet = $user->notificationsPaused() || ! app(ReminderService::class)->allowedAt($user, now());

        $title = $last?->task ? $last->task->title : ($last?->data['title'] ?? ($last?->data['project'] ?? ''));

        return [
            'count' => $q->count(),
            'last' => $last ? ['id' => $last->id, 'title' => $title] : null,
            'quiet' => $quiet,
        ];
    }

    /** Timesheet như Asana: người duyệt nhận khi có người nộp; người nộp nhận khi được duyệt, bị từ chối, thu hồi duyệt, nộp hộ. */
    private static function timesheetText(string $who, array $d): string
    {
        $week = 'the week of '.CarbonImmutable::parse($d['week'])->format('M j');

        return match ($d['status'] ?? '') {
            'submitted' => "$who submitted ".($who === ($d['person'] ?? null) ? 'their' : ($d['person'] ?? 'a')."'s")." timesheet for $week",
            'submitted_for' => "$who submitted your timesheet for $week",
            'approved' => "$who approved your timesheet for $week",
            'rejected' => "$who rejected your timesheet for $week",
            'recalled' => "$who recalled the approval of your timesheet for $week",
            default => '',
        };
    }
}
