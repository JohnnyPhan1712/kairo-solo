<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Support\Html;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Thuộc đúng một trong task, message (CHECK ở CSDL).
 *
 * @property ?string $body_text chữ thuần để tìm kiếm (BR03.06)
 */
#[Fillable(['task_id', 'message_id', 'page_id', 'thread', 'quote', 'author_id', 'body', 'mentions', 'edited_at', 'resolved_at'])]
#[Hidden(['body_text'])]
class Comment extends Model
{
    use Auditable, SoftDeletes;

    protected array $audit = [
        'events' => ['updated', 'deleted'],
        'fields' => ['body'],
    ];

    public function auditContainer(): ?Model
    {
        return match (true) {
            (bool) $this->task_id => Task::withTrashed()->find($this->task_id),
            (bool) $this->page_id => Page::withTrashed()->find($this->page_id), // Đợt 24: bình luận gắn chữ của page
            default => Message::withTrashed()->find($this->message_id),
        };
    }

    public function auditProjectId(): ?int
    {
        return $this->auditContainer()?->project_id;
    }

    protected static function booted(): void
    {
        // BR03.06: chữ thuần để trang kết quả tìm kiếm khớp nội dung
        static::saving(function (Comment $m) {
            if ($m->isDirty('body')) {
                $m->body_text = Html::searchText($m->body);
            }
        });
    }

    public function auditOwnerId(): ?int
    {
        return $this->author_id;
    }

    protected function casts(): array
    {
        return ['mentions' => 'array', 'edited_at' => 'datetime', 'resolved_at' => 'datetime'];
    }

    /** @return BelongsTo<Page, $this> */
    public function page(): BelongsTo
    {
        return $this->belongsTo(Page::class);
    }

    /** @return BelongsTo<Task, $this> */
    public function task(): BelongsTo
    {
        return $this->belongsTo(Task::class);
    }

    /** @return BelongsTo<Message, $this> */
    public function message(): BelongsTo
    {
        return $this->belongsTo(Message::class);
    }

    /** @return BelongsTo<User, $this> */
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }
}
