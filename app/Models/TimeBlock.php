<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\WithoutTimestamps;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['task_id', 'user_id', 'start_at', 'end_at'])]
#[WithoutTimestamps]
class TimeBlock extends Model
{
    use Auditable;

    // BR12.01: chỉ ghi xóa (dời, đổi độ dài không ghi); Undo tạo lại
    protected array $audit = ['events' => ['deleted']];

    public function auditProjectId(): ?int
    {
        return Task::withTrashed()->find($this->task_id)?->project_id;
    }

    protected function casts(): array
    {
        return ['start_at' => 'datetime', 'end_at' => 'datetime'];
    }

    /** @return BelongsTo<Task, $this> */
    public function task(): BelongsTo
    {
        return $this->belongsTo(Task::class);
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
