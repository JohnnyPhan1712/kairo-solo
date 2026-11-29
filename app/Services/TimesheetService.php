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
    /** Tới hạn nộp mặc định (cột Timesheet của Dashboard, nhắc khi người đó chưa chọn): thứ Sáu 16:00 giờ địa phương. */
    const DUE_DAY = 5;

    const DUE_AT = '16:00';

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
     * Một tuần của $person cho $viewer xem. Tuần của mình: mọi giờ mình đã ghi (dự án bật Time tracking, hoặc ghi qua Time tracking
     * của My tasks), việc mình ghi giờ được có hạn hoặc kế hoạch trong tuần có dòng sẵn (D10); dự án đã rời không lộ tên. Tuần của
     * người khác: chỉ giờ ở dự án mình làm chủ. $project: tab Timesheets của dự án (My timesheet chỉ dự án đó, như Asana).
     *
     * @return array<string, mixed>
     */
    public function week(User $person, User $viewer, string $week, ?int $project = null): array
    {
        $own = $person->is($viewer);
        $days = array_map(fn (int $i) => CarbonImmutable::parse($week)->addDays($i)->toDateString(), range(0, 6));
        $submission = TimesheetSubmission::where('user_id', $person->id)->where('week', $week)->first();
        $entries = TimeEntry::where('user_id', $person->id)->whereBetween('spent_on', [$days[0], $days[6]])
            ->when($own, fn ($q) => $q->where($this->shown($person)), fn ($q) => $q->whereIn('project_id', $this->owned($viewer)->select('id')))
            ->when($project, fn ($q) => $q->where('project_id', $project))
            ->with(['project', 'task.project'])->orderBy('id')->get();
        $open = $own && ! $submission; // ô trống gõ được: tuần của mình chưa nộp

        $groups = [];
        foreach ($entries as $e) {
            // dự án đã rời: không lộ tên dự án, tên việc; không có dự án: giờ ghi qua My tasks
            $place = ! $e->project_id ? 'my' : ($e->project?->roleOf($viewer) ? $e->project_id : 0);
            $task = $place !== 0 && $e->task && $e->task->project_id === $e->project_id && ($place !== 'my' || $e->task->assignee_id === $person->id) ? $e->task : null; // việc riêng đã sang người khác: không lộ tên
            $groups[$place] ??= ['project' => $place ? ($place === 'my' ? null : $e->project) : null, 'my' => $place === 'my', 'rows' => []];
            $groups[$place]['rows'][$task->id ?? 0] ??= ['task' => $task, 'entries' => []];
            $groups[$place]['rows'][$task->id ?? 0]['entries'][] = ['id' => $e->id, 'date' => $e->spent_on->toDateString(), 'minutes' => $e->minutes,
                'can_update' => ! ($own && $submission) && $viewer->can('update', $e)];
        }
        foreach ($open ? $this->due($person, $week, $project) : [] as $task) {
            $place = $task->project_id ?? 'my';
            $groups[$place] ??= ['project' => $task->project, 'my' => ! $task->project_id, 'rows' => []];
            $groups[$place]['rows'][$task->id] ??= ['task' => $task, 'entries' => []];
        }

        return [
            'user' => ['id' => $person->id, 'name' => $person->name],
            'own' => $own,
            'week' => $week,
            'days' => $days,
            'today' => now($person->timezone)->toDateString(),
            'submitted_at' => $submission?->submitted_at->toIso8601String(),
            'projects' => self::sorted(array_map(fn (array $g) => [
                'id' => $g['project']->id ?? ($g['my'] ? 'my' : null),
                'name' => $g['my'] ? 'My tasks' : $g['project']->name ?? 'Projects you left',
                'route' => $g['project']?->getAttribute('route_color'),
                'rows' => self::sorted(array_map(fn (array $r) => $this->row($r['task'], $r['entries'], $g['project'] || $g['my'], $open && $r['task'] && $viewer->can('create', [TimeEntry::class, $r['task']])), $g['rows']), 'task', 'title'),
            ], $groups), 'id', 'name'),
        ];
    }

    /**
     * Giờ của chính $user được hiện (Timesheets, Dashboard): ở dự án bật Time tracking; bật Time tracking của My tasks thì mọi giờ
     * (cả việc riêng, dự án đã tắt). Dự án trong Trash thì không.
     *
     * @return \Closure(Builder<TimeEntry>): Builder<TimeEntry>
     */
    public function shown(User $user): \Closure
    {
        return fn (Builder $q) => $q->where(fn ($w) => $w->whereHas('project', fn ($p) => $p->when(! $user->time_tracking, fn ($p) => $p->where('time_tracking', true)))
            ->when($user->time_tracking, fn ($o) => $o->orWhereNull('project_id')));
    }

    /** Có trang Timesheets: dự án ghi giờ được, hoặc bật Time tracking của My tasks. */
    public function tracks(User $user): bool
    {
        return $user->time_tracking || $this->projectIds($user)->isNotEmpty();
    }

    /**
     * Việc $user ghi giờ được (khớp TimeEntryPolicy::create): ở dự án bật Time tracking mình sửa được, hoặc mình phụ trách khi bật
     * Time tracking của My tasks (việc riêng, hoặc ở dự án mình sửa được).
     *
     * @return \Closure(Builder<Task>): Builder<Task>
     */
    public function loggable(User $user): \Closure
    {
        $projects = $this->projectIds($user);
        $editable = $user->time_tracking ? $user->memberships()->whereIn('role', [ProjectMember::OWNER, ProjectMember::EDITOR])
            ->whereHas('project', fn ($q) => $q->whereNull('archived_at'))->pluck('project_id') : collect();

        return fn (Builder $q) => $q->where(fn ($w) => $w->whereIn('project_id', $projects)
            ->when($user->time_tracking, fn ($o) => $o->orWhere(fn ($m) => $m->where('assignee_id', $user->id)
                ->where(fn ($p) => $p->whereNull('project_id')->orWhereIn('project_id', $editable)))));
    }

    /**
     * Time review (như Asana): mỗi người mình xem được (people) một thẻ: giờ ở dự án mình làm chủ, theo dự án × ngày, đã nộp chưa.
     *
     * @return list<array<string, mixed>>
     */
    public function review(User $viewer, string $week): array
    {
        $people = $this->people($viewer);
        $days = array_map(fn (int $i) => CarbonImmutable::parse($week)->addDays($i)->toDateString(), range(0, 6));
        $entries = TimeEntry::whereIn('user_id', $people->keys())->whereBetween('spent_on', [$days[0], $days[6]])
            ->whereIn('project_id', $this->owned($viewer)->select('id'))->with('project')->get()->groupBy('user_id');
        $submitted = TimesheetSubmission::where('week', $week)->whereIn('user_id', $people->keys())->pluck('user_id')->flip();

        return $people->map(fn (string $name, int $id) => [
            'id' => $id,
            'name' => $name,
            'submitted' => $submitted->has($id),
            'projects' => self::sorted(($entries[$id] ?? collect())->groupBy('project_id')->map(fn (Collection $es) => [
                'id' => $es[0]->project_id,
                'name' => $es[0]->project->name,
                'route' => $es[0]->project->getAttribute('route_color'),
                'days' => array_map(fn (string $d) => (int) $es->filter(fn (TimeEntry $e) => $e->spent_on->toDateString() === $d)->sum('minutes'), $days),
            ])->values()->all(), 'id', 'name'),
        ])->sortBy(fn (array $p) => mb_strtolower($p['name']))->values()->all();
    }

    public function submit(User $user, string $week): void
    {
        if ($week > TimesheetSubmission::monday(now($user->timezone)->toDateString())) {
            throw ValidationException::withMessages(['week' => 'A future week cannot be submitted.']);
        }
        DB::transaction(function () use ($user, $week) {
            User::whereKey($user->id)->lockForUpdate()->firstOrFail(); // cùng khóa với TimeEntryService: không có giờ lọt vào lúc nộp
            app(TimerService::class)->stopFor($user, $week);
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
     * Nhắc Inbox một lần mỗi tuần, từ ngày, giờ người đó chọn (mặc định thứ Sáu 16:00) tới hết Chủ nhật giờ địa phương: chưa nộp,
     * chưa tắt, và tuần này có việc (đang phụ trách việc chưa xong ghi giờ được, hoặc đã ghi giờ).
     *
     * shortcut: cuối tuần mỗi phút hỏi lại người chưa được nhắc (1–4 truy vấn mỗi người); nhiều người dùng thì lọc trước bằng một câu.
     */
    public function remind(User $user): void
    {
        $now = now($user->timezone);
        $monday = $now->copy()->startOfWeek(CarbonInterface::MONDAY);
        $week = $monday->toDateString();
        if (! $user->timesheet_reminder || $user->timesheet_reminded_on === $week || $now->lt($this->dueAt($monday, $user))) {
            return;
        }
        if (! $this->tracks($user) || TimesheetSubmission::where('user_id', $user->id)->where('week', $week)->exists()
            || (Task::where('assignee_id', $user->id)->where($this->loggable($user))->where('status', '!=', Task::DONE)->doesntExist()
                && TimeEntry::where('user_id', $user->id)->where($this->shown($user))->whereBetween('spent_on', [$week, $monday->copy()->addDays(6)->toDateString()])->doesntExist())) {
            return;
        }
        DB::transaction(function () use ($user, $week) {
            // giành quyền nhắc: lần chạy chồng không có dòng nào được cập nhật
            $won = User::whereKey($user->id)->where(fn ($q) => $q->whereNull('timesheet_reminded_on')->orWhere('timesheet_reminded_on', '!=', $week))->update(['timesheet_reminded_on' => $week]);
            $won && InboxNotification::send($user->id, 'timesheet', data: ['title' => 'Timesheet', 'week' => $week, 'url' => "/timesheets?week=$week"]);
        });
    }

    /** Tới hạn nộp của tuần: ngày, giờ $user chọn ở Settings › Notifications (ISO 1–7), mặc định thứ Sáu 16:00. */
    private function dueAt(CarbonInterface $monday, ?User $user = null): CarbonInterface
    {
        return $monday->copy()->addDays(($user->timesheet_remind_day ?? self::DUE_DAY) - 1)
            ->setTimeFromTimeString(substr($user->timesheet_remind_at ?? self::DUE_AT, 0, 5));
    }

    /**
     * @param  list<array<string, mixed>>  $entries
     * @param  bool  $known  nhóm có tên (dự án còn trong, My tasks); không thì là dự án đã rời
     * @return array<string, mixed>
     */
    private function row(?Task $task, array $entries, bool $known, bool $canLog): array
    {
        return [
            'task' => $task?->id,
            'title' => $task->title ?? ($known ? 'Deleted or moved tasks' : 'Time you logged there'),
            'done' => $task?->status === Task::DONE,
            'url' => $task ? ($task->project_id ? route('projects.show', ['project' => $task->project_id, 'task' => $task->parent_id ?? $task->id]) : '/my-tasks?task='.($task->parent_id ?? $task->id)) : null,
            'can_log' => $canLog,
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
     * @return Collection<int, Task>
     */
    private function due(User $user, string $week, ?int $project = null): Collection
    {
        $from = CarbonImmutable::parse($week, $user->timezone);

        return Task::where('assignee_id', $user->id)->where($this->loggable($user))->when($project, fn ($q) => $q->where('project_id', $project))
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
