<?php

namespace App\Policies;

use App\Models\Message;
use App\Models\User;

/**
 * Module Dự án, bình luận, Messages (UC03.01–UC03.03, UC09.01–UC09.02). Phụ trách: Chiến. BR09.01: Biên tập trở lên gửi, Commenter trở lên trả lời
 * ở dự án chưa lưu trữ; chỉ người viết xóa (khi còn là Biên tập trở lên). Đọc, gửi message theo dự án: ProjectPolicy view, Project::isEditableBy.
 */
class MessagePolicy
{
    public function reply(User $user, Message $message): bool
    {
        return (bool) $message->project?->canCommentBy($user);
    }

    public function delete(User $user, Message $message): bool
    {
        return $message->author_id === $user->id && (bool) $message->project?->isEditableBy($user);
    }
}
