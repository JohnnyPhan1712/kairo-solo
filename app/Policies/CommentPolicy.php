<?php

namespace App\Policies;

use App\Models\Comment;
use App\Models\Page;
use App\Models\Task;
use App\Models\User;

/**
 * Module Dự án, bình luận, Messages (UC04.01–UC04.03, UC04.07–UC04.08). Phụ trách: Chiến. BR04.06: chỉ việc dự án có bình luận; mọi thành viên đọc,
 * Commenter trở lên viết ở dự án chưa lưu trữ; chỉ người viết sửa, xóa (khi còn là Commenter trở lên).
 */
class CommentPolicy
{
    public function viewAny(User $user, Task $task): bool
    {
        return (bool) $task->project?->roleOf($user);
    }

    public function create(User $user, Task $task): bool
    {
        return (bool) $task->project?->canCommentBy($user);
    }

    /** Đợt 24: bình luận gắn chữ chỉ có ở page dự án; thành viên đọc, Commenter trở lên viết, Biên tập trở lên Resolve. */
    public function viewOnPage(User $user, Page $page): bool
    {
        return (bool) $page->project?->roleOf($user);
    }

    public function createOnPage(User $user, Page $page): bool
    {
        return (bool) $page->project?->canCommentBy($user);
    }

    public function resolveOnPage(User $user, Page $page): bool
    {
        return (bool) $page->project?->isEditableBy($user);
    }

    /** Sửa và xóa cùng một luật. */
    public function update(User $user, Comment $comment): bool
    {
        return $comment->author_id === $user->id && (bool) $comment->auditContainer()?->project?->canCommentBy($user);
    }
}
