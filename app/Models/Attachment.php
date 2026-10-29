<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/** Morph nên không có khóa ngoại tới chủ; ứng dụng kiểm tra chủ tồn tại. */
#[Unguarded]
class Attachment extends Model
{
    use SoftDeletes;

    protected function casts(): array
    {
        return ['field_values' => 'array'];
    }

    public function attachable()
    {
        return $this->morphTo();
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'creator_id');
    }
}
