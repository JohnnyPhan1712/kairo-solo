<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Attributes\WithoutTimestamps;
use Illuminate\Database\Eloquent\Model;

/** weekday: 0 là Chủ nhật; ngày không có dòng là ngày nghỉ. */
#[Unguarded]
#[WithoutTimestamps]
class WorkingHour extends Model
{
    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
