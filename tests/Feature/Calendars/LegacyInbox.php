<?php

namespace Tests\Feature\Calendars;

use App\Models\CalendarEvent;
use App\Models\Task;

/**
 * Rà soát N1: đồng bộ không còn tạo mục Inbox, nhưng mục .ics đã ở Inbox từ trước vẫn giữ (migration không đụng). Dựng lại dữ
 * liệu đó như code cũ để test phần còn dùng: xóa theo sự kiện, đi theo nguồn khi xóa, Convert từ Inbox, hiện ở trang Inbox.
 */
trait LegacyInbox
{
    /** Mỗi sự kiện từ hôm nay chưa có việc được một mục Inbox (tiêu đề, mô tả, source ics), như Inbox trước Đợt N1. */
    private function legacyInbox(): void
    {
        foreach (CalendarEvent::whereNull('task_id')->where('start_at', '>=', now()->startOfDay())->get() as $e) {
            $task = Task::create(['creator_id' => $e->source->user_id, 'assignee_id' => $e->source->user_id, 'status' => Task::INBOX,
                'title' => $e->title ?? 'Untitled event', 'description' => $e->description, 'source' => 'ics',
                'source_ref' => "$e->source_id:$e->uid:$e->recurrence_id"]);
            $e->update(['task_id' => $task->id]);
        }
    }
}
