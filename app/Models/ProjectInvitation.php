<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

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

    public function project()
    {
        return $this->belongsTo(Project::class);
    }

    public function inviter()
    {
        return $this->belongsTo(User::class, 'invited_by');
    }
}
