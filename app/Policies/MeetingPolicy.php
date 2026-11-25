<?php

namespace App\Policies;

use App\Models\Meeting;
use App\Models\User;

/** 2026-11-26, Meeting: cá nhân thì chỉ người tạo; gắn dự án thì theo vai trò trong dự án (như Page). */
class MeetingPolicy
{
    public function view(User $user, Meeting $meeting): bool
    {
        return $meeting->project_id ? (bool) $meeting->project?->roleOf($user) : $meeting->user_id === $user->id;
    }

    /** Sửa biên bản, đổi dự án, duyệt việc gợi ý: Biên tập trở lên ở dự án chưa lưu trữ; cá nhân: người tạo. */
    public function update(User $user, Meeting $meeting): bool
    {
        return $meeting->project_id ? (bool) $meeting->project?->isEditableBy($user) : $meeting->user_id === $user->id;
    }

    /** Bước 7: chỉ người đang ghi gửi đoạn ghi, Ghi tiếp, Kết thúc. */
    public function record(User $user, Meeting $meeting): bool
    {
        return $meeting->user_id === $user->id && $meeting->status === 'recording';
    }

    /** Người tạo (còn xem được), hoặc Chủ dự án với meeting của dự án. */
    public function delete(User $user, Meeting $meeting): bool
    {
        return ($meeting->user_id === $user->id && $this->view($user, $meeting))
            || ($meeting->project_id && $user->can('manage', $meeting->project));
    }
}
