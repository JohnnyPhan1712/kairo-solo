<?php

namespace App\Policies;

use App\Models\Message;
use App\Models\User;

/**
 * Module Dự án, bình luận, Messages (UC04.01–UC04.03, UC04.07–UC04.08). Phụ trách: Chiến. BR04.06: Biên tập trở lên gửi, Commenter trở lên trả lời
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
