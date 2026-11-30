<?php

namespace App\Policies;

use App\Models\TimeBlock;
use App\Models\User;

/**
 * Module Lập kế hoạch (UC06.01–UC06.03). Phụ trách: Khang. BR06.02: khối giờ thuộc người đang thao tác.
 */
class TimeBlockPolicy
{
    public function manage(User $user, TimeBlock $block): bool
    {
        return $block->user_id === $user->id;
    }
}
