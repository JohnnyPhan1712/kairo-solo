<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** 2026-11-26, Meeting bước 4: tài khoản Google của một người (token mã hóa, không bao giờ gửi ra giao diện). */
#[Fillable(['user_id', 'email', 'scopes', 'refresh_token', 'access_token', 'expires_at', 'needs_reconnect', 'push_calendar', 'imported_at'])]
#[Hidden(['refresh_token', 'access_token'])]
class GoogleConnection extends Model
{
    protected function casts(): array
    {
        return [
            'refresh_token' => 'encrypted', 'access_token' => 'encrypted',
            'expires_at' => 'datetime', 'imported_at' => 'datetime', 'needs_reconnect' => 'boolean', 'push_calendar' => 'boolean',
        ];
    }

    /** 2026-11-27: người dùng đã cấp quyền này (GoogleService::*_SCOPE) chưa. */
    public function allows(string $scope): bool
    {
        return in_array($scope, explode(' ', (string) $this->scopes), true);
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
