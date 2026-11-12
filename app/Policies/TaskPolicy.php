<?php

namespace App\Policies;

use App\Models\ProjectMember;
use App\Models\Task;
use App\Models\User;

/**
 * Module Việc và Inbox (UC04–UC10). Phụ trách: Quân. Bảng 2.3, BR05, BR14, BR15.
 */
class TaskPolicy
{
    /** BR05: việc cá nhân chỉ người phụ trách thấy; việc dự án mọi thành viên thấy. */
    public function view(User $user, Task $task): bool
    {
        return $task->project_id ? (bool) $task->project?->roleOf($user) : $task->auditOwnerId() === $user->id;
    }

    /** Biên tập trở lên ở dự án chưa lưu trữ; việc cá nhân: chủ việc. */
    public function update(User $user, Task $task): bool
    {
        return $task->project_id ? (bool) $task->project?->isEditableBy($user) : $task->auditOwnerId() === $user->id;
    }

    /** Biên tập xóa việc mình tạo, Chủ dự án xóa mọi việc (BR14). */
    public function delete(User $user, Task $task): bool
    {
        if (! $task->project_id) {
            return $task->auditOwnerId() === $user->id;
        }

        return $this->update($user, $task)
            && ($task->creator_id === $user->id || $task->project->roleOf($user) === ProjectMember::OWNER);
    }

    /** Accept, Decline việc được giao (BR03); dự án lưu trữ chỉ đọc (BR15). */
    public function respond(User $user, Task $task): bool
    {
        return $task->isPending() && $task->assignee_id === $user->id && ! $task->project?->archived_at;
    }
}
