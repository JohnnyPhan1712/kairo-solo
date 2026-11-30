<?php

namespace App\Policies;

use App\Models\StatusDraft;
use App\Models\User;

/** BR04.08: bản nháp chỉ người viết và người cùng soạn (còn sửa được dự án) xem, sửa, đăng; nháp sửa bài thì phải còn sửa được bài. */
class StatusDraftPolicy
{
    public function edit(User $user, StatusDraft $draft): bool
    {
        return (bool) $draft->project?->isEditableBy($user)
            && ($draft->author_id === $user->id || in_array($user->id, $draft->collaborators ?? [], true))
            && (! $draft->update_id || ($draft->post && $user->can('update', $draft->post)));
    }

    /** Chọn người cùng soạn, xóa nháp: người viết. */
    public function own(User $user, StatusDraft $draft): bool
    {
        return $draft->author_id === $user->id && $this->edit($user, $draft);
    }
}
