<?php

namespace App\Policies;

use App\Models\TimeBlock;
use App\Models\User;

/**
 * Module Lập kế hoạch (UC22–UC24). Phụ trách: Khang. BR17: khối giờ thuộc người đang thao tác.
 */
class TimeBlockPolicy
{
    public function manage(User $user, TimeBlock $block): bool
    {
        return $block->user_id === $user->id;
    }
}
