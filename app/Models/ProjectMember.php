<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\WithoutTimestamps;
use Illuminate\Database\Eloquent\Model;

/** owner_flag là cột sinh, không gán. */
#[Fillable(['project_id', 'user_id', 'role', 'owner_flag', 'starred'])]
#[WithoutTimestamps]
class ProjectMember extends Model
{
    use Auditable;

    const OWNER = 'owner';
    const EDITOR = 'editor';
    const VIEWER = 'viewer';

    protected array $audit = [
        'events' => ['created', 'updated', 'deleted'],
        'fields' => ['user_id', 'role'],
        'except' => ['owner_flag'],
    ];

    protected function casts(): array
    {
        return ['starred' => 'boolean'];
    }

    public function project()
    {
        return $this->belongsTo(Project::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
