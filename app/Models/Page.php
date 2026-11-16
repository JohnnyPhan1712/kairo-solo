<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Attributes\Unguarded;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/** Thuộc đúng một trong user (page cá nhân), project (CHECK ở CSDL). */
#[Unguarded]
class Page extends Model
{
    use Auditable, SoftDeletes {
        Auditable::auditSnapshot as baseAuditSnapshot;
    }

    // Mỗi lần lưu một phiên bản (BR21); tệp của page xóa kèm (BR20)
    protected array $audit = [
        'events' => ['created', 'updated', 'deleted'],
        'fields' => ['title', 'content'],
        'cascade' => ['attachments', 'comments'], // Đợt 24: bình luận gắn chữ đi cùng page
    ];

    protected static function booted(): void
    {
        static::saving(function (Page $page) {
            $page->position ??= 0;
            if ($page->isDirty('content') && ! $page->isDirty('content_text')) {
                $page->content_text = self::extractText($page->content);
            }
        });
    }

    /** Văn bản thuần từ JSON của Tiptap (hoặc HTML) để tìm kiếm và xem trước ở thẻ Documents / History. */
    public static function extractText(mixed $node): string
    {
        $walk = function (mixed $n) use (&$walk): string {
            if (! is_array($n)) {
                return strip_tags((string) $n);
            }
            $sep = in_array($n['type'] ?? '', ['paragraph', 'heading', 'blockquote', 'codeBlock', 'tableRow']) ? "\n" : '';

            return ($n['text'] ?? '').implode('', array_map($walk, $n['content'] ?? [])).$sep;
        };

        return preg_replace("/\n\s*\n+/", "\n", trim($walk($node)));
    }

    /** BR21: mỗi phiên bản lưu đủ title và content (kể cả khi rỗng) để History khôi phục nguyên bản. */
    public function auditSnapshot(bool $full): array
    {
        return $full ? $this->baseAuditSnapshot(true) : ['title' => $this->title, 'content' => $this->content];
    }

    protected function casts(): array
    {
        return ['content' => 'array', 'wide' => 'boolean'];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function comments()
    {
        return $this->hasMany(Comment::class);
    }

    public function project()
    {
        return $this->belongsTo(Project::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'creator_id');
    }

    public function attachments()
    {
        return $this->morphMany(Attachment::class, 'attachable');
    }
}
