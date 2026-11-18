<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\WithoutTimestamps;
use Illuminate\Database\Eloquent\Model;

/** Một tab của My tasks (user) hoặc dự án (project), đúng một trong hai (CHECK ở CSDL). */
#[Fillable(['user_id', 'project_id', 'name', 'type', 'config', 'position', 'is_default'])]
#[WithoutTimestamps]
class View extends Model
{
    // BR11: tab tạo sẵn
    const MY_TASKS = ['list', 'board', 'calendar', 'dashboard', 'documents'];
    const PROJECT = ['list', 'board', 'timeline', 'calendar', 'dashboard', 'documents', 'messages'];

    protected function casts(): array
    {
        return ['config' => 'array', 'is_default' => 'boolean'];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function project()
    {
        return $this->belongsTo(Project::class);
    }

    /** Thuộc tính các tab mặc định, tab đầu (List) là mặc định. */
    public static function defaults(array $types): array
    {
        return array_map(
            fn ($type, $i) => ['name' => ucfirst($type), 'type' => $type, 'position' => $i, 'is_default' => $i === 0],
            $types,
            array_keys($types),
        );
    }
}
