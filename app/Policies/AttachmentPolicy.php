<?php

namespace App\Policies;

use App\Models\Attachment;
use App\Models\Project;
use App\Models\User;

/**
 * Module Tài liệu (UC23). Quyền theo nơi chứa (việc, page, dự án, người dùng) — Bảng 2.3, BR15, BR20.
 */
class AttachmentPolicy
{
    public function view(User $user, Attachment $attachment): bool
    {
        $owner = $attachment->auditContainer();

        return match (true) {
            ! $owner => false,
            $owner instanceof User => $owner->id === $user->id,
            default => $user->can('view', $owner),
        };
    }

    public function update(User $user, Attachment $attachment): bool
    {
        $owner = $attachment->auditContainer();

        return match (true) {
            ! $owner => false,
            $owner instanceof User => $owner->id === $user->id,
            $owner instanceof Project => $owner->isEditableBy($user),
            default => $user->can('update', $owner),
        };
    }
}
