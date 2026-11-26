<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** 2026-11-26, Meeting bước 4: tài khoản Google của một người (token mã hóa, không bao giờ gửi ra giao diện). */
#[Fillable(['user_id', 'email', 'refresh_token', 'access_token', 'expires_at', 'needs_reconnect', 'imported_at'])]
#[Hidden(['refresh_token', 'access_token'])]
class GoogleConnection extends Model
{
    protected function casts(): array
    {
        return [
            'refresh_token' => 'encrypted', 'access_token' => 'encrypted',
            'expires_at' => 'datetime', 'imported_at' => 'datetime', 'needs_reconnect' => 'boolean',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
