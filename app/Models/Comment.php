<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/** Thuộc đúng một trong task, message (CHECK ở CSDL). */
#[Unguarded]
class Comment extends Model
{
    use Auditable, SoftDeletes;

    protected array $audit = [
        'events' => ['updated', 'deleted'],
        'fields' => ['body'],
    ];

    public function auditContainer(): ?Model
    {
        return $this->task_id ? Task::withTrashed()->find($this->task_id) : Message::withTrashed()->find($this->message_id);
    }

    public function auditProjectId(): ?int
    {
        return $this->auditContainer()?->project_id;
    }

    public function auditOwnerId(): ?int
    {
        return $this->author_id;
    }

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
