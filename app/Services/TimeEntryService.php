<?php

namespace App\Services;

use App\Models\Task;
use App\Models\TimeEntry;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Luật ghi giờ (BR105); quyền ở TimeEntryPolicy. */
class TimeEntryService
{
    const DAY_MINUTES = 1440;

    public function __construct(private AuditService $audit) {}

    /** Giờ đã ghi cho dự án hiện tại của việc (D3), mới nhất trước, kèm tổng. */
    public function of(?Task $task, User $viewer): array
    {
        $entries = $task ? TimeEntry::where('task_id', $task->id)->where('project_id', $task->project_id)
            ->with(['user:id,name', 'project', 'task'])->orderByDesc('spent_on')->orderByDesc('id')->get() : collect();

        return [
            'actual' => $entries->sum('minutes'),
            'entries' => $entries->map(fn (TimeEntry $e) => [
                'id' => $e->id,
                'user' => $e->user->only('id', 'name'),
                'minutes' => $e->minutes,
                'date' => $e->spent_on->toDateString(),
                'can_update' => $viewer->can('update', $e),
            ])->all(),
        ];
    }

    public function log(Task $task, User $user, int $minutes, ?string $date = null): TimeEntry
    {
        if ($task->is_milestone) {
            throw ValidationException::withMessages(['minutes' => 'Milestones have no time entries.']);
        }

        return DB::transaction(fn () => TimeEntry::create(['task_id' => $task->id, 'project_id' => $task->project_id, 'user_id' => $user->id,
            'minutes' => $minutes, 'spent_on' => $date ?? now($user->timezone)->toDateString()]));
    }

    /** @param array{minutes?: int, date?: string} $data */
    public function edit(TimeEntry $entry, array $data): void
    {
        $entry->fill(['minutes' => $data['minutes'] ?? $entry->minutes, 'spent_on' => $data['date'] ?? $entry->spent_on]);
        DB::transaction(fn () => $entry->save());
    }

    /** Trả batch_id cho Undo. */
    public function delete(TimeEntry $entry): string
    {
        return $this->audit->batch(fn () => $entry->delete());
    }

    /**
     * D4, mọi lần lưu (ghi, sửa, Undo xóa) trong giao dịch của nơi gọi: không ngày tương lai theo múi giờ người ghi; một người một
     * ngày tối đa 24 giờ ở mọi dự án, khóa dòng người ghi để hai lần ghi cùng lúc không vượt.
     */
    public function check(TimeEntry $entry): void
    {
        $user = User::whereKey($entry->user_id)->lockForUpdate()->firstOrFail();
        $day = $entry->spent_on->toDateString();
        if ($entry->isDirty('spent_on') && $day > now($user->timezone)->toDateString()) {
            throw ValidationException::withMessages(['date' => 'Time cannot be logged on a future date.']);
        }
        $rest = (int) TimeEntry::where('user_id', $user->id)->where('spent_on', $day)->whereKeyNot($entry->id)->lockForUpdate()->sum('minutes'); // đọc bản mới nhất, không theo snapshot của giao dịch
        if ($entry->minutes + $rest > self::DAY_MINUTES) {
            // không nói đã ghi bao nhiêu: Chủ dự án sửa hộ không được biết giờ ở dự án khác
            throw ValidationException::withMessages(['minutes' => 'One person can log up to 24 hours a day, across all projects.']);
        }
    }
}
