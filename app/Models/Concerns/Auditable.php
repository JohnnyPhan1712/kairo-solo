<?php

namespace App\Models\Concerns;

use App\Models\AuditLog;
use App\Services\AuditService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphMany;

/**
 * FR38: ghi audit_logs qua sự kiện model. Model khai báo:
 *   protected array $audit = [
 *       'events'  => ['created', 'updated', 'deleted'],  // sự kiện được ghi (restored luôn ghi khi có deleted)
 *       'fields'  => ['title', ...],                     // trường được ghi khi sửa (BR12.01)
 *       'cascade' => ['subtasks', ...],                  // quan hệ xóa mềm kèm, chung lô (BR12.07)
 *       'except'  => ['owner_flag'],                     // cột không lưu vào nhật ký (cột sinh, bí mật)
 *   ];
 */
trait Auditable
{
    public static function bootAuditable(): void
    {
        static::created(function ($model) {
            $audit = app(AuditService::class);
            if ($audit->recreating) {
                $audit->record($model, 'restored');
            } elseif ($model->audits('created')) {
                $audit->record($model, 'created', null, $model->auditSnapshot(false));
            }
        });

        static::updated(function ($model) {
            if ($model->audits('updated')) {
                app(AuditService::class)->recordUpdate($model);
            }
        });

        // Mọi lần xóa nằm trong một lô (Undo, Trash khôi phục theo lô); mục xóa kèm chung lô với mục cha
        static::deleting(function ($model) {
            if (! $model->audits('deleted') || (static::isSoftDeletable() && $model->isForceDeleting())) {
                return; // xóa hẳn khi dọn Trash không ghi (dòng cũ vẫn giữ)
            }
            $audit = app(AuditService::class);
            $audit->requireBatch($model);
            $audit->record($model, 'deleted', $model->auditSnapshot(! $model->isSoftDeletable()));
            $audit->deleted[$model->getMorphClass().':'.$model->getKey()] = true;

            // Rà soát P3: quan hệ của các mục con nạp một lần cho cả lô; mục gốc thì truy vấn (quan hệ nạp từ ngoài có thể đã cũ)
            // ponytail: việc có việc con vẫn tốn một truy vấn mỗi quan hệ cho lô con của nó; nạp lồng nhiều tầng nếu dự án rất lớn
            foreach ($model->auditCascade() as $relation) {
                $children = $audit->cascading && $model->relationLoaded($relation) ? $model->getRelation($relation) : $model->{$relation}()->get();
                if ($children->isNotEmpty()) {
                    $children->load($children->first()->auditCascade());
                }
                $audit->cascading++;
                try {
                    foreach ($children as $child) {
                        // Việc con có thể vừa bị xóa kèm việc cha trong cùng vòng (xóa dự án)
                        if (! isset($audit->deleted[$child->getMorphClass().':'.$child->getKey()])) {
                            $child->delete();
                        }
                    }
                } finally {
                    $audit->cascading--;
                }
            }
        });

        if (static::isSoftDeletable()) {
            static::restored(fn ($model) => app(AuditService::class)->record($model, 'restored'));
        }
    }

    public function audits(string $event): bool
    {
        return in_array($event, $this->audit['events']);
    }

    public function auditCascade(): array
    {
        return $this->audit['cascade'] ?? [];
    }

    public function auditFields(): array
    {
        return $this->audit['fields'] ?? [];
    }

    /** Giá trị thô; xóa hẳn thì lưu đủ cột để Undo tạo lại đúng dòng cũ. */
    public function auditSnapshot(bool $full): array
    {
        $raw = array_diff_key($this->getAttributes(), array_flip($this->audit['except'] ?? []));

        if ($full) {
            return $raw;
        }
        $values = array_filter(array_intersect_key($raw, array_flip($this->auditFields())), fn ($v) => $v !== null);

        foreach ($values as $key => $value) {
            $values[$key] = $this->auditValue($key, $value);
        }

        return $values;
    }

    /** Cột JSON lưu vào nhật ký dạng đã giải mã (đọc được ở History, đặt lại được bằng setAttribute). */
    public function auditValue(string $key, mixed $raw): mixed
    {
        return $this->hasCast($key, ['array', 'json']) ? json_decode($raw ?? 'null', true) : $raw;
    }

    /** Dự án của dòng nhật ký (Activity); null là không thuộc dự án. */
    public function auditProjectId(): ?int
    {
        return $this->getAttribute('project_id');
    }

    /** Chủ của mục cá nhân (người được xem và khôi phục khi không thuộc dự án). */
    public function auditOwnerId(): ?int
    {
        return $this->getAttribute('user_id');
    }

    /** Nơi chứa ngoài dự án (việc cha, việc, message...), kể cả khi đang trong Trash. */
    public function auditContainer(): ?Model
    {
        return null;
    }

    /** @return MorphMany<AuditLog, $this> */
    public function auditLogs(): MorphMany
    {
        return $this->morphMany(AuditLog::class, 'auditable');
    }
}
