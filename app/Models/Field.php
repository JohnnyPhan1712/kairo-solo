<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\WithoutTimestamps;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/** Thuộc đúng một trong user (My tasks), project (CHECK ở CSDL). Giá trị nằm ở tasks.field_values theo id field. */
#[Fillable(['user_id', 'project_id', 'name', 'type', 'options', 'format', 'system_key', 'position', 'edit_access', 'editor_ids'])]
#[WithoutTimestamps]
class Field extends Model
{
    use Auditable;

    const SECTION = 'section';

    const POINTS = 'points';

    // Đợt 20: ai sửa được field dự án (giá trị và định nghĩa)
    const ACCESS = ['all', 'owner', 'selected'];

    // Thêm, đổi tên, xóa section/option là sửa options (BR15.01); xóa hẳn, Undo tạo lại từ old_values (BR15.04)
    protected array $audit = [
        'events' => ['created', 'updated', 'deleted'],
        'fields' => ['name', 'options', 'format', 'edit_access', 'editor_ids'],
    ];

    protected function casts(): array
    {
        return ['options' => 'array', 'format' => 'array', 'editor_ids' => 'array'];
    }

    /**
     * Đợt 20: sửa được field này (giá trị trên việc và định nghĩa). Field cá nhân: chủ của nó. Field dự án: Biên tập trở
     * lên ở dự án chưa lưu trữ, rồi theo Field access; Section không bị giới hạn thêm (Story points thì có, như Asana cho cột có sẵn).
     */
    public function editableBy(User $user): bool
    {
        if (! $this->project_id) {
            return $this->user_id === $user->id;
        }
        if (! $this->project?->isEditableBy($user)) {
            return false;
        }

        return $this->system_key === self::SECTION || $this->edit_access === 'all'
            || $this->project->roleOf($user) === ProjectMember::OWNER
            || ($this->edit_access === 'selected' && in_array($user->id, $this->editor_ids ?? [], true));
    }

    /**
     * Field People: id người chọn được (2026-11-30). Field dự án: thành viên hiện tại, kể cả Chỉ xem. Field cá nhân: mình và
     * người đang chung dự án với mình.
     *
     * @return list<string>
     */
    public function peopleIds(): array
    {
        $ids = $this->project_id
            ? ProjectMember::where('project_id', $this->project_id)->pluck('user_id')
            : ProjectMember::whereIn('project_id', $this->user->projects()->select('projects.id'))->pluck('user_id')->push($this->user_id);

        return $ids->unique()->map(strval(...))->values()->all();
    }

    /** Rà soát L3: mã phiên bản của danh sách option (bảng fields không có updated_at); trình duyệt gửi lại, lệch thì 409. */
    public function version(): string
    {
        return substr(md5(json_encode($this->options ?? [])), 0, 12);
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<Project, $this> */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    /** Field Section hệ thống; thứ tự option là thứ tự section (BR04.03). */
    /** Section mặc định (2026-11-27, như Asana): My tasks của tài khoản mới, dự án Blank. Việc mới vào section đầu. */
    public const MY_SECTIONS = ['Recently assigned', 'Do today', 'Do next week', 'Do later'];

    public const PROJECT_SECTIONS = ['To do', 'Doing', 'Done'];

    public static function section(array $names): array
    {
        return [
            'name' => 'Section',
            'type' => 'single_select',
            'system_key' => self::SECTION,
            'options' => array_map(self::option(...), $names),
            'position' => 0,
        ];
    }

    /** Field Section của dự án hoặc của My tasks một người. */
    public static function sectionOf(Project|User $owner): self
    {
        return $owner->fields()->where('system_key', self::SECTION)->firstOrFail();
    }

    /** Field Story points hệ thống của dự án (BR08.01). */
    public static function storyPoints(): array
    {
        return ['name' => 'Story points', 'type' => 'number', 'system_key' => self::POINTS, 'position' => 1];
    }

    public static function option(string $name, ?string $color = null): array
    {
        return ['id' => Str::random(8), 'name' => $name, 'color' => $color];
    }
}
