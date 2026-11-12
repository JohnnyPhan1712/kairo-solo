<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Model;
use LogicException;

/** BR39: chỉ thêm, không sửa, không xóa. */
#[Unguarded]
class AuditLog extends Model
{
    const UPDATED_AT = null;

    protected static function booted(): void
    {
        // Ngoại lệ duy nhất là gộp 5 phút trong AuditService (ghi thẳng bằng query builder)
        static::updating(fn () => throw new LogicException('audit_logs chỉ thêm, không sửa (BR39).'));
        static::deleting(fn () => throw new LogicException('audit_logs chỉ thêm, không xóa (BR39).'));
    }

    protected function casts(): array
    {
        return ['old_values' => 'array', 'new_values' => 'array'];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function project()
    {
        return $this->belongsTo(Project::class);
    }

    public function auditable()
    {
        return $this->morphTo();
    }
}
