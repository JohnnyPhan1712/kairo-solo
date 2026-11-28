<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Email phụ (Email forwarding kiểu Asana, 2026-11-28): chỉ để nhận ra người gửi thư tới địa chỉ chung, không đăng nhập, không nhận thông báo. */
#[Fillable(['email', 'verified_at'])]
class UserEmail extends Model
{
    protected function casts(): array
    {
        return ['verified_at' => 'datetime'];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
