<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['project_id', 'email', 'role', 'token', 'invited_by', 'expires_at', 'accepted_at'])]
#[Hidden(['token'])]
class ProjectInvitation extends Model
{
    use Auditable;

    const UPDATED_AT = null;

    protected array $audit = [
        'events' => ['created', 'deleted'],
        'fields' => ['email', 'role'],
        'except' => ['token'],
    ];

    protected function casts(): array
    {
        return ['expires_at' => 'datetime', 'accepted_at' => 'datetime'];
    }

    /** @return BelongsTo<Project, $this> */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    /** @return BelongsTo<User, $this> */
    public function inviter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'invited_by');
    }
}
