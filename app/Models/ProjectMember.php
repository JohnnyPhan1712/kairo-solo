<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Attributes\WithoutTimestamps;
use Illuminate\Database\Eloquent\Model;

/** owner_flag là cột sinh, không gán. */
#[Unguarded]
#[WithoutTimestamps]
class ProjectMember extends Model
{
    const OWNER = 'owner';
    const EDITOR = 'editor';
    const VIEWER = 'viewer';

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
