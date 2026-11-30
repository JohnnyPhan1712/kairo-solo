<?php

namespace App\Services;

use App\Models\InboxNotification;
use App\Models\Task;
use App\Models\TimeEntry;
use App\Models\Timer;
use App\Models\TimesheetSubmission;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Đồng hồ ghi giờ như Asana (UC07.02, BR07.02): mỗi người một cái, chạy cả khi đóng trình duyệt; dừng thì thành lần ghi giờ. */
class TimerService
{
    const MAX_HOURS = 12;

    public function __construct(private TimeEntryService $time) {}

    /** @return array{task: int, title: string, url: ?string, started_at: string}|null */
    public function running(User $user): ?array
    {
        $timer = Timer::with('task.project')->find($user->id);
        if (! $timer) {
            return null;
        }
        $task = $this->visible($timer, $user);

        return [
            'task' => $timer->task_id,
            'title' => $task->title ?? 'Timer', // việc đã xóa, đã rời dự án: không lộ tên
            'url' => $task ? ($task->project_id ? "/projects/{$task->project_id}" : '/my-tasks').'?task='.($task->parent_id ?? $task->id) : null,
            'started_at' => $timer->started_at->toIso8601String(),
        ];
    }

    /**
     * Bấm việc khác thì cái cũ dừng và lưu; bấm lại đúng việc đang chạy thì giữ nguyên.
     *
     * @return array{task: int, minutes: int, actual: int, note: ?string}|null cái vừa dừng
     */
    public function start(User $user, Task $task): ?array
    {
        return DB::transaction(function () use ($user, $task) {
            $this->lock($user);
            if (TimesheetSubmission::covers($user->id, now($user->timezone)->toDateString())) {
                throw ValidationException::withMessages(['date' => 'This timesheet is submitted. Recall it on the Timesheets page to start a timer.']);
            }
            $old = Timer::find($user->id);
            if ($old?->task_id === $task->id) {
                return null;
            }
            $stopped = $old ? $this->save($old, $user) : null;
            Timer::create(['user_id' => $user->id, 'task_id' => $task->id, 'started_at' => now()]);

            return $stopped;
        }, TimeEntryService::ATTEMPTS);
    }

    /**
     * Dừng và lưu; $task: chỉ dừng khi đồng hồ còn ở việc đó (tab cũ không dừng nhầm cái mới).
     *
     * @return array{task: int, minutes: int, actual: int, note: ?string}|null
     */
    public function stop(User $user, ?int $task = null): ?array
    {
        return DB::transaction(function () use ($user, $task) {
            $this->lock($user);
            $timer = Timer::find($user->id);

            return $timer && (! $task || $timer->task_id === $task) ? $this->save($timer, $user) : null;
        }, TimeEntryService::ATTEMPTS);
    }

    /** Trước khi nộp tuần $week: đồng hồ chạm tuần đó thì dừng và lưu. Gọi trong giao dịch đã khóa người. */
    public function stopFor(User $user, string $week): void
    {
        $timer = Timer::find($user->id);
        if ($timer && in_array($week, array_map(fn ($at) => TimesheetSubmission::monday($at->tz($user->timezone)->toDateString()), [$timer->started_at->copy(), now()]), true)) {
            $this->save($timer, $user);
        }
    }

    /** Quá 12 giờ thì tự dừng, lưu đúng 12 giờ và báo Inbox (bộ lập lịch, mỗi phút). */
    public function stopForgotten(): void
    {
        foreach (Timer::where('started_at', '<=', now()->subHours(self::MAX_HOURS))->with('user')->get() as $timer) {
            try {
                DB::transaction(function () use ($timer) {
                    $this->lock($timer->user);
                    $fresh = Timer::find($timer->user_id);
                    if ($fresh?->started_at->equalTo($timer->started_at)) {
                        $stopped = $this->save($fresh, $timer->user);
                        InboxNotification::send($timer->user_id, 'timer', $this->visible($fresh, $timer->user), data: ['title' => 'Timer', 'minutes' => $stopped['minutes'], 'note' => $stopped['note']]);
                    }
                }, TimeEntryService::ATTEMPTS);
            } catch (\Throwable $e) {
                report($e);
                Timer::whereKey($timer->user_id)->where('started_at', $timer->started_at)->delete(); // không lưu được thì bỏ, khỏi kẹt start/stop và báo lại mỗi phút
            }
        }
    }

    /**
     * Xóa đồng hồ, ghi giờ theo từng ngày địa phương (bỏ phần dưới 1 phút); mỗi ngày không vượt 24 giờ cùng các lần ghi khác.
     *
     * @return array{task: int, minutes: int, actual: int, note: ?string}
     */
    private function save(Timer $timer, User $user): array
    {
        $timer->delete();
        $task = $timer->task;
        $end = CarbonImmutable::now()->min(CarbonImmutable::instance($timer->started_at)->addHours(self::MAX_HOURS));
        $minutes = 0;
        $note = null;
        $days = self::split(CarbonImmutable::instance($timer->started_at)->tz($user->timezone), $end);
        if (! $task || ! $user->can('create', [TimeEntry::class, $task])) {
            $note = $days ? 'You can no longer log time on this task, so this time was not saved.' : null;
            $days = [];
        }
        foreach ($days as $day => $m) {
            $free = TimeEntryService::DAY_MINUTES - (int) TimeEntry::where('user_id', $user->id)->where('spent_on', $day)->lockForUpdate()->sum('minutes');
            if ($m > $free) {
                $note = 'One person can log up to 24 hours a day, so part of this time was not saved.';
            }
            if (($m = min($m, $free)) > 0) {
                $this->time->log($task, $user, ['minutes' => $m, 'date' => $day]);
                $minutes += $m;
            }
        }

        return ['task' => $timer->task_id, 'minutes' => $minutes, 'note' => $note,
            'actual' => $task && $user->can('view', $task) ? (int) TimeEntry::where('task_id', $task->id)->where('project_id', $task->project_id)->when(! $task->project?->time_tracking, fn ($q) => $q->where('user_id', $user->id))->sum('minutes') : 0];
    }

    /**
     * Phút theo ngày địa phương từ $from tới $to; tổng là số phút tròn đã chạy.
     *
     * @return array<string, int>
     */
    public static function split(CarbonImmutable $from, CarbonImmutable $to): array
    {
        $out = [];
        $done = 0;
        $total = intdiv(max(0, $to->getTimestamp() - $from->getTimestamp()), 60);
        for ($day = $from; $done < $total; $day = $next) {
            $next = $day->startOfDay()->addDay();
            $upTo = min($total, intdiv($next->getTimestamp() - $from->getTimestamp(), 60));
            if ($upTo > $done) {
                $out[$day->toDateString()] = $upTo - $done;
            }
            $done = $upTo;
        }

        return $out;
    }

    private function visible(Timer $timer, User $user): ?Task
    {
        $task = $timer->task;

        return $task && ! $task->trashed() && $user->can('view', $task) ? $task : null;
    }

    private function lock(User $user): void
    {
        User::whereKey($user->id)->lockForUpdate()->firstOrFail(); // cùng khóa với TimeEntryService::check và submit
    }
}
