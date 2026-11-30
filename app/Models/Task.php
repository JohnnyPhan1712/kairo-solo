<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Services\AuditService;
use App\Services\CollaboratorService;
use App\Support\Html;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/** @property ?string $description_text chữ thuần của mô tả để tìm kiếm (BR03.06) */
#[Fillable(['project_id', 'parent_id', 'creator_id', 'assignee_id', 'assigned_by', 'assigned_at', 'title', 'description', 'status', 'start_date', 'start_time', 'due_at', 'repeat', 'estimate_minutes', 'planned_on', 'is_milestone', 'position', 'my_position', 'source', 'source_ref', 'field_values', 'completed_at'])]
#[Hidden(['description_text'])]
class Task extends Model
{
    use Auditable, SoftDeletes {
        Auditable::auditSnapshot as baseAuditSnapshot;
    }

    // BR02.02: To do, Done (2026-11-19 bỏ Inbox, Pending như Asana: giao là vào thẳng My tasks)
    const TODO = 'todo';

    const DONE = 'done';

    protected array $audit = [
        'events' => ['created', 'updated', 'deleted'],
        // planned_on không ghi (như dời khối giờ, BR12.01)
        'fields' => ['title', 'description', 'status', 'start_date', 'start_time', 'due_at', 'repeat', 'estimate_minutes', 'assignee_id', 'project_id', 'parent_id', 'is_milestone', 'field_values'],
        'cascade' => ['subtasks', 'comments', 'attachments'],
    ];

    /** BR03.04: ảnh chụp lúc tạo, xóa việc dự án bỏ field cá nhân (chỉ chủ thấy), như dòng sửa ở AuditService::diff. */
    public function auditSnapshot(bool $full): array
    {
        $values = $this->baseAuditSnapshot($full); // việc luôn xóa mềm nên $full không xảy ra, field_values đã giải mã
        if ($this->project_id && ! empty($values['field_values'])) {
            $personal = Field::whereIn('id', array_keys($values['field_values']))->whereNotNull('user_id')->pluck('id')->all();
            $values['field_values'] = array_diff_key($values['field_values'], array_flip($personal));
        }

        return $values;
    }

    protected static function booted(): void
    {
        // BR12.07: khôi phục về section cũ, section không còn thì về section đầu
        static::restoring(function (Task $task) {
            $values = $task->field_values ?? [];
            $sections = Field::whereIn('id', array_keys($values))->where('system_key', Field::SECTION)->get();
            foreach ($sections as $section) {
                if (! in_array($values[$section->id], array_column($section->options, 'id'))) {
                    $values[$section->id] = $section->options[0]['id'];
                }
            }
            $task->field_values = $values ?: null;

            // BR04.01: người phụ trách đã rời dự án trong lúc việc nằm trong Trash thì về chưa giao
            // (dự án có thể còn trong Trash: khôi phục dự án thì các việc được khôi phục trước)
            if ($task->project_id && $task->assignee_id
                && ! Project::withTrashed()->find($task->project_id)->roleOf($task->assignee)) {
                $task->assignee_id = null;
                $task->planned_on = null; // kế hoạch ngày là của người phụ trách cũ
            }
        });

        // Rà soát D4: người giao, lúc giao là người làm lần đổi người phụ trách gần nhất (như audit_logs.user_id trước đây)
        static::saving(function (Task $task) {
            if ($task->isDirty('description')) {
                $task->description_text = Html::searchText($task->getAttributes()['description'] ?? null); // BR03.06: tìm trong mô tả; shortcut: ghi mô tả bằng DB::table, update hàng loạt, saveQuietly thì cột này cũ, khi thêm đường ghi như vậy thì tự gọi Html::searchText
            }
            if ($task->isDirty('assignee_id')) {
                $task->assigned_by = $task->assignee_id ? app(AuditService::class)->actorId() : null;
                $task->assigned_at = $task->assignee_id ? now() : null;
            }
        });

        // 2026-11-19 (như Asana): giao cho người khác (lúc tạo, giao lại, việc con) thành dòng "assigned" ở Inbox của người được
        // giao; mọi đường giao đều qua đây. Người tự nhận thì InboxNotification::send bỏ qua; hệ thống tạo (đồng bộ lịch,
        // assigned_by rỗng) thì không báo từng việc (IcsSyncService gửi một dòng gộp).
        static::saved(function (Task $task) {
            if ($task->assignee_id && $task->assigned_by && ($task->wasRecentlyCreated || $task->wasChanged('assignee_id'))) {
                InboxNotification::send($task->assignee_id, 'assigned', $task, $task->assigned_by);
            }
            // 2026-12-01, như Asana: người tạo, người phụ trách (mọi đường tạo, giao) tự thành collaborator; người cũ giữ.
            // Lần lưu tạo không có getChanges (chỉ UPDATE mới ghi), nên lần lưu sau của cùng bản không theo dõi lại người tạo
            $created = $task->wasRecentlyCreated && ! $task->getChanges();
            if ($task->project_id && ($created || $task->wasChanged('assignee_id'))) {
                app(CollaboratorService::class)->follow($task, [$created ? $task->creator_id : null, $task->assignee_id]);
            }
        });
    }

    /** Cuối danh sách: position của dự án hoặc my_position của người phụ trách (BR03.02). */
    public static function nextPosition(string $column, int $id, string $order): int
    {
        return (int) self::where($column, $id)->max($order) + 1;
    }

    /** Vào section đầu và cuối thứ tự My tasks của người phụ trách (BR03.03, BR03.02); chưa lưu. */
    public function putInMyTasks(User $owner): void
    {
        $section = Field::sectionOf($owner);
        $values = $this->field_values ?? [];
        $values[$section->id] ??= $section->options[0]['id'];
        $this->field_values = $values;
        $this->my_position ??= self::nextPosition('assignee_id', $owner->id, 'my_position');
    }

    /** Việc cá nhân chỉ người phụ trách thấy. */
    public function auditOwnerId(): ?int
    {
        return $this->assignee_id ?? $this->creator_id;
    }

    /** Việc $user thấy được (BR02.05, như TaskPolicy::view): dự án mình là thành viên (mọi vai trò) hoặc việc cá nhân của mình; xóa mềm tự bị loại. */
    public function scopeVisibleTo(Builder $query, User $user): void
    {
        $query->where(fn ($w) => $w
            ->whereHas('project.members', fn ($m) => $m->where('user_id', $user->id))
            ->orWhere(fn ($p) => $p->whereNull('project_id')
                ->whereRaw('COALESCE(assignee_id, creator_id) = ?', [$user->id]))); // giống auditOwnerId()
    }

    public function auditContainer(): ?Model
    {
        return $this->parent_id ? Task::withTrashed()->find($this->parent_id) : null;
    }

    /**
     * Đợt 14: mọi đường ghi mô tả (panel, email, CSV, .ics, Convert, khôi phục) đều qua bộ lọc: HTML của editor được lọc
     * theo danh sách thẻ cho phép, chữ thường giữ nguyên, rỗng thành null.
     */
    protected function description(): Attribute
    {
        return Attribute::make(set: fn (?string $v) => Html::description($v));
    }

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'due_at' => 'datetime',
            'estimate_minutes' => 'integer',
            'planned_on' => 'date',
            'is_milestone' => 'boolean',
            'field_values' => 'array',
            'completed_at' => 'datetime',
            'assigned_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Project, $this> */
    public function project(): BelongsTo
    {
        return $this->belongsTo(Project::class);
    }

    /** @return BelongsTo<Task, $this> */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(Task::class, 'parent_id');
    }

    /** @return HasMany<Task, $this> */
    public function subtasks(): HasMany
    {
        return $this->hasMany(Task::class, 'parent_id')->orderBy('position')->orderBy('id'); // thứ tự trong việc cha (2026-11-22)
    }

    /** @return BelongsTo<User, $this> */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'creator_id');
    }

    /** @return BelongsTo<User, $this> */
    public function assignee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assignee_id');
    }

    /**
     * Rà soát D4: người đặt người phụ trách gần nhất (dòng "assigned" ở Inbox).
     *
     * @return BelongsTo<User, $this>
     */
    public function assignedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_by');
    }

    /** @return HasMany<Comment, $this> */
    public function comments(): HasMany
    {
        return $this->hasMany(Comment::class);
    }

    /** @return HasMany<TimeBlock, $this> */
    public function timeBlocks(): HasMany
    {
        return $this->hasMany(TimeBlock::class);
    }

    /** @return HasMany<TimeEntry, $this> */
    public function timeEntries(): HasMany
    {
        return $this->hasMany(TimeEntry::class);
    }

    /** BR07.01: việc có Actual time với $user khi dự án bật Time tracking, hoặc $user bật Time tracking của My tasks và phụ trách việc (như Asana). */
    public function tracksTimeFor(User $user): bool
    {
        return (bool) $this->project?->time_tracking || ($user->time_tracking && (int) $this->assignee_id === $user->id);
    }

    /**
     * Collaborator (BR02.04, như Asana), chỉ việc dự án.
     *
     * @return BelongsToMany<User, $this>
     */
    public function collaborators(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'task_collaborators');
    }

    /**
     * Các việc phải xong trước việc này (BR02.11).
     *
     * @return BelongsToMany<Task, $this>
     */
    public function blockedBy(): BelongsToMany
    {
        return $this->belongsToMany(Task::class, 'task_dependencies', 'task_id', 'blocked_by_id');
    }

    /**
     * Các việc đang chờ việc này.
     *
     * @return BelongsToMany<Task, $this>
     */
    public function blocking(): BelongsToMany
    {
        return $this->belongsToMany(Task::class, 'task_dependencies', 'blocked_by_id', 'task_id');
    }

    /** @return MorphMany<Attachment, $this> */
    public function attachments(): MorphMany
    {
        return $this->morphMany(Attachment::class, 'attachable');
    }

    /** @return HasOne<CalendarEvent, $this> */
    public function calendarEvent(): HasOne
    {
        return $this->hasOne(CalendarEvent::class);
    }

    /**
     * Email đã tạo việc này (UC09.08): Inbox hiện người gửi.
     *
     * @return HasOne<InboundEmail, $this>
     */
    public function inboundEmail(): HasOne
    {
        return $this->hasOne(InboundEmail::class);
    }
}
