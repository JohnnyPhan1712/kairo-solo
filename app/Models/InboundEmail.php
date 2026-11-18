<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\WithoutTimestamps;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['user_id', 'message_id', 'subject', 'sender', 'received_at', 'task_id'])]
#[WithoutTimestamps]
class InboundEmail extends Model
{
    protected function casts(): array
    {
        return ['received_at' => 'datetime'];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function task()
    {
        return $this->belongsTo(Task::class);
    }
}
