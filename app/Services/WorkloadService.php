<?php

namespace App\Services;

use App\Models\AwayRange;
use App\Models\Project;
use App\Models\ProjectBudget;
use App\Models\ProjectMember;
use App\Models\ProjectRate;
use App\Models\TimeEntry;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * BR05.02, tab Workload của dự án: phần trình duyệt không có sẵn trong window.taskState. Mỗi thành viên giao việc được: thứ làm việc,
 * tổng giờ làm một tuần (sức chứa), khoảng Out of office trong khung (như People::of); Actual time từng ngày của dự án bật Time
 * tracking; đơn giá chỉ cho Chủ dự án bật budget kiểu tiền (BR07.03). Tải công việc từng ngày tính ở tasks/view-workload.js.
 * Không trả giờ làm từng ngày, khối giờ hay kế hoạch riêng.
 */
class WorkloadService
{
    const MAX_DAYS = 800; // Months vẽ 24 tháng

    /** @return array<string, mixed> */
    public function show(Project $project, User $viewer, string $from, string $to): array
    {
        $members = $project->members()->whereIn('role', ProjectMember::WORKERS)
            ->with(['user:id,name,lunch_from,lunch_to', 'user.workingHours', 'user.awayRanges' => fn ($q) => $q->where('end_date', '>=', $from)->where('start_date', '<=', $to)])
            ->get()->filter(fn (ProjectMember $m) => (bool) $m->user);
        $actual = ! $project->time_tracking ? [] : TimeEntry::where('project_id', $project->id)->whereBetween('spent_on', [$from, $to])
            ->groupBy('user_id', 'spent_on', 'task_id')->selectRaw('user_id, spent_on, task_id, sum(minutes) as m')->toBase()->get()
            ->map(fn ($e) => [$e->user_id, $e->spent_on, $e->task_id, (int) $e->m])->all();
        $budget = $project->time_tracking && $viewer->can('manage', $project) ? ProjectBudget::find($project->id) : null;
        $money = $budget?->enabled && ! $budget->isTime();
        $rates = $money ? ProjectRate::where('project_id', $project->id)->pluck('rate', 'user_id') : collect();
        $left = User::whereIn('id', array_diff(array_unique(array_column($actual, 0)), $members->pluck('user_id')->all()))->get(['id', 'name']); // đã ghi giờ, nay không còn là người làm

        return [
            'people' => $members->map(fn (ProjectMember $m) => $this->person($m->user, $m->user->dayHours($m->user->workingHours), $m->user->awayRanges))
                ->concat($left->map(fn (User $u) => $this->person($u, collect(), collect()) + ['former' => true]))
                ->map(fn (array $p) => $money ? $p + ['rate' => $rates[$p['id']] ?? null] : $p)->values()->all(),
            'actual' => $actual,
            'currency' => $money ? $budget->currency : null,
        ];
    }

    /**
     * @param  Collection<int, array{0: string, 1: string, 2: array{0: string, 1: string}|null}>  $hours  User::dayHours()
     * @param  Collection<int, AwayRange>  $away
     * @return array<string, mixed>
     */
    private function person(User $user, Collection $hours, Collection $away): array
    {
        $length = fn (array $span) => strtotime($span[1]) - strtotime($span[0]);

        return [
            'id' => $user->id,
            'name' => $user->name,
            'days' => $hours->keys()->all(),
            'capacity' => $hours->isEmpty() ? null : (int) $hours->sum(fn (array $h) => ($length($h) - ($h[2] ? $length($h[2]) : 0)) / 60),
            'away' => $away->map(fn (AwayRange $r) => [$r->start_date->toDateString(), $r->end_date->toDateString()])->values()->all(),
        ];
    }
}
