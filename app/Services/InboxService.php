<?php

namespace App\Services;

use App\Models\Task;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

/** Inbox (UC10): danh sách và thao tác nhiều mục. Tách từ TaskService (rà soát H2); luật của từng mục vẫn ở TaskService. */
class InboxService
{
    public function __construct(private TaskService $tasks, private AuditService $audit) {}

    /** source: assigned | email | <id nguồn lịch>; sort: newest | oldest | due. */
    public function list(User $user, ?string $source = null, string $sort = 'newest'): Collection
    {
        return Task::with(['project:id,name', 'calendarEvent.source:id,name', 'inboundEmail:id,task_id,sender'])->inboxOf($user)
            ->when($source === 'assigned', fn ($q) => $q->whereNotNull('project_id'))
            ->when($source === 'email', fn ($q) => $q->whereNull('project_id')->where('source', 'email'))
            ->when(is_numeric($source), fn ($q) => $q->whereHas('calendarEvent', fn ($e) => $e->where('source_id', $source)))
            ->when($sort === 'due', fn ($q) => $q->orderByRaw('due_at IS NULL')->orderBy('due_at'))
            ->orderBy('created_at', $sort === 'oldest' ? 'asc' : 'desc')->orderBy('id', $sort === 'oldest' ? 'asc' : 'desc')
            ->get();
    }

    /**
     * Mục 21.5: một giao dịch, một lô nhật ký (một Undo). Quyền xét từng mục như thao tác lẻ; Pending chỉ Accept,
     * Decline (BR03). Dự án đích không cho thì cả lô bị từ chối (move báo lỗi).
     */
    public function bulk(User $user, array $ids, string $action, ?int $projectId): array
    {
        $tasks = Task::inboxOf($user)->whereIn('id', $ids)->get()->keyBy('id');
        $skipped = [];
        foreach ($ids as $id) {
            $task = $tasks->get($id);
            $reason = match (true) {
                ! $task => 'It is no longer in your Inbox.',
                $task->isPending() => 'Accept or decline tasks someone gave you.',
                ! $user->can($action === 'delete' ? 'delete' : 'update', $task) => 'You cannot change this item.',
                default => null,
            };
            if ($reason) {
                $skipped[] = ['id' => $id, 'reason' => $reason];
                $tasks->forget($id);
            }
        }
        $batch = $this->audit->batch(fn () => $tasks->each(fn (Task $t) => match (true) {
            $action === 'delete' => $t->delete(),
            (bool) $projectId => $this->tasks->update($t, $user, ['project_id' => $projectId]),
            default => $this->tasks->setStatus($t, $user, 'convert'),
        }));

        return ['done' => $tasks->keys()->all(), 'skipped' => $skipped, 'batch_id' => $batch];
    }
}
