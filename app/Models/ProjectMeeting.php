<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** 2026-12-02, cuộc họp sắp tới của một dự án (BR11.11): bản chụp sự kiện lịch, khớp calendar_events theo uid + recurrence_id. */
#[Fillable(['project_id', 'user_id', 'uid', 'recurrence_id', 'google_event_id', 'title', 'start_at', 'end_at', 'conference_url', 'agenda', 'attendees', 'attendee_emails'])]
class ProjectMeeting extends Model
{
    protected function casts(): array
    {
        return ['start_at' => 'datetime', 'end_at' => 'datetime'];
    }

    /** @return BelongsTo<Project, $this> */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
