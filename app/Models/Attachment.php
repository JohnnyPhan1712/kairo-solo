<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;

/** Morph nên không có khóa ngoại tới chủ; ứng dụng kiểm tra chủ tồn tại. */
#[Fillable(['attachable_type', 'attachable_id', 'kind', 'inline', 'name', 'path', 'url', 'size', 'mime_type', 'creator_id', 'category'])]
class Attachment extends Model
{
    use Auditable, SoftDeletes;

    protected array $audit = [
        'events' => ['created', 'deleted'],
        'fields' => ['kind', 'name'],
    ];

    protected function casts(): array
    {
        return ['inline' => 'boolean']; // Đợt 23: ảnh chèn vào văn bản
    }

    protected static function booted(): void
    {
        // BR12.07: xóa hẳn khỏi Trash thì xóa cả tệp trên đĩa
        static::forceDeleted(fn (Attachment $a) => $a->path && Storage::delete($a->path));
    }

    /** @return MorphTo<Model, $this> */
    public function attachable(): MorphTo
    {
        return $this->morphTo();
    }

    /** @return BelongsTo<User, $this> */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'creator_id');
    }

    /** Chủ (việc, page, dự án, người dùng), kể cả khi đang trong Trash. */
    public function auditContainer(): ?Model
    {
        return Relation::getMorphedModel($this->attachable_type)::withoutGlobalScopes()->find($this->attachable_id);
    }

    public function auditProjectId(): ?int
    {
        $owner = $this->auditContainer();

        return $owner instanceof Project ? $owner->id : $owner?->project_id;
    }

    public function auditOwnerId(): ?int
    {
        return $this->auditContainer()?->auditOwnerId();
    }
}
