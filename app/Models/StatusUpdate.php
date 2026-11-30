<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Support\Html;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/** BR04.07: bài cập nhật trạng thái của dự án; nhãn của dự án (projects.status) là của bài mới nhất còn lại. */
#[Fillable(['project_id', 'author_id', 'status', 'title', 'body', 'highlights', 'fields', 'edited_at'])]
class StatusUpdate extends Model
{
    use Auditable, SoftDeletes;

    protected array $audit = [
        'events' => ['created', 'updated', 'deleted'],
        'fields' => ['title', 'status', 'body'],
    ];

    protected static function booted(): void
    {
        $sync = fn (StatusUpdate $u) => Project::withTrashed()->whereKey($u->project_id)
            ->update(['status' => self::where('project_id', $u->project_id)->latest('id')->value('status')]);
        static::saved($sync);
        static::deleted($sync);
    }

    public function auditOwnerId(): ?int
    {
        return $this->author_id;
    }

    /** @return Attribute<string|null, string|null> */
    protected function body(): Attribute
    {
        return Attribute::set(fn (?string $v) => Html::description($v));
    }

    protected function casts(): array
    {
        return ['edited_at' => 'datetime', 'highlights' => 'array', 'fields' => 'array'];
    }

    /** @return BelongsTo<Project, $this> */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    /** @return BelongsTo<User, $this> */
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }
}
