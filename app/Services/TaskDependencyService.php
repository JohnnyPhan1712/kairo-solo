<?php

namespace App\Services;

use App\Mail\UnblockedMail;
use App\Models\InboxNotification;
use App\Models\Task;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;

/**
 * Phụ thuộc giữa việc (UC02.06, BR02.11): thêm, gỡ liên kết và báo việc chờ đã mở (Đợt 16). Tách từ TaskService (rà soát H2);
 * dời ngày theo phụ thuộc vẫn ở TaskService::update vì đi cùng lần sửa.
 */
class TaskDependencyService
{
    public function __construct(private AuditService $audit) {}

    public function add(Task $task, Task $blocker): void
    {
        $problem = match (true) {
            ! $task->project_id || $task->project_id !== $blocker->project_id => 'Only tasks in the same project can depend on each other.',
            $task->id === $blocker->id => 'A task cannot wait for itself.',
            DB::table('task_dependencies')->where(fn ($q) => $q->where(['task_id' => $task->id, 'blocked_by_id' => $blocker->id])
                ->orWhere(fn ($q) => $q->where(['task_id' => $blocker->id, 'blocked_by_id' => $task->id])))->exists() => 'These tasks are already linked.',
            $this->waitsFor($blocker->id, $task->id) => 'This would create a loop of tasks waiting for each other.',
            default => null,
        };
        if ($problem) {
            throw ValidationException::withMessages(['blocked_by_id' => $problem]);
        }
        $task->blockedBy()->attach($blocker->id);
        $this->audit->record($task, 'dependency_added', null, ['blocked_by_id' => $blocker->id]);
        $sync = app(SyncService::class);
        $sync->touchTask($task);
        $sync->touchTask($blocker);
    }

    public function remove(Task $task, Task $blocker): void
    {
        if ($task->blockedBy()->detach($blocker->id)) {
            $this->audit->record($task, 'dependency_removed', ['blocked_by_id' => $blocker->id]);
            $sync = app(SyncService::class);
            $sync->touchTask($task);
            $sync->touchTask($blocker);
        }
    }

    /** $from có (trực tiếp hoặc gián tiếp) chờ $target không (BR02.11). */
    private function waitsFor(int $from, int $target): bool
    {
        $seen = [];
        for ($frontier = [$from]; $frontier;) {
            $next = DB::table('task_dependencies')->whereIn('task_id', $frontier)->pluck('blocked_by_id')->all();
            if (in_array($target, $next)) {
                return true;
            }
            $seen = array_merge($seen, $frontier);
            $frontier = array_diff(array_unique($next), $seen);
        }

        return false;
    }

    /**
     * Đợt 16: việc chờ $task (chưa xong) mà mọi việc nó chờ đã xong thì email người phụ trách, trừ khi chính họ vừa làm xong
     * hoặc đã tắt (Settings → Notifications). Rà soát P4: vào hàng đợi, gửi sau khi transaction commit.
     */
    public function notifyUnblocked(Task $task, User $user): void
    {
        $free = $task->blocking()->where('status', Task::TODO)->whereNotNull('assignee_id')->with('assignee', 'project:id,name')->get()
            ->filter(fn ($w) => $w->assignee_id !== $user->id && ! $w->blockedBy()->where('status', '!=', Task::DONE)->exists());
        // 2026-11-19: dòng trong Inbox luôn có; email theo công tắc, Pause, Do not disturb
        // batch_id: Undo lần hoàn thành xóa dòng này (Q4)
        $free->each(fn ($w) => InboxNotification::send($w->assignee_id, 'unblocked', $w, $user->id, ['done' => $task->title, 'batch_id' => $this->audit->batchId()]));
        $ready = $free->filter(fn ($w) => $w->assignee->notify_unblocked && ! $w->assignee->is_locked && ! $w->assignee->notificationsPaused()
            // shortcut: lúc Do not disturb thì bỏ (không giữ lại gửi sau); cần thì gom vào email gom như việc được giao
            && app(ReminderService::class)->allowedAt($w->assignee, now()));
        foreach ($ready as $w) {
            try {
                // Q4: hoãn bằng thời hạn Undo; lúc gửi UnblockedMail kiểm lại còn đúng không
                Mail::to($w->assignee)->later(AuditService::UNDO_SECONDS, new UnblockedMail($task->id, $w->id, "You can start “{$w->title}”", [
                    'name' => $w->assignee->name, 'done' => $task->title, 'by' => $user->name, 'task' => $w->title,
                    'project' => $w->project?->name, 'url' => url('/projects/'.$w->project_id.'?task='.$w->id),
                ]));
            } catch (\Throwable $e) {
                report($e);
            }
        }
    }
}
