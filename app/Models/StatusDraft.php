<?php

namespace App\Models;

use App\Support\Html;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * BR03.07: bản nháp của bài cập nhật trạng thái (update_id: đang sửa bài đã đăng). Chỉ người viết và người cùng soạn thấy nên
 * không vào nhật ký, Trash; xóa là xóa hẳn.
 */
#[Fillable(['project_id', 'author_id', 'update_id', 'status', 'title', 'body', 'highlights', 'fields', 'collaborators', 'base_at'])]
class StatusDraft extends Model
{
    /** Field của bài ẩn, hiện được ở Show or hide fields. */
    const FIELDS = ['owner', 'dates'];

    protected $attributes = ['title' => ''];

    /** @return Attribute<string|null, string|null> */
    protected function body(): Attribute
    {
        return Attribute::set(fn (?string $v) => Html::description($v));
    }

    /**
     * Ô trống gửi lên thành null (ConvertEmptyStringsToNull).
     *
     * @return Attribute<string, string|null>
     */
    protected function title(): Attribute
    {
        return Attribute::set(fn (?string $v) => (string) $v);
    }

    protected function casts(): array
    {
        return ['highlights' => 'array', 'fields' => 'array', 'collaborators' => 'array', 'base_at' => 'datetime'];
    }

    /** @return BelongsTo<Project, $this> */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    /** @return BelongsTo<User, $this> */
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    /** @return BelongsTo<StatusUpdate, $this> */
    public function post(): BelongsTo
    {
        return $this->belongsTo(StatusUpdate::class, 'update_id');
    }
}
