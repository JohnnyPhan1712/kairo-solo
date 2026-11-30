<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Services\TimeEntryService;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Một lần ghi giờ (BR07.01): `project_id` là dự án của việc lúc ghi, không đổi khi việc chuyển đi. `general`: giờ chung của dự án
 * (General work on project, không gắn việc). `billable` null là chưa chọn (Choose if billable).
 */
#[Fillable(['task_id', 'project_id', 'user_id', 'minutes', 'spent_on', 'billable', 'description', 'general'])]
class TimeEntry extends Model
{
    use Auditable;

    // D5: ghi mới không vào Activity; xóa hẳn, Undo tạo lại
    protected array $audit = ['events' => ['updated', 'deleted'], 'fields' => ['minutes', 'spent_on', 'billable', 'description']];

    protected static function booted(): void
    {
        static::saving(fn (TimeEntry $entry) => app(TimeEntryService::class)->check($entry)); // gồm cả Undo tạo lại
        static::deleting(fn (TimeEntry $entry) => app(TimeEntryService::class)->checkUnlocked($entry, User::whereKey($entry->user_id)->lockForUpdate()->firstOrFail()));
    }

    public function auditContainer(): ?Model
    {
        return $this->task_id ? Task::withTrashed()->find($this->task_id) : ($this->general ? $this->project : null);
    }

    protected function casts(): array
    {
        return ['minutes' => 'integer', 'spent_on' => 'date', 'billable' => 'boolean', 'general' => 'boolean'];
    }

    /** @return BelongsTo<Task, $this> */
    public function task(): BelongsTo
    {
        return $this->belongsTo(Task::class);
    }

    /** @return BelongsTo<Project, $this> */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
