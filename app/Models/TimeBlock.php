<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\WithoutTimestamps;
use Illuminate\Database\Eloquent\Model;

#[Fillable(['task_id', 'user_id', 'start_at', 'end_at'])]
#[WithoutTimestamps]
class TimeBlock extends Model
{
    use Auditable;

    // BR39: chỉ ghi xóa (dời, đổi độ dài không ghi); Undo tạo lại
    protected array $audit = ['events' => ['deleted']];

    public function auditProjectId(): ?int
    {
        return Task::withTrashed()->find($this->task_id)?->project_id;
    }
    protected function casts(): array
    {
        return ['start_at' => 'datetime', 'end_at' => 'datetime'];
    }

    public function task()
    {
        return $this->belongsTo(Task::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
