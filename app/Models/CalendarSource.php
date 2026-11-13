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

    // BR32: "Gửi vào Inbox" mặc định bật (có sẵn trên model vừa tạo, không chỉ trong CSDL)
    protected $attributes = ['send_to_inbox' => true];

    protected function casts(): array
    {
        return ['url' => 'encrypted', 'send_to_inbox' => 'boolean', 'last_synced_at' => 'datetime'];
    }

    /** Đợt 15: tiêu đề chứa một cụm trong skip_words (mỗi dòng một cụm, không phân biệt hoa thường) thì bỏ qua. */
    public function skips(?string $title): bool
    {
        return collect(preg_split('/\R/', (string) $this->skip_words))->map(fn ($w) => trim($w))->filter()
            ->contains(fn ($w) => mb_stripos((string) $title, $w) !== false);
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
            ->where('tasks.status', Task::INBOX);
    }
}
