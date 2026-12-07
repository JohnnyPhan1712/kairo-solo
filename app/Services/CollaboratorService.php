<?php

namespace App\Services;

use App\Models\InboxNotification;
use App\Models\Task;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Collaborator của việc dự án (2026-12-01, như Asana; BR02.05, `02-viec.md`): thành viên dự án theo dõi việc, nhận Inbox, email gom
 * (bình luận, tệp, hoàn thành, được thêm). Việc "Only me" không có. Thêm, bỏ bằng tay ghi nhật ký (Undo được); tự thêm thì không.
 */
class CollaboratorService
{
    public function __construct(private AuditService $audit) {}

    /** Thêm bằng tay (hộp Members, Join task, MCP): ghi nhật ký, báo người được thêm. */
    public function add(Task $task, User $person): void
    {
        if (! $task->project_id || ! $task->project?->roleOf($person)) {
            throw ValidationException::withMessages(['user_id' => 'Only members of this project can be collaborators.']);
        }
        if ($this->insert($task, [$person->id])) {
            $this->audit->record($task, 'collaborator_added', null, ['user_id' => $person->id]);
            InboxNotification::send($person->id, 'collaborator', $task, $this->audit->actorId(), ['batch_id' => $this->audit->batchId()]);
            app(SyncService::class)->touchTask($task);
        }
    }

    /** Bỏ bằng tay (✕ ở hộp Members, Leave task, MCP). */
    public function remove(Task $task, int $userId): void
    {
        if (DB::table('task_collaborators')->where(['task_id' => $task->id, 'user_id' => $userId])->delete()) {
            $this->audit->record($task, 'collaborator_removed', ['user_id' => $userId]);
            app(SyncService::class)->touchTask($task);
        }
    }

    /**
     * Tự thêm như Asana (người tạo, người phụ trách, người bình luận, người được @, người được CC): chỉ thành viên, không
     * nhật ký, không báo (các đường đó đã có dòng Inbox của chúng).
     *
     * @param  iterable<int|null>  $ids
     */
    public function follow(Task $task, iterable $ids): void
    {
        $ids = collect($ids)->filter()->unique();
        if (! $task->project_id || $ids->isEmpty()) {
            return;
        }
        // theo project_id (không qua quan hệ đã nạp): việc vừa đổi dự án vẫn lấy đúng dự án mới
        if ($this->insert($task, DB::table('project_members')->where('project_id', $task->project_id)->whereIn('user_id', $ids)->pluck('user_id')->all())) {
            app(SyncService::class)->touchTask($task);
        }
    }

    /** Rời dự án: bỏ khỏi mọi việc của dự án đó. */
    public function leaveProject(int $projectId, int $userId): void
    {
        DB::table('task_collaborators')->where('user_id', $userId)
            ->whereIn('task_id', Task::withTrashed()->where('project_id', $projectId)->select('id'))->delete();
    }

    /** Việc (và việc con) chuyển dự án: bỏ người không thuộc dự án mới; về Only me ($projectId rỗng) thì bỏ hết. */
    public function moved(array $taskIds, ?int $projectId): void
    {
        DB::table('task_collaborators')->whereIn('task_id', $taskIds)
            ->when($projectId, fn ($q) => $q->whereNotIn('user_id', DB::table('project_members')->where('project_id', $projectId)->select('user_id')))
            ->delete();
    }

    /** Người nhận thông báo của việc: collaborator còn là thành viên dự án hiện tại của việc (đường nào đổi dự án cũng không lộ), trừ người thao tác. */
    public static function recipients(Task $task, ?int $except): array
    {
        return DB::table('task_collaborators as tc')->join('project_members as m', 'm.user_id', '=', 'tc.user_id')
            ->where('tc.task_id', $task->id)->where('m.project_id', $task->project_id)
            ->when($except, fn ($q) => $q->where('tc.user_id', '!=', $except))->pluck('tc.user_id')->all();
    }

    private function insert(Task $task, array $ids): int
    {
        $now = now();

        return DB::table('task_collaborators')->insertOrIgnore(array_map(fn ($id) => ['task_id' => $task->id, 'user_id' => $id, 'created_at' => $now], $ids));
    }
}
