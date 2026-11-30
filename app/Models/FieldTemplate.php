<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Mẫu do một người tự lưu (2026-11-05), chỉ người đó thấy và dùng. Không vào Trash: xóa là xóa hẳn sau khi hỏi xác nhận. */
#[Fillable(['user_id', 'name', 'type', 'options', 'format'])]
class FieldTemplate extends Model
{
    protected function casts(): array
    {
        return ['options' => 'array', 'format' => 'array'];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
