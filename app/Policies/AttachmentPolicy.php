<?php

namespace App\Policies;

use App\Models\Attachment;
use App\Models\Project;
use App\Models\User;

/**
 * Module Tài liệu (UC05.01). Quyền theo nơi chứa (việc, page, dự án, người dùng) — Bảng 2.3, BR04.04, BR05.01.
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
