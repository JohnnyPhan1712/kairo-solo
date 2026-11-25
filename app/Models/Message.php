<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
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

    /** @return BelongsTo<Project, $this> */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    /** @return BelongsTo<User, $this> */
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    /** @return HasMany<Comment, $this> */
    public function comments(): HasMany
    {
        return $this->hasMany(Comment::class);
    }
}
