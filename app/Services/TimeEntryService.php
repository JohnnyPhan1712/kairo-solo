<?php

namespace App\Services;

use App\Models\Project;
use App\Models\ProjectMember;
use App\Models\Task;
use App\Models\TimeEntry;
use App\Models\TimesheetSubmission;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Luật ghi giờ (BR105); quyền ở TimeEntryPolicy. */
class TimeEntryService
{
    const DAY_MINUTES = 1440;

    const PERIODS = ['all', 'week', 'month'];

    const WEEKS = 8;

    const DAYS = 14;

    /** Hai người ghi cùng lúc có thể khóa chéo khoảng trống của chỉ mục: MySQL báo deadlock thì thử lại. */
    const ATTEMPTS = 3;

    public function __construct(private AuditService $audit, private TimesheetService $timesheets) {}

    /** Giờ đã ghi cho dự án hiện tại của việc (D3), mới nhất trước, kèm tổng. */
    public function of(?Task $task, User $viewer): array
    {
        $entries = $task ? TimeEntry::where('task_id', $task->id)->where('project_id', $task->project_id)
            ->with(['user:id,name', 'project', 'task'])->orderByDesc('spent_on')->orderByDesc('id')->get() : collect();

        $submitted = TimesheetSubmission::where('user_id', $viewer->id)->pluck('week')->flip(); // BR108: tuần mình đã nộp

        return [
            'actual' => $entries->sum('minutes'),
            'entries' => $entries->map(fn (TimeEntry $e) => [
                'id' => $e->id,
                'user' => $e->user->only('id', 'name'),
                'minutes' => $e->minutes,
                'date' => $e->spent_on->toDateString(),
                'can_update' => $viewer->can('update', $e) && ! ($e->user_id === $viewer->id && $submitted->has(TimesheetSubmission::monday($e->spent_on->toDateString()))),
            ])->all(),
        ];
    }

    public function log(Task $task, User $user, int $minutes, ?string $date = null): TimeEntry
    {
        if ($task->is_milestone) {
            throw ValidationException::withMessages(['minutes' => 'Milestones have no time entries.']);
        }

        return DB::transaction(fn () => TimeEntry::create(['task_id' => $task->id, 'project_id' => $task->project_id, 'user_id' => $user->id,
            'minutes' => $minutes, 'spent_on' => $date ?? now($user->timezone)->toDateString()]), self::ATTEMPTS);
    }

    /** @param array{minutes?: int, date?: string} $data */
    public function edit(TimeEntry $entry, array $data): void
    {
        $entry->fill(['minutes' => $data['minutes'] ?? $entry->minutes, 'spent_on' => $data['date'] ?? $entry->spent_on]);
        DB::transaction(fn () => $entry->save(), self::ATTEMPTS);
    }

    /** Trả batch_id cho Undo. */
    public function delete(TimeEntry $entry): string
    {
        return $this->audit->batch(fn () => $entry->delete());
    }

    /**
     * Khối Time của Dashboard dự án (BR38), chỉ giờ: theo người (giờ ghi trong kỳ; ước tính của việc chưa xóa, chỉ khi cả dự án), theo
     * tuần, và phần giờ của việc đã xóa hoặc chuyển đi (C5). id null là việc chưa giao.
     *
     * @return array<string, mixed>
     */
    public function summary(Project $project, User $viewer, string $period): array
    {
        $today = now($viewer->timezone)->startOfDay();
        $logged = fn () => TimeEntry::where('time_entries.project_id', $project->id);
        $actual = $logged()->when($range = self::range($period, $today), fn ($q) => $q->whereBetween('spent_on', $range))
            ->groupBy('user_id')->selectRaw('user_id, sum(minutes) as m')->pluck('m', 'user_id')->map(fn ($m) => (int) $m);
        $estimated = $period === 'all' ? self::estimates($project) : null;

        $members = $project->users()->get(['users.id', 'users.name'])->keyBy('id');
        $workers = $members->where('pivot.role', '!=', 'viewer')->keys();
        $ids = $workers->merge($actual->keys())->merge($estimated?->keys() ?? [])->unique()->values();
        $names = User::whereIn('id', $ids)->pluck('name', 'id');

        $from = $today->copy()->startOfWeek(CarbonInterface::MONDAY)->subWeeks(self::WEEKS - 1);
        $byDay = $logged()->where('spent_on', '>=', $from->toDateString())->groupBy('spent_on')->selectRaw('spent_on, sum(minutes) as m')->toBase()->pluck('m', 'spent_on');

        return [
            'people' => $ids->map(fn ($id) => [
                'id' => $id ?: null,
                'name' => $names[$id] ?? '',
                'former' => $id !== 0 && ! $members->has($id),
                'actual' => $actual[$id] ?? 0,
                'estimated' => $estimated === null ? null : ($estimated[$id] ?? 0),
            ])->all(),
            'actual' => $actual->sum(),
            'estimated' => $estimated?->sum(),
            'elsewhere' => $range ? null : (int) self::elsewhere($logged(), $project)->sum('minutes'),
            'timesheet' => $project->roleOf($viewer) === ProjectMember::OWNER ? $this->timesheets->status($workers->merge($logged()->distinct()->pluck('user_id'))->unique(), $viewer) : null,
            'weeks' => collect(range(0, self::WEEKS - 1))->map(function (int $i) use ($from, $byDay) {
                $start = $from->copy()->addWeeks($i);
                $end = $start->copy()->addDays(6)->toDateString();

                return ['day' => $start->toDateString(), 'minutes' => (int) $byDay->filter(fn ($m, $day) => $day >= $start->toDateString() && $day <= $end)->sum()];
            })->all(),
        ];
    }

    /**
     * Phút ước tính theo người phụ trách (khóa 0: chưa giao): mọi việc chưa xóa trừ mốc, xong hay chưa, việc cha và việc con tính riêng.
     *
     * @return Collection<int, int>
     */
    public static function estimates(Project $project): Collection
    {
        return $project->tasks()->where('is_milestone', false)->whereNotNull('estimate_minutes')
            ->groupBy(DB::raw('coalesce(assignee_id, 0)'))->selectRaw('coalesce(assignee_id, 0) as who, sum(estimate_minutes) as m')
            ->toBase()->pluck('m', 'who')->map(fn ($m) => (int) $m);
    }

    /**
     * Phần giờ của việc đã xóa hoặc đã chuyển đi (C5).
     *
     * @param  Builder<TimeEntry>  $entries
     * @return Builder<TimeEntry>
     */
    public static function elsewhere(Builder $entries, Project $project): Builder
    {
        return $entries->leftJoin('tasks', 'tasks.id', 'time_entries.task_id')
            ->where(fn ($q) => $q->whereNull('tasks.id')->orWhereNotNull('tasks.deleted_at')->orWhereNull('tasks.project_id')->orWhere('tasks.project_id', '!=', $project->id));
    }

    /**
     * Khoảng ngày của kỳ (tuần thứ Hai tới Chủ nhật); cả dự án thì null.
     *
     * @return array{string, string}|null
     */
    public static function range(string $period, CarbonInterface $today): ?array
    {
        return match ($period) {
            'week' => [$today->copy()->startOfWeek(CarbonInterface::MONDAY)->toDateString(), $today->copy()->endOfWeek(CarbonInterface::SUNDAY)->toDateString()],
            'month' => [$today->copy()->startOfMonth()->toDateString(), $today->copy()->endOfMonth()->toDateString()],
            default => null,
        };
    }

    /**
     * Giờ của mình mỗi ngày, 14 ngày tới hôm nay, ở dự án bật Time tracking (Dashboard My tasks, DB5).
     *
     * @return list<array{day: string, minutes: int}>
     */
    public function daily(User $user): array
    {
        $today = now($user->timezone);
        $from = $today->copy()->subDays(self::DAYS - 1);
        $byDay = TimeEntry::where('user_id', $user->id)->where('spent_on', '>=', $from->toDateString())
            ->whereHas('project', fn ($q) => $q->where('time_tracking', true))
            ->groupBy('spent_on')->selectRaw('spent_on, sum(minutes) as m')->toBase()->pluck('m', 'spent_on');

        return array_map(fn (int $i) => ['day' => $day = $from->copy()->addDays($i)->toDateString(), 'minutes' => (int) ($byDay[$day] ?? 0)], range(0, self::DAYS - 1));
    }

    /**
     * D4, mọi lần lưu (ghi, sửa, Undo xóa) trong giao dịch của nơi gọi: không ngày tương lai theo múi giờ người ghi; một người một
     * ngày tối đa 24 giờ ở mọi dự án, khóa dòng người ghi để hai lần ghi cùng lúc không vượt.
     */
    public function check(TimeEntry $entry): void
    {
        $user = User::whereKey($entry->user_id)->lockForUpdate()->firstOrFail();
        $day = $entry->spent_on->toDateString();
        $this->checkUnlocked($entry, $user);
        if ($entry->isDirty('spent_on') && $day > now($user->timezone)->toDateString()) {
            throw ValidationException::withMessages(['date' => 'Time cannot be logged on a future date.']);
        }
        $rest = (int) TimeEntry::where('user_id', $user->id)->where('spent_on', $day)->whereKeyNot($entry->id)->lockForUpdate()->sum('minutes'); // đọc bản mới nhất, không theo snapshot của giao dịch
        if ($entry->minutes + $rest > self::DAY_MINUTES) {
            // không nói đã ghi bao nhiêu: Chủ dự án sửa hộ không được biết giờ ở dự án khác
            throw ValidationException::withMessages(['minutes' => 'One person can log up to 24 hours a day, across all projects.']);
        }
    }

    /** D7, BR108: tuần đã nộp thì chính người đó không ghi, sửa, xóa được (cả ngày cũ lẫn ngày mới); Chủ dự án vẫn sửa, xóa giờ của người khác. */
    public function checkUnlocked(TimeEntry $entry, User $user): void
    {
        $days = array_filter([$entry->spent_on, $entry->getOriginal('spent_on')]);
        if (Auth::id() === $user->id && TimesheetSubmission::covers($user->id, ...array_map(fn ($d) => $d->toDateString(), $days))) {
            throw ValidationException::withMessages(['date' => 'This timesheet is submitted. Recall it on the Timesheets page to change your time.']);
        }
    }
}
