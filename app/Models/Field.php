<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Attributes\WithoutTimestamps;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/** Thuộc đúng một trong user (My tasks), project (CHECK ở CSDL). Giá trị nằm ở tasks.field_values theo id field. */
#[Unguarded]
#[WithoutTimestamps]
class Field extends Model
{
    use Auditable;

    const SECTION = 'section';
    const POINTS = 'points';

    // Thêm, đổi tên, xóa section/option là sửa options (BR39); xóa hẳn, Undo tạo lại từ old_values (BR40)
    protected array $audit = [
        'events' => ['created', 'updated', 'deleted'],
        'fields' => ['name', 'options'],
    ];

    protected function casts(): array
    {
        return ['options' => 'array'];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function project()
    {
        return $this->belongsTo(Project::class);
    }

    /** Field Section hệ thống; thứ tự option là thứ tự section (BR09). */
    public static function section(array $names): array
    {
        return [
            'name' => 'Section',
            'type' => 'single_select',
            'system_key' => self::SECTION,
            'options' => array_map(self::option(...), $names),
            'position' => 0,
        ];
    }

    /** Field Story points hệ thống của dự án (BR38). */
    public static function storyPoints(): array
    {
        return ['name' => 'Story points', 'type' => 'number', 'system_key' => self::POINTS, 'position' => 1];
    }

    public static function option(string $name, ?string $color = null): array
    {
        return ['id' => Str::random(8), 'name' => $name, 'color' => $color];
    }
}
