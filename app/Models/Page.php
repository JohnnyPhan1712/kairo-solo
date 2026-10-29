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
    use Auditable, SoftDeletes;

    // Mỗi lần lưu một phiên bản (BR41); tệp của page xóa kèm (BR16)
    protected array $audit = [
        'events' => ['created', 'updated', 'deleted'],
        'fields' => ['title', 'content'],
        'cascade' => ['attachments'],
    ];

    protected function casts(): array
    {
        return ['content' => 'array', 'field_values' => 'array'];
    }

    public function user()
    {
        return $this->belongsTo(User::class);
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
