<?php

namespace App\Policies;

use App\Models\Project;
use App\Models\ProjectMember;
use App\Models\User;

/**
 * Module Dự án (UC15–UC17). Phụ trách: Chiến. Bảng 2.3.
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

    /** Dự án đã lưu trữ không gắn sao (UC17 3b). */
    public function star(User $user, Project $project): bool
    {
        return $this->view($user, $project) && ! $project->archived_at;
    }
}
