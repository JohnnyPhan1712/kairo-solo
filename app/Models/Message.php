<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['project_id', 'author_id', 'title', 'body', 'mentions', 'edited_at', 'last_activity_at'])]
class Message extends Model
{
    use Auditable, SoftDeletes;

    protected array $audit = [
        'events' => ['updated', 'deleted'],
        'fields' => ['title', 'body'],
        'cascade' => ['comments'],
    ];

    public function auditOwnerId(): ?int
    {
        return $this->author_id;
    }

    protected function casts(): array
    {
        return ['mentions' => 'array', 'edited_at' => 'datetime', 'last_activity_at' => 'datetime'];
    }

    public function project()
    {
        return $this->belongsTo(Project::class);
    }

    public function author()
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    public function comments()
    {
        return $this->hasMany(Comment::class);
    }
}
