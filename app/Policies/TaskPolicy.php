<?php

namespace App\Policies;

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

    /**
     * Chốt 2026-11-24, như mặc định của Asana: ai sửa được việc thì xóa được, kể cả việc người khác tạo. Xóa là xóa mềm:
     * Undo ngay, Activity ghi lại, Chủ dự án bấm Restore ở Activity trong 30 ngày (BR40, BR41).
     */
    public function delete(User $user, Task $task): bool
    {
        return $this->update($user, $task);
    }
}
