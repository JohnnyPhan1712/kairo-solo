<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Services\PageVersionService;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Str;

/**
 * Thuộc đúng một trong user (page cá nhân), project (CHECK ở CSDL).
 *
 * @property ?string $version mã phiên bản của title + content (BR10.02), đổi ở mọi lần ghi
 * @property ?string $category cột thêm trong vòng lặp của migration 2026_11_15_000000 nên Larastan không tự đọc được
 */
#[Fillable(['user_id', 'project_id', 'title', 'icon', 'content', 'content_text', 'position', 'creator_id', 'category', 'wide', 'based_on_id'])]
class Page extends Model
{
    use Auditable, SoftDeletes {
        Auditable::auditSnapshot as baseAuditSnapshot;
    }

    // Mỗi lần lưu một phiên bản (BR10.02); tệp của page xóa kèm (BR10.01)
    protected array $audit = [
        'events' => ['created', 'updated', 'deleted'],
        'fields' => ['title', 'content'],
        'cascade' => ['attachments', 'comments'], // Đợt 24: bình luận gắn chữ đi cùng page
    ];

    protected static function booted(): void
    {
        static::saving(function (Page $page) {
            $page->position ??= 0;
            if ($page->isDirty(['title', 'content']) && ! $page->isDirty('version')) {
                $page->version = Str::random(12);
            }
            if ($page->isDirty('content') && ! $page->isDirty('content_text')) {
                $page->content_text = self::extractText($page->content);
            }
            if ($page->content_text !== null) {
                $page->content_text = mb_strcut($page->content_text, 0, 65535, 'UTF-8'); // S5: cột TEXT 64 KB; chữ để tìm kiếm, cắt bớt thay vì lỗi 500
            }
        });

        static::created(fn (Page $page) => app(PageVersionService::class)->record($page, true));
        static::updated(fn (Page $page) => $page->wasChanged(['title', 'content']) && app(PageVersionService::class)->record($page));
    }

    /** Văn bản thuần từ JSON của Tiptap (hoặc HTML) để tìm kiếm và xem trước ở thẻ Documents / History. */
    public static function extractText(mixed $node): string
    {
        $walk = function (mixed $n) use (&$walk): string {
            if (! is_array($n)) {
                return strip_tags((string) $n);
            }
            $sep = in_array($n['type'] ?? '', ['paragraph', 'heading', 'blockquote', 'callout', 'column', 'codeBlock', 'tableRow']) ? "\n" : '';

            $latex = isset($n['attrs']['latex']) ? $n['attrs']['latex'].' ' : ''; // 2026-11-22: công thức tìm được theo mã LaTeX

            return ($n['text'] ?? '').$latex.implode('', array_map($walk, $n['content'] ?? [])).$sep;
        };

        return preg_replace("/\n\s*\n+/", "\n", trim($walk($node)));
    }

    /** Nhật ký chỉ giữ tiêu đề gọn; nội dung từng phiên bản nằm riêng ở bảng page_versions (BR10.02). */
    public function auditSnapshot(bool $full): array
    {
        return $full ? $this->baseAuditSnapshot(true) : ['title' => $this->title];
    }

    protected function casts(): array
    {
        return ['content' => 'array', 'wide' => 'boolean'];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return HasMany<Comment, $this> */
    public function comments(): HasMany
    {
        return $this->hasMany(Comment::class);
    }

    /** @return BelongsTo<Project, $this> */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    /** @return BelongsTo<User, $this> */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'creator_id');
    }

    /** 2026-11-26: biên bản của một meeting thì không hiện ở Documents (như Asana, chỉ ở trang Meetings). @return HasOne<Meeting, $this> */
    public function meeting(): HasOne
    {
        return $this->hasOne(Meeting::class);
    }

    /** @return HasMany<PageVersion, $this> */
    public function versions(): HasMany
    {
        return $this->hasMany(PageVersion::class);
    }

    /** @return MorphMany<Attachment, $this> */
    public function attachments(): MorphMany
    {
        return $this->morphMany(Attachment::class, 'attachable');
    }
}
