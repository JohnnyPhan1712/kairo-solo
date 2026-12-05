<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Phiên bản lưu tự động của Page (gom 30 phút như Asana, BR10.02, UC15.02).
 *
 * @property Carbon $saved_at thời điểm lưu cuối cùng trong cửa sổ 30 phút
 * @property Carbon $created_at thời điểm mở cửa sổ 30 phút của phiên bản
 */
#[Fillable(['page_id', 'user_id', 'title', 'content', 'saved_at', 'created_at'])]
class PageVersion extends Model
{
    const MERGE_MINUTES = 30; // như Asana: "Saved automatically every 30 minutes."

    const UPDATED_AT = null;

    protected function casts(): array
    {
        return [
            'content' => 'array',
            'saved_at' => 'datetime',
            'created_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Page, $this> */
    public function page(): BelongsTo
    {
        return $this->belongsTo(Page::class);
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
