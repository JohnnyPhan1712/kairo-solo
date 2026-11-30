<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\WithoutTimestamps;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** owner_flag là cột sinh, không gán. */
#[Fillable(['project_id', 'user_id', 'role', 'owner_flag', 'starred', 'status_reminder'])]
#[WithoutTimestamps]
class ProjectMember extends Model
{
    use Auditable;

    const OWNER = 'owner';

    const EDITOR = 'editor';

    const COMMENTER = 'commenter';

    const VIEWER = 'viewer';

    /** Làm được việc: sửa, được giao việc, ghi giờ. */
    const WORKERS = [self::OWNER, self::EDITOR];

    /** Vai trò mời, đổi được (Chủ dự án chỉ chuyển qua transfer). */
    const GIVEN = [self::EDITOR, self::COMMENTER, self::VIEWER];

    protected array $audit = [
        'events' => ['created', 'updated', 'deleted'],
        'fields' => ['user_id', 'role'],
        'except' => ['owner_flag'],
    ];

    /** "an Editor": chỗ ghép câu "as …" trong email, Inbox. */
    public static function as(string $role): string
    {
        return ($role === self::EDITOR ? 'an ' : 'a ').ucfirst($role);
    }

    protected function casts(): array
    {
        return ['starred' => 'boolean', 'status_reminder' => 'boolean', 'status_reminded_on' => 'date'];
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
