<?php

namespace App\Policies;

use App\Models\Task;
use App\Models\User;

/**
 * Module Việc và Inbox (UC02.01, UC02.03–UC02.06, UC02.08–UC02.09). Phụ trách: Quân. Bảng 2.3, BR02.05, BR04.05, BR04.04.
 */
class TaskPolicy
{
    /** BR02.05: việc cá nhân chỉ người phụ trách thấy; việc dự án mọi thành viên thấy. */
    public function view(User $user, Task $task): bool
    {
        return $task->project_id ? (bool) $task->project?->roleOf($user) : $task->auditOwnerId() === $user->id;
    }

    /** Biên tập trở lên ở dự án chưa lưu trữ; việc cá nhân: chủ việc. */
    public function update(User $user, Task $task): bool
    {
        return $task->project_id ? (bool) $task->project?->isEditableBy($user) : $task->auditOwnerId() === $user->id;
    }

    /**
     * 2026-12-01, như Asana (BR02.04): quyền bình luận trở lên thêm, bỏ collaborator khác; tự Join, Leave ($personId là mình)
     * chỉ cần là thành viên. Dự án lưu trữ, trong Trash thì không ai đổi.
     */
    public function collaborate(User $user, Task $task, ?int $personId = null): bool
    {
        $p = $task->project;
        if (! $p || $p->archived_at || $p->trashed()) {
            return false;
        }

        return $personId === $user->id ? (bool) $p->roleOf($user) : $p->canCommentBy($user);
    }

    /**
     * Chốt 2026-11-24, như mặc định của Asana: ai sửa được việc thì xóa được, kể cả việc người khác tạo. Xóa là xóa mềm:
     * Undo ngay, Activity ghi lại, Chủ dự án bấm Restore ở Activity trong 30 ngày (BR12.04, BR12.07).
     */
    public function delete(User $user, Task $task): bool
    {
        return $this->update($user, $task);
    }
}
