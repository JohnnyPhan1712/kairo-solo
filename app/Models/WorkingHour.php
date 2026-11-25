<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\WithoutTimestamps;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** weekday: 0 là Chủ nhật; ngày không có dòng là ngày nghỉ. */
#[Fillable(['user_id', 'weekday', 'start_time', 'end_time'])]
#[WithoutTimestamps]
class WorkingHour extends Model
{
    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
