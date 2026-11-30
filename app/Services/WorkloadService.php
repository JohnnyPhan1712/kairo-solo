<?php

namespace App\Services;

use App\Models\AwayRange;
use App\Models\Project;
use App\Models\ProjectMember;
use App\Models\Task;
use App\Models\User;
use App\Models\WorkingHour;
use Carbon\Carbon;
use Illuminate\Support\Collection;

/**
 * BR113, tab Workload của dự án (như Asana Workload đo bằng Estimated time): mỗi người một hàng, cột là tuần (T2), ô là tổng
 * Estimated time của việc chưa xong trong dự án so với sức chứa (tổng giờ làm việc một tuần của người đó). Ước tính chia đều
 * trên các ngày làm việc của người phụ trách từ ngày bắt đầu tới ngày hạn (không có ngày bắt đầu thì dồn vào ngày hạn); ngày
 * đọc theo múi giờ người xem. Chỉ trả tổng giờ làm một tuần và số ngày Out of office mỗi tuần (như Asana), không trả giờ làm
 * từng ngày, khoảng ngày nghỉ hay kế hoạch riêng.
 */
class WorkloadService
{
    const WEEKS = 8;

    private const WEEKDAYS = [1, 2, 3, 4, 5]; // người chưa giao, người không đặt giờ làm: T2–T6

    public function show(Project $project, User $viewer, string $from): array
    {
        $tz = $viewer->timezone;
        $start = Carbon::parse($from)->startOfWeek(Carbon::MONDAY);
        $weeks = array_map(fn ($i) => $start->copy()->addWeeks($i)->toDateString(), range(0, self::WEEKS - 1));
        $end = $start->copy()->addWeeks(self::WEEKS)->subDay();

        $members = $project->members()->whereIn('role', ProjectMember::WORKERS)
            ->with(['user:id,name,email', 'user.workingHours', 'user.awayRanges' => fn ($q) => $q->where('end_date', '>=', $start)->where('start_date', '<=', $end)])
            ->get()->filter(fn ($m) => (bool) $m->user)->keyBy('user_id');
        $tasks = $project->tasks()->where('status', '!=', Task::DONE)->where('is_milestone', false)
            ->orderBy('position')->get(['id', 'title', 'parent_id', 'assignee_id', 'due_at', 'start_date', 'estimate_minutes']);

        $rows = $members->map(fn (ProjectMember $m) => $this->row($m->user->id, $m->user->name, $m->user->workingHours, $m->user->awayRanges, $start, $end))->all();
        $rows[''] = $this->row(null, 'Unassigned', null, collect(), $start, $end);
        foreach ($tasks->whereNotNull('due_at')->where('estimate_minutes', '>', 0) as $t) {
            $key = $t->assignee_id && isset($rows[$t->assignee_id]) ? $t->assignee_id : ''; // người đã rời dự án: vào Unassigned
            $load = $this->spread($t, $rows[$key]['days'], $tz, $start, $end);
            if (array_sum($load)) {
                $rows[$key]['load'] = array_map(fn ($a, $b) => $a + $b, $rows[$key]['load'], $load);
                $rows[$key]['tasks'][] = ['id' => $t->id, 'title' => $t->title, 'subtask' => (bool) $t->parent_id, 'estimate' => $t->estimate_minutes, 'load' => $load];
            }
        }
        $list = fn (Collection $ts) => $ts->map(fn (Task $t) => ['id' => $t->id, 'title' => $t->title])->values()->all();

        return [
            'weeks' => $weeks,
            'people' => collect($rows)->filter(fn ($r) => $r['id'] !== null || $r['tasks'])->map(fn ($r) => array_diff_key($r, ['days' => 1]))->values()->all(),
            'undated' => $list($tasks->whereNull('due_at')),
            'unestimated' => $list($tasks->whereNotNull('due_at')->filter(fn (Task $t) => ! $t->estimate_minutes)),
        ];
    }

    /** @param Collection<int, WorkingHour>|null $hours  @param Collection<int, AwayRange> $away */
    private function row(?int $id, string $name, ?Collection $hours, Collection $away, Carbon $start, Carbon $end): array
    {
        $days = $hours && $hours->isNotEmpty() ? $hours->pluck('weekday')->all() : self::WEEKDAYS;
        $capacity = $id === null || ! $hours?->isNotEmpty() ? null : (int) $hours->sum(fn ($h) => (strtotime($h->end_time) - strtotime($h->start_time)) / 60);
        $off = array_fill(0, self::WEEKS, 0);
        foreach ($away as $r) {
            for ($d = max($r->start_date, $start)->copy(); $d->lte(min($r->end_date, $end)); $d->addDay()) {
                $off[intdiv((int) $start->diffInDays($d), 7)] += in_array($d->dayOfWeek, $days) ? 1 : 0; // chỉ đếm ngày làm việc
            }
        }

        return ['id' => $id, 'name' => $name, 'capacity' => $capacity, 'away' => $off, 'days' => $days, 'load' => array_fill(0, self::WEEKS, 0), 'tasks' => []];
    }

    /** Phút của việc rơi vào từng tuần trong khung: chia đều trên ngày làm việc từ bắt đầu tới hạn; không có ngày làm nào thì dồn ngày hạn. */
    private function spread(Task $t, array $days, string $tz, Carbon $start, Carbon $end): array
    {
        $due = Carbon::parse($t->due_at->copy()->tz($tz)->toDateString());
        $from = $t->start_date ? Carbon::parse($t->start_date->toDateString()) : $due->copy();
        $from = min($from, $due)->copy(); // hạn đọc theo múi giờ người xem có thể sớm hơn ngày bắt đầu một ngày
        $out = array_fill(0, self::WEEKS, 0);
        if ($due->lt($start) || $from->gt($end)) {
            return $out;
        }
        $count = $this->workdays($from, $due, $days);
        [$from, $per] = $count ? [$from, $t->estimate_minutes / $count] : [$due->copy(), (float) $t->estimate_minutes];
        for ($d = max($from, $start)->copy(); $d->lte(min($due, $end)); $d->addDay()) {
            if (! $count || in_array($d->dayOfWeek, $days)) {
                $out[intdiv((int) $start->diffInDays($d), 7)] += $per;
            }
        }

        return array_map(fn ($m) => (int) round($m), $out);
    }

    /** Số ngày làm việc trong [a, b], không lặp từng ngày với khoảng dài: tuần trọn nhân số ngày làm, phần dư đếm tay. */
    private function workdays(Carbon $a, Carbon $b, array $days): int
    {
        $span = (int) $a->diffInDays($b) + 1;
        $n = intdiv($span, 7) * count($days);
        for ($d = $a->copy()->addDays($span - $span % 7); $d->lte($b); $d->addDay()) {
            $n += in_array($d->dayOfWeek, $days) ? 1 : 0;
        }

        return $n;
    }
}
