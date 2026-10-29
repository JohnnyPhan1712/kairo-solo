<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/** Thuộc đúng một trong task, message (CHECK ở CSDL). */
#[Unguarded]
class Comment extends Model
{
    use SoftDeletes;

    protected function casts(): array
    {
        return ['mentions' => 'array', 'edited_at' => 'datetime'];
    }

    public function task()
    {
        return $this->belongsTo(Task::class);
    }

    public function message()
    {
        return $this->belongsTo(Message::class);
    }

    public function author()
    {
        return $this->belongsTo(User::class, 'author_id');
    }
}
