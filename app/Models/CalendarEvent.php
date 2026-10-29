<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Attributes\WithoutTimestamps;
use Illuminate\Database\Eloquent\Model;

#[Unguarded]
#[WithoutTimestamps]
class CalendarEvent extends Model
{
    protected function casts(): array
    {
        return ['start_at' => 'datetime', 'end_at' => 'datetime', 'all_day' => 'boolean'];
    }

    public function source()
    {
        return $this->belongsTo(CalendarSource::class, 'source_id');
    }

    public function task()
    {
        return $this->belongsTo(Task::class);
    }
}
