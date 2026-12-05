<?php

namespace App\Policies;

use App\Models\Field;
use App\Models\ProjectMember;
use App\Models\User;

/**
 * Module Tổ chức việc (UC04.03, UC04.04; BR04.04). Phụ trách: Chiến.
 */
class FieldPolicy
{
    /** Field cá nhân: chủ; field dự án: Biên tập trở lên ở dự án chưa lưu trữ, theo Field access (Đợt 20). */
    public function manage(User $user, Field $field): bool
    {
        return $field->editableBy($user);
    }

    /** Đợt 20: chỉ Chủ dự án đổi Field access, ở dự án chưa lưu trữ; field cá nhân và Section không có. */
    public function access(User $user, Field $field): bool
    {
        return $field->project_id && $field->system_key !== Field::SECTION && $field->project?->isEditableBy($user)
            && $field->project->roleOf($user) === ProjectMember::OWNER;
    }
}
