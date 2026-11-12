<?php

namespace App\Policies;

use App\Models\TimeBlock;
use App\Models\User;

/**
 * Module Lập kế hoạch (UC25–UC27). Phụ trách: Khang. BR23: khối giờ thuộc người đang thao tác.
 */
class TimeBlockPolicy
{
    public function manage(User $user, TimeBlock $block): bool
    {
        return $block->user_id === $user->id;
    }
}
