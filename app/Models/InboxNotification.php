<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Thông báo trong Inbox (chốt 2026-11-19, như Asana): Activity là mọi dòng chưa lưu trữ, Bookmarks, Archive, @Mentioned.
 * Mọi dòng cùng một kiểu, lưu trữ được (bỏ Inbox, Pending: không còn mục chờ xử lý).
 */
#[Fillable(['user_id', 'type', 'task_id', 'actor_id', 'data', 'read_at', 'bookmarked_at', 'archived_at', 'created_at'])]
class InboxNotification extends Model
{
    /**
     * email_task: email vào My tasks; email_project: vào dự án; email_issue: địa chỉ dự án không dùng được nên vào My tasks;
     * calendar_batch: một lần đồng bộ nguồn lịch loại Task có việc mới (một dòng gộp, task_id rỗng). `calendar` là loại cũ.
     * added (2026-11-21): được thêm vào dự án (task_id rỗng, data: project_id, project, role); role = owner: được chuyển làm Chủ dự án.
     * budget (2026-11-30, BR07.04): chi phí hoặc giờ chạm mức của budget (task_id, actor rỗng; data: project_id, project, kind, percent, url).
     * timesheet (2026-11-30, BR07.05): nhắc nộp timesheet (task_id, actor rỗng; data: title, week, url).
     * message (2026-11-30, BR04.06): message mới hoặc trả lời (task_id rỗng; data: title, url, message_id, project, reply).
     * status (2026-11-30, BR04.07): bài cập nhật trạng thái mới (task_id rỗng; data: project_id, project, update_id, title, status, url, excerpt).
     * status_reminder (2026-11-30, BR04.08): nhắc viết bài cập nhật trạng thái thứ Sáu (data: project_id, project, url).
     * timer (2026-11-30, BR07.02): đồng hồ chạy 12 giờ tự dừng (data: minutes, note).
     * collaborator, completed, attachment (2026-12-01, như Asana): được thêm làm collaborator; việc mình theo dõi đã xong; có tệp mới
     * (data: name).
     */
    const TYPES = ['email_task', 'email_project', 'email_issue', 'assigned', 'calendar_batch', 'comment', 'mention', 'message', 'status', 'status_reminder', 'unblocked', 'added', 'meeting', 'budget', 'timesheet', 'timesheet_status', 'timer', 'collaborator', 'completed', 'attachment'];

    /** Mỗi việc chỉ một dòng của loại này cho một người: báo lại thì đưa dòng cũ lên đầu, chưa đọc, ra khỏi Archive. */
    const ONE_PER_TASK = ['email_task', 'email_project', 'email_issue', 'assigned', 'unblocked', 'collaborator', 'completed'];

    protected function casts(): array
    {
        return ['data' => 'array', 'read_at' => 'datetime', 'bookmarked_at' => 'datetime', 'archived_at' => 'datetime'];
    }

    /** @return BelongsTo<Task, $this> */
    public function task(): BelongsTo
    {
        return $this->belongsTo(Task::class);
    }

    /** @return BelongsTo<User, $this> */
    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }

    /** Ghi một thông báo cho $userId; người làm tự báo cho mình thì bỏ (trừ email, vốn do chính họ gửi). */
    public static function send(int $userId, string $type, ?Task $task = null, ?int $actorId = null, array $data = []): void
    {
        if ($actorId === $userId && ! str_starts_with($type, 'email')) {
            return;
        }
        $old = $task && in_array($type, self::ONE_PER_TASK)
            ? self::where(['user_id' => $userId, 'task_id' => $task->id, 'type' => $type])->first() : null;
        $old
            ? $old->update(['actor_id' => $actorId, 'data' => $data ?: null, 'read_at' => null, 'archived_at' => null, 'created_at' => now()])
            : self::create(['user_id' => $userId, 'type' => $type, 'task_id' => $task?->id, 'actor_id' => $actorId, 'data' => $data ?: null]);
    }
}
