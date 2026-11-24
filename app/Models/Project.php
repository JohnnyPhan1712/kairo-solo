<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/** Chủ dự án chỉ lưu ở project_members.role = owner (BR13). */
#[Fillable(['name', 'color', 'status', 'due_date', 'archived_at', 'dependency_shift', 'work_days', 'doc_categories', 'column_access'])]
class Project extends Model
{
    use Auditable, SoftDeletes;

    /** Đợt 25: nhãn Set status (như Asana), null là chưa đặt. */
    const STATUSES = ['on_track', 'at_risk', 'off_track', 'on_hold', 'complete', 'dropped'];

    protected array $audit = [
        'events' => ['created', 'updated', 'deleted'],
        'fields' => ['name', 'archived_at', 'status', 'due_date', 'color'],
        'cascade' => ['tasks', 'messages', 'pages', 'attachments'], // BR14, BR41
    ];

    protected function casts(): array
    {
        return ['archived_at' => 'datetime', 'due_date' => 'date', 'doc_categories' => 'array', 'column_access' => 'array'];
    }

    /** 16 màu (--r1..--r16 trong app.css) theo thứ tự sắc như bảng màu Asana; 1–6 là màu cũ nên dữ liệu sẵn có giữ nguyên. */
    const INKS = [7 => 'Light gray', 8 => 'Red', 1 => 'Orange', 9 => 'Yellow-orange', 10 => 'Yellow', 2 => 'Yellow-green', 3 => 'Green', 11 => 'Blue-green',
        4 => 'Aqua', 12 => 'Blue', 13 => 'Indigo', 5 => 'Purple', 14 => 'Magenta', 6 => 'Hot pink', 15 => 'Pink', 16 => 'Cool gray'];

    /** Màu (1–16) trong bảng màu của giao diện: màu đã chọn, chưa chọn thì suy từ id (rà soát H4; giữ % 6 để dự án cũ không đổi màu). */
    protected function routeColor(): Attribute
    {
        return Attribute::get(fn () => (int) ($this->color ?: $this->id % 6 + 1));
    }

    /** Cột có sẵn của việc khóa được bằng Field access (Đợt 20, như Asana: Assignee, Due date; Name thì không). */
    const LOCKABLE = ['assignee', 'due'];

    /** Đợt 20: sửa được cột có sẵn `assignee` | `due` theo Field access (quyền Biên tập đã kiểm ở Policy). */
    public function columnEditableBy(User $user, string $key): bool
    {
        $rule = $this->column_access[$key] ?? null;

        return ! $rule || $rule['access'] === 'all' || $this->roleOf($user) === ProjectMember::OWNER
            || ($rule['access'] === 'selected' && in_array($user->id, $rule['editors'] ?? [], true));
    }

    public function auditProjectId(): ?int
    {
        return $this->id;
    }

    /** Vai trò đã tra trong request này, theo "project:user" (rà soát P2). */
    private static array $roles = [];

    /**
     * Xóa vai trò đã nhớ: đầu mỗi request, đầu mỗi job của queue worker và mỗi khi một ProjectMember đổi (AppServiceProvider).
     */
    public static function forgetRoles(): void
    {
        self::$roles = [];
    }

    public function roleOf(?User $user): ?string
    {
        if (! $user) {
            return null;
        }
        $key = "$this->id:$user->id";
        if (! array_key_exists($key, self::$roles)) { // người ngoài dự án (null) cũng được nhớ
            self::$roles[$key] = $this->members()->where('user_id', $user->id)->value('role');
        }

        return self::$roles[$key];
    }

    /** Biên tập trở lên, dự án chưa lưu trữ, chưa xóa (Bảng 2.3, BR15). */
    public function isEditableBy(?User $user): bool
    {
        return ! $this->archived_at && ! $this->trashed()
            && in_array($this->roleOf($user), [ProjectMember::OWNER, ProjectMember::EDITOR]);
    }

    public function members()
    {
        return $this->hasMany(ProjectMember::class);
    }

    public function users()
    {
        return $this->belongsToMany(User::class, 'project_members')->withPivot('role', 'starred');
    }

    public function invitations()
    {
        return $this->hasMany(ProjectInvitation::class);
    }

    public function tasks()
    {
        return $this->hasMany(Task::class);
    }

    public function messages()
    {
        return $this->hasMany(Message::class);
    }

    public function fields()
    {
        return $this->hasMany(Field::class);
    }

    public function views()
    {
        return $this->hasMany(View::class);
    }

    public function pages()
    {
        return $this->hasMany(Page::class);
    }

    public function attachments()
    {
        return $this->morphMany(Attachment::class, 'attachable');
    }
}
