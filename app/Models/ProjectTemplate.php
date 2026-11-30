<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Mẫu do một người tự lưu (2026-11-05), chỉ người đó thấy và dùng. Không vào Trash: xóa là xóa hẳn sau khi hỏi xác nhận. */
#[Fillable(['user_id', 'name', 'content', 'used_at'])]
class ProjectTemplate extends Model
{
    protected function casts(): array
    {
        return ['content' => 'array', 'used_at' => 'datetime'];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
