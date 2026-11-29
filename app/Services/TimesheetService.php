<?php

namespace App\Services;

use App\Models\InboxNotification;
use App\Models\Project;
use App\Models\ProjectMember;
use App\Models\Task;
use App\Models\TimeEntry;
use App\Models\TimesheetSubmission;
use App\Models\User;
use App\Support\People;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Timesheet tuần (UC70, BR108): lưới giờ của một người, nộp thì khóa, thu hồi được; không duyệt. Khóa ở TimeEntryService. */
class TimesheetService
{
    /** Tới hạn nộp: thứ Sáu, giờ địa phương. */
    const DUE_HOUR = 16;

    /**
     * Dự án mình ghi giờ được (D9): bật Time tracking, chưa lưu trữ, mình là Chủ dự án hoặc Editor.
     *
     * @return Collection<int, int>
     */
    public function projectIds(User $user): Collection
    {
        return $user->memberships()->whereIn('role', [ProjectMember::OWNER, ProjectMember::EDITOR])
            ->whereHas('project', fn ($q) => $q->where('time_tracking', true)->whereNull('archived_at'))->pluck('project_id');
    }

    /**
     * Những người mình xem được tuần (D8): ghi giờ được, hoặc đã có giờ, ở dự án mình làm chủ và bật Time tracking.
     *
     * @return Collection<int, string> id => nhãn
     */
    public function people(User $viewer): Collection
    {
        $owned = $this->owned($viewer)->pluck('id');

        return collect(People::labels(User::whereKeyNot($viewer->id)->where(fn ($q) => $q
            ->whereHas('memberships', fn ($m) => $m->whereIn('project_id', $owned)->where('role', '!=', ProjectMember::VIEWER))
            ->orWhereIn('id', TimeEntry::whereIn('project_id', $owned)->select('user_id')))
            ->get(['id', 'name', 'email'])));
    }

    public function canView(User $viewer, User $person): bool
    {
        return $person->is($viewer) || $this->people($viewer)->has($person->id);
    }

    /**
     * Một tuần của $person cho $viewer xem. Tuần của mình: mọi dự án bật Time tracking, việc mình phụ trách có hạn hoặc kế hoạch trong
     * tuần có dòng sẵn (D10); dự án đã rời không lộ tên. Tuần của người khác: chỉ giờ ở dự án mình làm chủ.
     *
     * @return array<string, mixed>
     */
    public function week(User $person, User $viewer, string $week): array
    {
        $own = $person->is($viewer);
        $days = array_map(fn (int $i) => CarbonImmutable::parse($week)->addDays($i)->toDateString(), range(0, 6));
        $submission = TimesheetSubmission::where('user_id', $person->id)->where('week', $week)->first();
        $entries = TimeEntry::where('user_id', $person->id)->whereBetween('spent_on', [$days[0], $days[6]])
            ->whereHas('project', fn ($q) => $q->where('time_tracking', true))
            ->when(! $own, fn ($q) => $q->whereIn('project_id', $this->owned($viewer)->select('id')))
            ->with(['project', 'task'])->orderBy('id')->get();
        $mine = $own && ! $submission ? $this->projectIds($viewer) : collect();

        $groups = [];
        foreach ($entries as $e) {
            $project = $e->project?->roleOf($viewer) ? $e->project : null; // đã rời: không lộ tên dự án, tên việc
            $task = $project && $e->task?->project_id === $e->project_id ? $e->task : null;
            $key = $project->id ?? 0;
            $groups[$key] ??= ['project' => $project, 'rows' => []];
            $groups[$key]['rows'][$task->id ?? 0] ??= ['task' => $task, 'entries' => []];
            $groups[$key]['rows'][$task->id ?? 0]['entries'][] = ['id' => $e->id, 'date' => $e->spent_on->toDateString(), 'minutes' => $e->minutes,
                'can_update' => ! ($own && $submission) && $viewer->can('update', $e)];
        }
        foreach ($own ? $this->due($person, $this->projectIds($viewer), $week) : [] as $task) {
            $groups[$task->project_id] ??= ['project' => $task->project, 'rows' => []];
            $groups[$task->project_id]['rows'][$task->id] ??= ['task' => $task, 'entries' => []];
        }

        return [
            'user' => ['id' => $person->id, 'name' => $person->name],
            'own' => $own,
            'week' => $week,
            'days' => $days,
            'today' => now($person->timezone)->toDateString(),
            'submitted_at' => $submission?->submitted_at->toIso8601String(),
            'projects' => self::sorted(array_map(fn (array $g) => [
                'id' => $g['project']?->id,
                'name' => $g['project']->name ?? 'Projects you left',
                'route' => $g['project']?->getAttribute('route_color'),
                'rows' => self::sorted(array_map(fn (array $r) => $this->row($r['task'], $r['entries'], $g['project'], $mine), $g['rows']), 'task', 'title'),
            ], $groups), 'id', 'name'),
        ];
    }

    public function submit(User $user, string $week): void
    {
        if ($week > TimesheetSubmission::monday(now($user->timezone)->toDateString())) {
            throw ValidationException::withMessages(['week' => 'A future week cannot be submitted.']);
        }
        DB::transaction(function () use ($user, $week) {
            User::whereKey($user->id)->lockForUpdate()->firstOrFail(); // cùng khóa với TimeEntryService: không có giờ lọt vào lúc nộp
            TimesheetSubmission::firstOrCreate(['user_id' => $user->id, 'week' => $week], ['submitted_at' => now()]);
        });
    }

    public function recall(User $user, string $week): void
    {
        TimesheetSubmission::where('user_id', $user->id)->where('week', $week)->delete();
    }

    /**
     * Cột Timesheet của Dashboard (chỉ Chủ dự án): tuần gần nhất đã tới hạn nộp và ai trong $userIds đã nộp.
     *
     * @param  Collection<int, int|string>  $userIds
     * @return array{week: string, people: list<int|string>, submitted: list<int>}
     */
    public function status(Collection $userIds, User $viewer): array
    {
        $now = now($viewer->timezone);
        $monday = $now->copy()->startOfWeek(CarbonInterface::MONDAY);
        $week = ($now->gte($this->dueAt($monday)) ? $monday : $monday->subWeek())->toDateString();

        return ['week' => $week, 'people' => $userIds->values()->all(), 'submitted' => TimesheetSubmission::where('week', $week)->whereIn('user_id', $userIds)->pluck('user_id')->values()->all()];
    }

    /**
     * Nhắc Inbox một lần mỗi tuần, từ thứ Sáu 16:00 tới hết Chủ nhật giờ địa phương: chưa nộp, chưa tắt, và tuần này có việc
     * (đang phụ trách việc chưa xong, hoặc đã ghi giờ) ở dự án ghi giờ được.
     *
     * shortcut: cuối tuần mỗi phút hỏi lại người chưa được nhắc (1–4 truy vấn mỗi người); nhiều người dùng thì lọc trước bằng một câu.
     */
    public function remind(User $user): void
    {
        $now = now($user->timezone);
        $monday = $now->copy()->startOfWeek(CarbonInterface::MONDAY);
        $week = $monday->toDateString();
        if (! $user->timesheet_reminder || $user->timesheet_reminded_on === $week || $now->lt($this->dueAt($monday))) {
            return;
        }
        $projects = $this->projectIds($user);
        if ($projects->isEmpty() || TimesheetSubmission::where('user_id', $user->id)->where('week', $week)->exists()
            || (Task::where('assignee_id', $user->id)->whereIn('project_id', $projects)->where('is_milestone', false)->where('status', '!=', Task::DONE)->doesntExist()
                && TimeEntry::where('user_id', $user->id)->whereIn('project_id', $projects)->whereBetween('spent_on', [$week, $monday->copy()->addDays(6)->toDateString()])->doesntExist())) {
            return;
        }
        DB::transaction(function () use ($user, $week) {
            // giành quyền nhắc: lần chạy chồng không có dòng nào được cập nhật
            $won = User::whereKey($user->id)->where(fn ($q) => $q->whereNull('timesheet_reminded_on')->orWhere('timesheet_reminded_on', '!=', $week))->update(['timesheet_reminded_on' => $week]);
            $won && InboxNotification::send($user->id, 'timesheet', data: ['title' => 'Timesheet', 'week' => $week, 'url' => "/timesheets?week=$week"]);
        });
    }

    private function dueAt(CarbonInterface $monday): CarbonInterface
    {
        return $monday->copy()->addDays(4)->setTime(self::DUE_HOUR, 0);
    }

    /**
     * @param  list<array<string, mixed>>  $entries
     * @param  Collection<int, int>  $mine  dự án đang ghi được
     * @return array<string, mixed>
     */
    private function row(?Task $task, array $entries, ?Project $project, Collection $mine): array
    {
        return [
            'task' => $task?->id,
            'title' => $task->title ?? ($project ? 'Deleted or moved tasks' : 'Time you logged there'),
            'done' => $task?->status === Task::DONE,
            'url' => $task ? route('projects.show', ['project' => $task->project_id, 'task' => $task->parent_id ?? $task->id]) : null,
            'can_log' => $task && ! $task->is_milestone && $mine->contains($task->project_id),
            'entries' => $entries,
        ];
    }

    /**
     * Theo tên, dòng không có $id (đã xóa, đã rời) ở cuối.
     *
     * @param  array<int, array<string, mixed>>  $rows
     * @return list<array<string, mixed>>
     */
    private static function sorted(array $rows, string $id, string $name): array
    {
        usort($rows, fn ($a, $b) => [! $a[$id], mb_strtolower($a[$name])] <=> [! $b[$id], mb_strtolower($b[$name])]);

        return $rows;
    }

    /**
     * Việc $user phụ trách có hạn hoặc ngày kế hoạch trong tuần.
     *
     * @param  Collection<int, int>  $projectIds
     * @return Collection<int, Task>
     */
    private function due(User $user, Collection $projectIds, string $week): Collection
    {
        $from = CarbonImmutable::parse($week, $user->timezone);

        return Task::where('assignee_id', $user->id)->whereIn('project_id', $projectIds)->where('is_milestone', false)
            ->where(fn ($q) => $q->where(fn ($q) => $q->where('due_at', '>=', $from->utc())->where('due_at', '<', $from->addWeek()->utc()))
                ->orWhereBetween('planned_on', [$week, $from->addDays(6)->toDateString()]))
            ->with('project')->get();
    }

    /** @return Builder<Project> */
    private function owned(User $viewer): Builder
    {
        return Project::where('time_tracking', true)->whereHas('members', fn ($q) => $q->where('user_id', $viewer->id)->where('role', ProjectMember::OWNER));
    }
}
