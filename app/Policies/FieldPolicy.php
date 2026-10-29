<?php

namespace App\Policies;

use App\Models\Field;
use App\Models\User;

/**
 * Module Tổ chức việc (UC13, UC14; BR10). Phụ trách: Chiến.
 */
class FieldPolicy
{
    /** Field cá nhân: chủ; field dự án: Biên tập trở lên ở dự án chưa lưu trữ. */
    public function manage(User $user, Field $field): bool
    {
        return $field->project_id ? (bool) $field->project?->isEditableBy($user) : $field->user_id === $user->id;
    }
}
