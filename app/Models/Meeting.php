<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** 2026-11-26, Meeting như Asana AI Meetings: bản chép lời, biên bản (Page ẩn khỏi Documents), việc gợi ý chờ duyệt. */
#[Fillable(['user_id', 'project_id', 'page_id', 'calendar_event_id', 'source', 'external_id', 'title', 'started_at', 'ended_at',
    'status', 'error', 'attendees', 'transcript', 'suggestions', 'parts', 'last_chunk_at'])]
class Meeting extends Model
{
    const STATUSES = ['recording', 'processing', 'ready', 'failed'];

    protected function casts(): array
    {
        return [
            'started_at' => 'datetime', 'ended_at' => 'datetime', 'last_chunk_at' => 'datetime',
            'attendees' => 'array', 'transcript' => 'array', 'suggestions' => 'array', 'parts' => 'array',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<Project, $this> */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    /** @return BelongsTo<Page, $this> */
    public function page(): BelongsTo
    {
        return $this->belongsTo(Page::class);
    }

    /** @return BelongsTo<CalendarEvent, $this> */
    public function calendarEvent(): BelongsTo
    {
        return $this->belongsTo(CalendarEvent::class);
    }
}
