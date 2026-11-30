<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/** Đơn giá mỗi giờ của một người ở một dự án (BR07.03), chỉ Chủ dự án thấy; người rời dự án vẫn giữ. Không Auditable. */
#[Fillable(['project_id', 'user_id', 'rate'])]
class ProjectRate extends Model
{
    protected function casts(): array
    {
        return ['rate' => 'decimal:2'];
    }
}
