<?php

namespace App\Policies;

use App\Models\Project;
use App\Models\ProjectMember;
use App\Models\User;

/**
 * Module Dự án (UC04.01–UC04.03). Phụ trách: Chiến. Bảng 2.3.
 */
class ProjectPolicy
{
    public function view(User $user, Project $project): bool
    {
        return (bool) $project->roleOf($user);
    }

    /** Sửa tên, lưu trữ, xóa: Chủ dự án. */
    public function manage(User $user, Project $project): bool
    {
        return $project->roleOf($user) === ProjectMember::OWNER;
    }

    /** Sửa nội dung dự án (việc, field, tab, tài liệu, tin nhắn, Import CSV, Set status): Biên tập trở lên, dự án chưa lưu trữ (BR04.09, BR04.04). */
    public function edit(User $user, Project $project): bool
    {
        return $project->isEditableBy($user);
    }

    /** Dự án đã lưu trữ không gắn sao (UC04.02 3b). */
    public function star(User $user, Project $project): bool
    {
        return $this->view($user, $project) && ! $project->archived_at;
    }
}
