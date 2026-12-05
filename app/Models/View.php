<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\WithoutTimestamps;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Một tab của My tasks (user) hoặc dự án (project), đúng một trong hai (CHECK ở CSDL). */
#[Fillable(['user_id', 'project_id', 'name', 'type', 'config', 'position', 'is_default'])]
#[WithoutTimestamps]
class View extends Model
{
    // BR04.01: tab tạo sẵn
    const MY_TASKS = ['list', 'board', 'calendar', 'dashboard', 'documents', 'meetings'];

    const PROJECT = ['overview', 'list', 'board', 'timeline', 'calendar', 'dashboard', 'documents', 'messages', 'meetings'];

    // BR03.10: tab chọn được khi tạo dự án trống (theo thứ tự này)
    const CHOICES = [...self::PROJECT, 'timesheets', 'workload'];

    protected function casts(): array
    {
        return ['config' => 'array', 'is_default' => 'boolean'];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<Project, $this> */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    /** Thuộc tính các tab mặc định, mở ở List nếu không chọn tab khác (Overview đứng trước như Asana). */
    public static function defaults(array $types, string $default = 'list'): array
    {
        return array_map(
            fn ($type, $i) => ['name' => $type === 'timeline' ? 'Gantt' : ucfirst($type), 'type' => $type, 'position' => $i, 'is_default' => $type === $default],
            $types,
            array_keys($types),
        );
    }
}
