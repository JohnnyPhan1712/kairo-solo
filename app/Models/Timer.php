<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Đồng hồ đang chạy của một người (BR07.02). */
#[Fillable(['user_id', 'task_id', 'started_at'])]
class Timer extends Model
{
    protected $primaryKey = 'user_id';

    public $incrementing = false;

    public $timestamps = false;

    protected function casts(): array
    {
        return ['started_at' => 'datetime'];
    }

    /**
     * Cả việc trong Trash: giờ đã đếm vẫn lưu.
     *
     * @return BelongsTo<Task, $this>
     */
    public function task(): BelongsTo
    {
        return $this->belongsTo(Task::class)->withTrashed();
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
