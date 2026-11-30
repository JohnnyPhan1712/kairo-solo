<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Khóa, mở khóa tài khoản (UC13.01, BR13.03); chỉ định người duyệt timesheet (BR07.05). Dòng nhật ký `locked`/`unlocked` do trait Auditable ghi (BR12.01). */
class AdminUserService
{
    public function setLocked(User $target, User $actor, bool $locked): void
    {
        DB::transaction(function () use ($target, $actor, $locked) {
            if ($locked) {
                $this->assertCanLock($target, $actor);
            }

            $target->forceFill(['is_locked' => $locked])->save();

            if ($locked) {
                // Session lưu ở CSDL thì hết hiệu lực ngay; driver khác thì EnsureAccountActive chặn ở request kế tiếp
                DB::table('sessions')->where('user_id', $target->id)->delete();
            }
        });
    }

    /** Người duyệt timesheet của $target; null: Chủ dự án duyệt. Không phải chính người đó, không phải tài khoản đang bị khóa. */
    public function setReviewer(User $target, ?int $reviewer): void
    {
        if ($reviewer && ($reviewer === $target->id || User::whereKey($reviewer)->where('is_locked', false)->doesntExist())) {
            throw ValidationException::withMessages(['reviewer_id' => 'Choose another active account as the reviewer.']);
        }
        $target->forceFill(['timesheet_reviewer_id' => $reviewer])->save();
    }

    private function assertCanLock(User $target, User $actor): void
    {
        if ($target->is($actor)) {
            throw ValidationException::withMessages(['is_locked' => "You can't lock your own account."]);
        }

        // Khóa hàng các quản trị viên đang hoạt động để hai người khóa nhau cùng lúc không còn ai (BR13.03)
        $active = User::where('role', 'admin')->where('is_locked', false)->lockForUpdate()->pluck('id');
        if ($target->isAdmin() && $active->diff([$target->id])->isEmpty()) {
            throw ValidationException::withMessages(['is_locked' => 'At least one administrator must stay active.']);
        }
    }
}
