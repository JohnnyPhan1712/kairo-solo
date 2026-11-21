<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use LogicException;

/** BR39: chỉ thêm, không sửa, không xóa. */
#[Fillable(['user_id', 'project_id', 'action', 'auditable_type', 'auditable_id', 'old_values', 'new_values', 'batch_id', 'ip', 'user_agent'])]
class AuditLog extends Model
{
    const UPDATED_AT = null;

    /** Mọi action AuditService ghi, theo ABC (bộ lọc Admin → Audit log). Thêm action mới thì thêm vào đây. */
    const ACTIONS = ['completed', 'created', 'deleted', 'dependency_added', 'dependency_removed', 'import_undone', 'imported',
        'locked', 'moved', 'reopened', 'restored', 'unlocked', 'updated']; // moved: page đổi nơi chứa (2026-11-21)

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
