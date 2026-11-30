<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use LogicException;

/** BR12.01: chỉ thêm, không sửa, không xóa. */
#[Fillable(['user_id', 'project_id', 'action', 'auditable_type', 'auditable_id', 'old_values', 'new_values', 'batch_id', 'ip', 'user_agent'])]
class AuditLog extends Model
{
    const UPDATED_AT = null;

    /** Mọi action AuditService ghi, theo ABC (bộ lọc Admin → Audit log). Thêm action mới thì thêm vào đây. */
    const ACTIONS = ['collaborator_added', 'collaborator_removed', 'completed', 'created', 'deleted', 'dependency_added', 'dependency_removed', 'import_undone', 'imported',
        'locked', 'moved', 'reopened', 'restored', 'unlocked', 'updated']; // moved: page đổi nơi chứa (2026-11-21)

    protected static function booted(): void
    {
        // Ngoại lệ duy nhất là gộp 5 phút trong AuditService (ghi thẳng bằng query builder)
        static::updating(fn () => throw new LogicException('audit_logs chỉ thêm, không sửa (BR12.01).'));
        static::deleting(fn () => throw new LogicException('audit_logs chỉ thêm, không xóa (BR12.01).'));
    }

    protected function casts(): array
    {
        return ['old_values' => 'array', 'new_values' => 'array'];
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

    /** @return MorphTo<Model, $this> */
    public function auditable(): MorphTo
    {
        return $this->morphTo();
    }
}
