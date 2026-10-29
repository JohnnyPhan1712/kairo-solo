<?php

namespace App\Policies;

use App\Models\Comment;
use App\Models\Task;
use App\Models\User;

/**
 * Module Dự án, bình luận, Messages (UC15–UC19). Phụ trách: Chiến. BR15: chỉ việc dự án có bình luận; mọi thành viên đọc,
 * Biên tập trở lên viết ở dự án chưa lưu trữ; chỉ người viết sửa, xóa (khi còn là Biên tập trở lên).
 */
class CommentPolicy
{
    public function viewAny(User $user, Task $task): bool
    {
        return (bool) $task->project?->roleOf($user);
    }

    public function create(User $user, Task $task): bool
    {
        return (bool) $task->project?->isEditableBy($user);
    }

    public function update(User $user, Comment $comment): bool
    {
        return $comment->author_id === $user->id && (bool) $comment->auditContainer()?->project?->isEditableBy($user);
    }

    public function delete(User $user, Comment $comment): bool
    {
        return $this->update($user, $comment);
    }
}
