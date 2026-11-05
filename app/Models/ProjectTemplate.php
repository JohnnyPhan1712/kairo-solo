<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Model;

/** Mẫu do một người tự lưu (2026-11-05), chỉ người đó thấy và dùng. Không vào Trash: xóa là xóa hẳn sau khi hỏi xác nhận. */
#[Unguarded]
class ProjectTemplate extends Model
{
    protected function casts(): array
    {
        return ['content' => 'array'];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
