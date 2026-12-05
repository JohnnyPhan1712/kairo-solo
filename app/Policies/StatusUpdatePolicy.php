<?php

namespace App\Policies;

use App\Models\ProjectMember;
use App\Models\StatusUpdate;
use App\Models\User;

/** BR03.06: người viết và Chủ dự án sửa, xóa (còn sửa được dự án). Đăng: ProjectPolicy::edit. */
class StatusUpdatePolicy
{
    public function update(User $user, StatusUpdate $update): bool
    {
        return (bool) $update->project?->isEditableBy($user)
            && ($update->author_id === $user->id || $update->project->roleOf($user) === ProjectMember::OWNER);
    }
}
