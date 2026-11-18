<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use App\Services\AuditService;
use App\Support\Html;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['project_id', 'parent_id', 'creator_id', 'assignee_id', 'assigned_by', 'assigned_at', 'title', 'description', 'status', 'start_date', 'start_time', 'due_at', 'repeat', 'estimate_minutes', 'planned_on', 'is_milestone', 'position', 'my_position', 'source', 'source_ref', 'field_values', 'completed_at'])]
class Task extends Model
{
    use Auditable, SoftDeletes {
        Auditable::auditSnapshot as baseAuditSnapshot;
    }

    // BR02: mục Inbox (việc cá nhân chưa phân loại), Pending (việc dự án chờ Accept, BR03; rà soát D2), To do, Done
    const INBOX = 'inbox';
    const PENDING = 'pending';
    const TODO = 'todo';
    const DONE = 'done';

    protected array $audit = [
        'events' => ['created', 'updated', 'deleted'],
        // planned_on không ghi (như dời khối giờ, BR39)
        'fields' => ['title', 'description', 'status', 'start_date', 'start_time', 'due_at', 'repeat', 'estimate_minutes', 'assignee_id', 'project_id', 'is_milestone', 'field_values'],
        'cascade' => ['subtasks', 'comments', 'attachments'],
    ];

    /** BR10: ảnh chụp lúc tạo, xóa việc dự án bỏ field cá nhân (chỉ chủ thấy), như dòng sửa ở AuditService::diff. */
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
        // BR41: khôi phục về section cũ, section không còn thì về section đầu
        static::restoring(function (Task $task) {
            $values = $task->field_values ?? [];
            $sections = Field::whereIn('id', array_keys($values))->where('system_key', Field::SECTION)->get();
            foreach ($sections as $section) {
                if (! in_array($values[$section->id], array_column($section->options, 'id'))) {
                    $values[$section->id] = $section->options[0]['id'];
                }
            }
            $task->field_values = $values ?: null;

            // BR13: người phụ trách đã rời dự án trong lúc việc nằm trong Trash thì về chưa giao
            // (dự án có thể còn trong Trash: khôi phục dự án thì các việc được khôi phục trước)
            if ($task->project_id && $task->assignee_id
                && ! Project::withTrashed()->find($task->project_id)->roleOf($task->assignee)) {
                $task->assignee_id = null;
                $task->planned_on = null; // kế hoạch ngày, ước lượng là của người phụ trách cũ
                $task->estimate_minutes = null;
                $task->status === self::PENDING && $task->status = self::TODO; // không còn ai để Accept
            }
        });

        // Rà soát D4: người giao, lúc giao là người làm lần đổi người phụ trách gần nhất (như audit_logs.user_id trước đây)
        static::saving(function (Task $task) {
            if ($task->isDirty('assignee_id')) {
                $task->assigned_by = $task->assignee_id ? app(AuditService::class)->actorId() : null;
                $task->assigned_at = $task->assignee_id ? now() : null;
            }
        });
    }

    /** Inbox của một người (FR08): mục Inbox và việc Pending mà người đó phụ trách (từ .ics, email, được giao; kể cả việc con, Đợt 5). */
    public function scopeInboxOf($query, User $user)
    {
        return $query->where('assignee_id', $user->id)->whereIn('status', [self::INBOX, self::PENDING])
            // Mục từ lịch có nguồn đã xóa thì không hiện (dữ liệu mồ côi, mục 19); sự kiện đã trôi khỏi khoảng đồng bộ thì vẫn hiện
            ->whereDoesntHave('calendarEvent.source', fn ($s) => $s->onlyTrashed());
    }

    /** Cuối danh sách: position của dự án hoặc my_position của người phụ trách (BR22). */
    public static function nextPosition(string $column, int $id, string $order): int
    {
        return (int) self::where($column, $id)->max($order) + 1;
    }

    /** Vào section đầu và cuối thứ tự My tasks của người phụ trách (BR09, BR22); chưa lưu. */
    public function putInMyTasks(User $owner): void
    {
        $section = Field::sectionOf($owner);
        $values = $this->field_values ?? [];
        $values[$section->id] ??= $section->options[0]['id'];
        $this->field_values = $values;
        $this->my_position ??= self::nextPosition('assignee_id', $owner->id, 'my_position');
    }

    /** BR03: việc dự án được giao, chờ người nhận Accept/Decline. */
    public function isPending(): bool
    {
        return $this->status === self::PENDING;
    }

    /** Việc cá nhân chỉ người phụ trách thấy. */
    public function auditOwnerId(): ?int
    {
        return $this->assignee_id ?? $this->creator_id;
    }

    public function auditContainer(): ?Model
    {
        if ($this->parent_id) {
            return Task::withTrashed()->find($this->parent_id);
        }

        // Mục Inbox từ lịch nằm trong nguồn: nguồn trong Trash thì khôi phục nguồn trước (BR41)
        return $this->status === self::INBOX && $this->source === 'ics'
            ? $this->calendarEvent?->source()->withTrashed()->first() : null;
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

    public function project()
    {
        return $this->belongsTo(Project::class);
    }

    public function parent()
    {
        return $this->belongsTo(Task::class, 'parent_id');
    }

    public function subtasks()
    {
        return $this->hasMany(Task::class, 'parent_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'creator_id');
    }

    public function assignee()
    {
        return $this->belongsTo(User::class, 'assignee_id');
    }

    /** Rà soát D4: người đặt người phụ trách gần nhất (BR03: "Assigned by" của việc Pending). */
    public function assignedBy()
    {
        return $this->belongsTo(User::class, 'assigned_by');
    }

    public function comments()
    {
        return $this->hasMany(Comment::class);
    }

    public function timeBlocks()
    {
        return $this->hasMany(TimeBlock::class);
    }

    /** Các việc phải xong trước việc này (BR08). */
    public function blockedBy()
    {
        return $this->belongsToMany(Task::class, 'task_dependencies', 'task_id', 'blocked_by_id');
    }

    /** Các việc đang chờ việc này. */
    public function blocking()
    {
        return $this->belongsToMany(Task::class, 'task_dependencies', 'blocked_by_id', 'task_id');
    }

    public function attachments()
    {
        return $this->morphMany(Attachment::class, 'attachable');
    }

    public function calendarEvent()
    {
        return $this->hasOne(CalendarEvent::class);
    }

    /** Email đã tạo việc này (UC31): Inbox hiện người gửi. */
    public function inboundEmail()
    {
        return $this->hasOne(InboundEmail::class);
    }
}
