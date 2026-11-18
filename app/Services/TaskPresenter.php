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
        return ['project:id,name', 'assignee:id,name', 'creator:id,name', 'calendarEvent.source:id,name', 'parent:id,title',
            'subtasks' => fn ($q) => $q->withCount('comments'), 'subtasks.assignee:id,name', 'blockedBy:id,title,status,due_at', 'blocking:id,title,status', 'attachments.creator:id,name'];
    }

    /** Rà soát P1: present() cho cả danh sách với số truy vấn không đổi theo số việc; kết quả giống gọi present() từng việc. */
    public function presentMany(EloquentCollection $tasks, User $viewer): Collection
    {
        $tasks->loadMissing(self::relations())->loadCount('comments');
        EloquentCollection::make($tasks->filter->isPending()->all())->loadMissing('assignedBy:id,name'); // "Assigned by" chỉ việc Pending cần
        $visible = $this->visibleFields($tasks->flatMap(fn ($t) => array_keys($t->field_values ?? []))->unique()->all(), $viewer);

        return $tasks->toBase()->map(fn ($t) => $this->present($t, $viewer, $visible));
    }

    /** BR10: field cá nhân của người khác không gửi xuống. */
    private function visibleFields(array $ids, User $viewer): array
    {
        return $ids ? Field::whereIn('id', $ids)->where(fn ($q) => $q->whereNotNull('project_id')->orWhere('user_id', $viewer->id))->pluck('id')->all() : [];
    }

    /** $visible: field presentMany() đã lọc sẵn cho cả lô; gọi lẻ thì tự truy vấn. */
    public function present(Task $task, User $viewer, ?array $visible = null): array
    {
        $task->loadMissing(self::relations());
        $task->isPending() && $task->loadMissing('assignedBy:id,name');
        $tz = $viewer->timezone;
        $mine = (int) $task->assignee_id === $viewer->id;
        $visible ??= $this->visibleFields(array_keys($task->field_values ?? []), $viewer);

        return [
            'id' => $task->id,
            'title' => $task->title,
            'description' => $task->description,
            'status' => $task->status,
            'pending' => $task->isPending(),
            'is_milestone' => $task->is_milestone,
            'start' => TaskDates::formatStart($task) ?? '',
            'repeat' => $task->repeat ?? '',
            'due' => TaskDates::formatDue($task->due_at, $tz),
            // Đợt 17: Planned, Estimate là của người phụ trách, người khác không nhận
            'estimate' => $mine ? $task->estimate_minutes : null,
            'planned' => $mine ? ($task->planned_on?->toDateString() ?? '') : '',
            'project' => $task->project?->only('id', 'name'),
            'parent_id' => $task->parent_id,
            'parent' => $task->parent?->only('id', 'title'), // nhãn và breadcrumb ‹ việc cha (Đợt 5)
            'assignee' => $task->assignee?->only('id', 'name'),
            'creator' => $task->creator?->only('id', 'name'),
            'source' => $task->source,
            'calendar_source_id' => $task->calendarEvent?->source_id,
            'from' => $task->isPending() ? $task->assignedBy?->name : $task->calendarEvent?->source?->name,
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
            'assigned_at' => $task->isPending() ? $task->assigned_at?->toIso8601String() : null, // rà soát D4: cột, không đọc audit_logs
            'can' => [
                'update' => $viewer->can('update', $task),
                'delete' => $viewer->can('delete', $task),
                'respond' => $viewer->can('respond', $task),
            ],
        ];
    }
}
