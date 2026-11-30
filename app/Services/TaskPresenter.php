<?php

namespace App\Services;

use App\Models\Field;
use App\Models\Task;
use App\Models\User;
use App\Support\TaskDates;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;

/** Việc ở dạng JSON cho giao diện (panel việc, dòng List, Inbox, store tasks); tách từ TaskService (rà soát H2). */
class TaskPresenter
{
    public function __construct(private DocumentService $docs) {}

    /** Quan hệ present() cần; nạp theo lô ở presentMany(), nạp lẻ (loadMissing) khi gọi một việc. */
    private static function relations(): array
    {
        return ['project:id,name,time_tracking', 'assignee:id,name', 'creator:id,name', 'calendarEvent.source:id,name', 'parent:id,title',
            'subtasks' => fn ($q) => $q->withCount('comments'), 'subtasks.assignee:id,name', 'blockedBy:id,title,status,due_at', 'blocking:id,title,status', 'attachments.creator:id,name', 'collaborators:id,name'];
    }

    /** Rà soát P1: present() cho cả danh sách với số truy vấn không đổi theo số việc; kết quả giống gọi present() từng việc. */
    public function presentMany(EloquentCollection $tasks, User $viewer): Collection
    {
        $tasks->loadMissing(self::relations())->loadCount('comments');
        self::loadActual($tasks, $viewer);
        $visible = $this->visibleFields($tasks->flatMap(fn ($t) => array_keys($t->field_values ?? []))->unique()->all(), $viewer);

        return $tasks->toBase()->map(fn ($t) => $this->present($t, $viewer, $visible));
    }

    /**
     * D3: giờ ghi cho dự án hiện tại của việc (việc riêng: giờ ghi khi chưa thuộc dự án nào). Dự án tắt Time tracking hoặc việc
     * riêng (Time tracking của My tasks): chỉ giờ của $viewer, như TimeEntryService::of.
     */
    public static function loadActual(Task|EloquentCollection $tasks, User $viewer): void
    {
        $tasks->loadSum(['timeEntries as actual_minutes' => fn ($q) => $q
            ->where(fn ($w) => $w->whereColumn('time_entries.project_id', 'tasks.project_id')->orWhere(fn ($n) => $n->whereNull('time_entries.project_id')->whereNull('tasks.project_id')))
            ->where(fn ($w) => $w->where('time_entries.user_id', $viewer->id)->orWhereHas('project', fn ($p) => $p->where('time_tracking', true)))], 'minutes');
    }

    /** BR03.04: field cá nhân của người khác không gửi xuống. */
    private function visibleFields(array $ids, User $viewer): array
    {
        return $ids ? Field::whereIn('id', $ids)->where(fn ($q) => $q->whereNotNull('project_id')->orWhere('user_id', $viewer->id))->pluck('id')->all() : [];
    }

    /** Dạng gọn cho danh sách của MCP; cần nạp sẵn BRIEF_WITH. */
    public const BRIEF_WITH = ['project:id,name', 'assignee:id,name'];

    public static function brief(Task $task, User $viewer): array
    {
        return [
            'id' => $task->id,
            'title' => $task->title,
            'status' => $task->status,
            'due' => TaskDates::formatDue($task->due_at, $viewer->timezone),
            'is_milestone' => (bool) $task->is_milestone,
            'parent_id' => $task->parent_id,
            'project' => $task->project?->only('id', 'name'),
            'assignee' => $task->assignee?->only('id', 'name'),
        ];
    }

    /** $visible: field presentMany() đã lọc sẵn cho cả lô; gọi lẻ thì tự truy vấn. */
    public function present(Task $task, User $viewer, ?array $visible = null): array
    {
        $task->loadMissing(self::relations());
        $timed = $task->tracksTimeFor($viewer);
        $timed && ! array_key_exists('actual_minutes', $task->getAttributes()) && self::loadActual($task, $viewer);
        $tz = $viewer->timezone;
        $mine = (int) $task->assignee_id === $viewer->id;
        $visible ??= $this->visibleFields(array_keys($task->field_values ?? []), $viewer);

        return [
            'id' => $task->id,
            'title' => $task->title,
            'description' => $task->description,
            'status' => $task->status,
            'is_milestone' => $task->is_milestone,
            'start' => TaskDates::formatStart($task) ?? '',
            'repeat' => $task->repeat ?? '',
            'due' => TaskDates::formatDue($task->due_at, $tz),
            'estimate' => $task->estimate_minutes, // G4: của việc, mọi người xem được việc đều thấy
            'actual' => $timed ? (int) $task->getAttribute('actual_minutes') : null, // BR07.01: không có khi việc không ghi giờ với người xem
            // Đợt 17: Planned là của người phụ trách, người khác không nhận
            'planned' => $mine ? ($task->planned_on?->toDateString() ?? '') : '',
            'project' => $task->project?->only('id', 'name'),
            'parent_id' => $task->parent_id,
            'parent' => $task->parent?->only('id', 'title'), // nhãn và breadcrumb ‹ việc cha (Đợt 5)
            'assignee' => $task->assignee?->only('id', 'name'),
            'creator' => $task->creator?->only('id', 'name'),
            'collaborators' => $task->collaborators->map(fn ($u) => $u->only('id', 'name'))->values()->all(), // 2026-12-01, như Asana
            'source' => $task->source,
            'calendar_source_id' => $task->calendarEvent?->source_id,
            'from' => $task->calendarEvent?->source?->name,
            'field_values' => (object) array_intersect_key($task->field_values ?? [], array_flip($visible)),
            'blocked' => $task->blockedBy->contains(fn ($b) => $b->status !== Task::DONE),
            'blocked_by' => $task->blockedBy->map(fn ($b) => $b->only('id', 'title', 'status'))->all(),
            'blocking' => $task->blocking->map(fn ($b) => $b->only('id', 'title', 'status'))->all(),
            'subtasks' => $task->subtasks->map(fn ($s) => [
                'id' => $s->id, 'title' => $s->title, 'status' => $s->status,
                'due' => TaskDates::formatDue($s->due_at, $tz), 'assignee' => $s->assignee?->only('id', 'name'),
                'comments' => $s->comments_count ?? $s->comments()->count(),
            ])->all(),
            'files' => $task->attachments->reject->inline->map(fn ($a) => $this->docs->presentAttachment($a, $viewer))->values()->all(), // ảnh trong mô tả không là tệp đính kèm (Đợt 23)
            'comments_count' => $task->comments_count ?? $task->comments()->count(), // thẻ Board (Đợt 13)
            'completed_at' => $task->completed_at?->toIso8601String(),
            'created_at' => $task->created_at?->toIso8601String(),
            'updated_at' => $task->updated_at?->toIso8601String(),
            'position' => $task->position,
            'my_position' => $task->assignee_id === $viewer->id ? $task->my_position : null,
            'can' => [
                'update' => $viewer->can('update', $task),
                'delete' => $viewer->can('delete', $task),
                'collaborate' => $viewer->can('collaborate', $task),
            ],
        ];
    }
}
