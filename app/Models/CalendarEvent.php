<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\WithoutTimestamps;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['source_id', 'uid', 'recurrence_id', 'title', 'start_at', 'end_at', 'all_day', 'description', 'location', 'url', 'categories', 'organizer', 'attendees', 'attendee_emails', 'conference_url', 'is_meeting', 'task_id', 'hidden_at'])]
#[WithoutTimestamps]
class CalendarEvent extends Model
{
    protected function casts(): array
    {
        return ['start_at' => 'datetime', 'end_at' => 'datetime', 'all_day' => 'boolean', 'is_meeting' => 'boolean', 'hidden_at' => 'datetime'];
    }

    /** Sự kiện kiểu hạn (Moodle "is due"): cả ngày, hoặc không có độ dài. Hiện như mốc hạn. */
    public function isPoint(): bool
    {
        return $this->all_day || ! $this->end_at || $this->end_at->lte($this->start_at);
    }

    /** Link mở được (Đợt 15): trường URL nếu là http(s), không thì link http(s) đầu tiên trong mô tả. */
    public function link(): ?string
    {
        if ($this->conference_url) { // Bước 15 Meeting: link phòng họp lấy lúc đồng bộ
            return $this->conference_url;
        }
        if ($this->url && preg_match('#^https?://#i', $this->url)) {
            return $this->url;
        }

        return preg_match('#https?://[^\s<>"\']+#i', (string) $this->description, $m) ? rtrim($m[0], '.,;:)]') : null;
    }

    /** @return BelongsTo<CalendarSource, $this> */
    public function source(): BelongsTo
    {
        return $this->belongsTo(CalendarSource::class, 'source_id');
    }

    /** @return BelongsTo<Task, $this> */
    public function task(): BelongsTo
    {
        return $this->belongsTo(Task::class);
    }
}
