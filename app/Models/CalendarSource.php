<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/** NFR05: link .ics chứa mã xác thực nên mã hóa khi lưu và không lộ ra JSON. */
#[Fillable(['user_id', 'name', 'url', 'color', 'kind', 'sync_minutes', 'skip_words', 'only_words', 'last_synced_at', 'last_error'])]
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
        return ['url' => 'encrypted', 'last_synced_at' => 'datetime', 'sync_minutes' => 'integer'];
    }

    /** Rà soát N1, đổi tên 2026-11-19: nguồn Task đưa mọi sự kiện mới thành việc; nguồn Event chỉ là giờ bận, không Convert. */
    public function makesTasks(): bool
    {
        return $this->kind === 'task';
    }

    /**
     * Rà soát N2: tới lượt tự đồng bộ khi chưa đồng bộ được lần nào hoặc lần thành công cuối đã cũ hơn sync_minutes. Chừa một
     * phút vì lịch chạy mỗi 5 phút mà last_synced_at ghi lúc xong, trễ vài giây so với mốc chạy.
     */
    public function isDue(): bool
    {
        return ! $this->last_synced_at || $this->last_synced_at->lte(now()->subMinutes($this->sync_minutes - 1));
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
