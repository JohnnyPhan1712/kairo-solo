<?php

namespace App\Policies;

use App\Models\CalendarSource;
use App\Models\User;

/**
 * Module Nguồn lịch .ics (UC13.01–UC13.03). Phụ trách: Khang. Nguồn lịch và sự kiện của nó chỉ chủ nguồn thấy, sửa.
 */
class CalendarSourcePolicy
{
    public function manage(User $user, CalendarSource $source): bool
    {
        return $source->user_id === $user->id;
    }
}
