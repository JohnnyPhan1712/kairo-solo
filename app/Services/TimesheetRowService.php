<?php

namespace App\Services;

use App\Models\Project;
use App\Models\Task;
use App\Models\TimeEntry;
use App\Models\TimesheetRow;
use App\Models\TimesheetSubmission as Sub;
use App\Models\User;
use Carbon\CarbonImmutable;
use Closure;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\LazyCollection;
use Illuminate\Validation\ValidationException;

/**
 * Dòng của My timesheet như Asana (BR07.05): Add project, Add task, Remove from timesheet (chỉ dòng chưa có giờ), Copy tasks (từ tuần
 * trước), Clear timesheet (bỏ mọi dòng chưa có giờ); Export CSV. Tuần đang In review hoặc đã duyệt thì không đổi dòng được.
 */
class TimesheetRowService
{
    /** Export CSV tối đa một năm một lần. */
    const MAX_DAYS = 366;

    public function __construct(private TimesheetService $timesheets, private CsvService $csv) {}

    /** $project: id hoặc 'my' (My tasks). */
    public function add(User $user, string $week, int|string $project, ?int $task = null): void
    {
        $this->edit($user, $week, function () use ($user, $week, $project, $task) {
            $pid = $project === 'my' ? null : (int) $project;
            if ($task) {
                $t = Task::whereKey($task)->where($this->timesheets->loggable($user))->first();
                if (! $t || $t->project_id !== $pid) {
                    throw ValidationException::withMessages(['task' => 'You can’t log time on this task.']);
                }
            } elseif ($pid ? ! $this->timesheets->projectIds($user)->contains($pid) : ! $user->time_tracking) {
                throw ValidationException::withMessages(['project' => 'Time tracking is off for this project, or you can only view it.']);
            }
            $this->put($user, $week, $pid, $task, false);
        });
    }

    public function remove(User $user, string $week, int|string $project, ?int $task = null): void
    {
        $this->edit($user, $week, function () use ($user, $week, $project, $task) {
            $pid = $project === 'my' ? null : (int) $project;
            if (($pid && ! Project::find($pid)?->roleOf($user)) || ($task && Task::visibleTo($user)->whereKey($task)->doesntExist())) {
                throw ValidationException::withMessages(['row' => 'This row is no longer on your timesheet.']);
            }
            $days = TimesheetService::days($week);
            $logged = TimeEntry::where('user_id', $user->id)->whereBetween('spent_on', [$days[0], $days[6]])
                ->when($task, fn ($q) => $q->where('task_id', $task)->where('general', false), fn ($q) => $q->where('project_id', $pid))->exists();
            if ($logged) {
                throw ValidationException::withMessages(['row' => 'Rows with time logged this week can’t be removed.']);
            }
            if (! $task) { // bỏ cả nhóm: các dòng việc tự thêm của nhóm cũng đi theo
                TimesheetRow::where('user_id', $user->id)->where('week', $week)->where('project_id', $pid)->whereNotNull('task_id')->delete();
            }
            $this->put($user, $week, $pid, $task, true);
        });
    }

    /** Copy tasks: dòng của tuần trước (việc, dự án) sang tuần này; dòng đang có giữ nguyên. */
    public function copy(User $user, string $week, ?int $project = null): void
    {
        $this->edit($user, $week, function () use ($user, $week, $project) {
            $last = CarbonImmutable::parse($week)->subWeek()->toDateString();
            foreach ($this->timesheets->week($user, $user, $last, $project)['projects'] as $g) {
                if ($g['id'] === null) {
                    continue; // dự án đã rời
                }
                $pid = $g['id'] === 'my' ? null : $g['id'];
                $this->put($user, $week, $pid, null, false);
                foreach ($g['rows'] as $r) {
                    $r['kind'] === 'task' && $r['can_log'] && $this->put($user, $week, $pid, $r['task'], false);
                }
            }
        });
    }

    /** Clear timesheet: bỏ mọi dòng, nhóm chưa có giờ. */
    public function clear(User $user, string $week, ?int $project = null): void
    {
        $this->edit($user, $week, function () use ($user, $week, $project) {
            foreach ($this->timesheets->week($user, $user, $week, $project)['projects'] as $g) {
                $pid = $g['id'] === 'my' ? null : $g['id'];
                if ($g['removable']) {
                    $this->remove($user, $week, $g['id']);

                    continue;
                }
                foreach ($g['rows'] as $r) {
                    $r['removable'] && $this->put($user, $week, $pid, $r['task'], true);
                }
            }
        });
    }

    /**
     * Export CSV (như Asana): giờ của mình (mine), hoặc giờ mình xem được ở Time review (reviews), trong [$from, $to].
     *
     * @return array{string, iterable<string>} [tên tệp, từng dòng]: đọc và gửi dần, không gom cả năm vào bộ nhớ
     */
    public function export(User $viewer, string $scope, string $from, string $to): array
    {
        if (CarbonImmutable::parse($from)->diffInDays($to) >= self::MAX_DAYS) {
            throw ValidationException::withMessages(['to' => 'Export up to one year at a time.']);
        }
        $people = $scope === 'mine' ? collect([$viewer->id]) : $this->timesheets->people($viewer)->keys()->push($viewer->id);
        // shortcut: lazy() phân trang theo offset, giờ thêm hoặc xóa ngay lúc đang tải có thể lặp hoặc sót một dòng; cần chính xác thì khóa theo (spent_on, user_id, id)
        $entries = TimeEntry::whereBetween('spent_on', [$from, $to])
            ->when($scope === 'mine', fn ($q) => $q->where('user_id', $viewer->id)->where($this->timesheets->shown($viewer)),
                fn ($q) => $q->whereIn('user_id', $people)->where($this->timesheets->seen($viewer)))
            ->with(['user:id,name', 'project:id,name', 'task'])->orderBy('spent_on')->orderBy('user_id')->orderBy('id')->lazy(500);
        $status = Sub::whereIn('user_id', $people)->whereBetween('week', [Sub::monday($from), $to])
            ->get(['user_id', 'week', 'status'])->mapWithKeys(fn ($s) => ["$s->user_id:$s->week" => $s->status]);

        $head = ['Date', 'Person', 'Project', 'Task', 'Time', 'Minutes', 'Billable', 'Description', 'Status'];
        $rows = $entries->map(function (TimeEntry $e) use ($viewer, $status) {
            // như week(): dự án đã rời, việc riêng đã sang người khác thì không lộ tên
            $hidden = TimesheetService::hidden($e, $viewer); // chỉ tên dự án và số giờ
            $left = ! $hidden && $e->project_id && ! $e->project?->roleOf($viewer);
            $shown = ! $hidden && ! $left && $e->task && $e->task->project_id === $e->project_id && ($e->project_id || $e->task->assignee_id === $viewer->id);
            $task = $shown ? $e->task->title : '';

            return [$e->spent_on->toDateString(), $e->user->name, $left ? 'Projects you left' : $e->project->name ?? 'My tasks', $e->general && ! $hidden ? 'General work on project' : $task,
                intdiv($e->minutes, 60).'h '.str_pad((string) ($e->minutes % 60), 2, '0', STR_PAD_LEFT).'m', $e->minutes,
                $e->billable === null ? '' : ($e->billable ? 'Billable' : 'Non-billable'), $hidden ? '' : (string) $e->description,
                ucfirst($status[$e->user_id.':'.Sub::monday($e->spent_on->toDateString())] ?? 'not submitted')];
        });

        return ["timesheets-$from-to-$to.csv", $this->csv->lines(LazyCollection::make([$head])->concat($rows))];
    }

    /** Đổi dòng khi tuần còn mở. Cùng khóa với submit và TimeEntryService: hai lần bấm song song không tạo dòng trùng, không đổi dòng sau khi nộp. */
    private function edit(User $user, string $week, Closure $change): void
    {
        DB::transaction(function () use ($user, $week, $change) {
            User::whereKey($user->id)->lockForUpdate()->firstOrFail();
            if (Sub::where('user_id', $user->id)->where('week', $week)->whereIn('status', Sub::LOCKS_SELF)->exists()) {
                throw ValidationException::withMessages(['week' => 'This timesheet is submitted. Recall it to change its rows.']);
            }
            $change();
        });
    }

    private function put(User $user, string $week, ?int $project, ?int $task, bool $removed): void
    {
        TimesheetRow::updateOrCreate(['user_id' => $user->id, 'week' => $week, 'project_id' => $project, 'task_id' => $task], ['removed' => $removed]);
    }
}
