<?php

namespace App\Policies;

use App\Models\Page;
use App\Models\User;

/**
 * Module Tài liệu (UC24). Bảng 2.3, BR15, BR20.
 */
class PagePolicy
{
    public function view(User $user, Page $page): bool
    {
        return $page->project_id ? (bool) $page->project?->roleOf($user) : $page->user_id === $user->id;
    }

    /** Biên tập trở lên ở dự án chưa lưu trữ; page cá nhân: chủ page. */
    public function update(User $user, Page $page): bool
    {
        return $page->project_id ? (bool) $page->project?->isEditableBy($user) : $page->user_id === $user->id;
    }
}
