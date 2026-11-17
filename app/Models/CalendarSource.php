<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/** NFR05: link .ics chứa mã xác thực nên mã hóa khi lưu và không lộ ra JSON. */
#[Unguarded]
#[Hidden(['url'])]
class CalendarSource extends Model
{
    use Auditable, SoftDeletes;

    // Không ghi url (NFR05)
    protected array $audit = [
        'events' => ['created', 'deleted'],
        'fields' => ['name', 'color'],
        'cascade' => ['inboxTasks'], // UC28 1b: mục Inbox đi theo nguồn, chung lô Undo (BR41)
    ];

    protected function casts(): array
    {
        return ['url' => 'encrypted', 'last_synced_at' => 'datetime', 'auto_task' => 'boolean'];
    }

    /** Đợt 15: tiêu đề chứa một cụm trong skip_words (mỗi dòng một cụm, không phân biệt hoa thường) thì bỏ qua. */
    public function skips(?string $title): bool
    {
        return $this->matches($this->skip_words, $title);
    }

    /** Đợt 26: only_words có ít nhất một cụm thì chỉ giữ sự kiện có tiêu đề chứa một cụm; trống là giữ hết. */
    public function keeps(?string $title): bool
    {
        return $this->matches($this->only_words, $title, true);
    }

    private function matches(?string $words, ?string $title, bool $whenEmpty = false): bool
    {
        $list = collect(preg_split('/\R/', (string) $words))->map(fn ($w) => trim($w))->filter();

        return $list->isEmpty() ? $whenEmpty : $list->contains(fn ($w) => mb_stripos((string) $title, $w) !== false);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function events()
    {
        return $this->hasMany(CalendarEvent::class, 'source_id');
    }

    /** Việc sinh từ sự kiện của nguồn còn ở Inbox (việc đã chuyển sang todo, done không tính). */
    public function inboxTasks()
    {
        return $this->hasManyThrough(Task::class, CalendarEvent::class, 'source_id', 'id', 'id', 'task_id')
            ->where('tasks.status', Task::INBOX)->where('tasks.source', 'ics'); // rà soát L1: chỉ mục do lịch sinh ra
    }
}
