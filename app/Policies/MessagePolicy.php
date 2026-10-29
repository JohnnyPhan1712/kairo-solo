<?php

namespace App\Policies;

use App\Models\Message;
use App\Models\User;

/**
 * Module Dự án, bình luận, Messages (UC15–UC19). Phụ trách: Chiến. BR15: Biên tập trở lên gửi, trả lời ở dự án chưa lưu
 * trữ; chỉ người viết xóa (khi còn là Biên tập trở lên). Đọc, gửi message theo dự án: ProjectPolicy view, Project::isEditableBy.
 */
class MessagePolicy
{
    public function reply(User $user, Message $message): bool
    {
        return (bool) $message->project?->isEditableBy($user);
    }

    public function delete(User $user, Message $message): bool
    {
        return $message->author_id === $user->id && $this->reply($user, $message);
    }
}
