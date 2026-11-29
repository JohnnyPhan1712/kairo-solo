<?php

namespace App\Policies;

use App\Models\ProjectMember;
use App\Models\Task;
use App\Models\TimeEntry;
use App\Models\User;

/**
 * Ghi giờ (UC68, BR105): dự án bật Time tracking; mọi thành viên xem, Biên tập trở lên ghi giờ của mình ở dự án chưa lưu trữ;
 * người ghi hoặc Chủ dự án sửa, xóa, trừ khi việc đang trong Trash.
 */
class TimeEntryPolicy
{
    public function viewAny(User $user, Task $task): bool
    {
        return $task->project?->time_tracking && $task->project->roleOf($user);
    }

    public function create(User $user, Task $task): bool
    {
        return $task->project?->time_tracking && $task->project->isEditableBy($user);
    }

    /** Sửa và xóa cùng một luật; xét dự án của lần ghi, không phải dự án hiện tại của việc. */
    public function update(User $user, TimeEntry $entry): bool
    {
        return $entry->project?->time_tracking && $entry->project->isEditableBy($user)
            && ($entry->user_id === $user->id || $entry->project->roleOf($user) === ProjectMember::OWNER)
            && (! $entry->task_id || $entry->task);
    }
}
