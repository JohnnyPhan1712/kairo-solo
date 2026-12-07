<?php

namespace App\Services;

use App\Models\InboxNotification;
use App\Models\Project;
use App\Models\ProjectMember;
use App\Models\Task;
use App\Models\TimeEntry;
use App\Models\TimesheetRow;
use App\Models\TimesheetSubmission as Sub;
use App\Models\User;
use App\Support\People;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Timesheet tuần (UC07.04, BR07.05) như Asana: lưới giờ của một người, dòng tự thêm hoặc bỏ đi (TimesheetRowService), nộp, duyệt, từ chối,
 * thu hồi. Khóa giờ ở TimeEntryService. Người duyệt là người quản trị viên chỉ định (User::timesheetReviewer, xem cả tuần); chưa có thì
 * là Chủ dự án của dự án bật Time tracking mà người đó ghi giờ được hoặc đã có giờ.
 */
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
        return $user->memberships()->whereIn('role', ProjectMember::WORKERS)
            ->whereHas('project', fn ($q) => $q->where('time_tracking', true)->whereNull('archived_at'))->pluck('project_id');
    }

    /**
     * Những người mình xem được tuần (D8): mình là người duyệt được chỉ định; hoặc họ ghi giờ được, hoặc đã có giờ ($week: giờ trong
     * tuần đó), ở dự án mình làm chủ và bật Time tracking.
     *
     * @return Collection<int, string> id => nhãn
     */
    public function people(User $viewer, ?string $week = null): Collection
    {
        $owned = $this->owned($viewer)->pluck('id');

        return collect(People::labels(User::whereKeyNot($viewer->id)->where(fn ($q) => $q
            ->whereHas('memberships', fn ($m) => $m->whereIn('project_id', $owned)->whereIn('role', ProjectMember::WORKERS))
            ->orWhere('timesheet_reviewer_id', $viewer->id)
            ->orWhereIn('id', TimeEntry::whereIn('project_id', $owned)->when($week, fn ($e) => $e->whereBetween('spent_on', self::span($week)))->select('user_id')))
            ->get(['id', 'name', 'email'])));
    }

    public function canView(User $viewer, User $person): bool
    {
        return $person->is($viewer) || $this->people($viewer)->has($person->id);
    }

    /** Có Time review: làm chủ dự án bật Time tracking, hoặc được chỉ định duyệt của ai đó. */
    public function reviews(User $viewer): bool
    {
        return $this->owned($viewer)->exists() || User::where('timesheet_reviewer_id', $viewer->id)->exists();
    }

    /**
     * Người duyệt được chỉ định (không bị khóa) của từng người: id => id người duyệt.
     *
     * @param  iterable<int>  $ids
     * @return Collection<int, int>
     */
    private function assigned(iterable $ids): Collection
    {
        return User::whereIn('id', $ids)->whereHas('timesheetReviewer')->pluck('timesheet_reviewer_id', 'id');
    }

    /**
     * Giờ của người khác mà $viewer được xem: ở dự án mình làm chủ, và cả tuần của người mình được chỉ định duyệt.
     *
     * @return \Closure(Builder<TimeEntry>): Builder<TimeEntry>
     */
    public function seen(User $viewer): \Closure
    {
        $reviewees = User::where('timesheet_reviewer_id', $viewer->id)->get(['id', 'time_tracking'])->groupBy(fn (User $u) => (int) $u->time_tracking);

        return fn (Builder $q) => $q->where(function ($w) use ($viewer, $reviewees) {
            $w->whereIn('project_id', $this->owned($viewer)->select('id'));
            foreach ($reviewees as $group) { // shown() chỉ phụ thuộc công tắc Time tracking của My tasks
                $w->orWhere(fn ($r) => $r->whereIn('user_id', $group->pluck('id'))->where($this->shown($group[0])));
            }
        });
    }

    /** $viewer chỉ biết số giờ của lần ghi (dự án mình không tham gia, việc riêng của người mình duyệt): không lộ tên việc, mô tả. */
    public static function hidden(TimeEntry $e, User $viewer): bool
    {
        return $e->user_id !== $viewer->id && ! $e->project?->roleOf($viewer);
    }

    /** Duyệt được tuần của $person: người được chỉ định; chưa chỉ định thì làm chủ dự án (bật Time tracking) người đó ghi giờ được hoặc có giờ trong tuần; gồm chính mình. */
    public function canReview(User $viewer, User $person, string $week): bool
    {
        $reviewer = $this->assigned([$person->id])->first();
        if ($reviewer) {
            return $reviewer === $viewer->id;
        }

        return $person->is($viewer) ? $this->owned($viewer)->exists() : $this->people($viewer, $week)->has($person->id);
    }

    /**
     * Một tuần của $person cho $viewer xem. Tuần của mình: mọi giờ mình đã ghi (dự án bật Time tracking, hoặc ghi qua Time tracking
     * của My tasks), dòng mình tự thêm, việc mình phụ trách tới hạn trong tuần (Prepopulate, D10) trừ dòng đã bỏ; mỗi dự án có dòng
     * General work on project; dự án đã rời không lộ tên. Tuần của người khác: chỉ giờ ở dự án mình làm chủ; người mình được chỉ định
     * duyệt thì cả tuần, dự án mình không tham gia chỉ có tên dự án và số giờ. $project: tab
     * Timesheets của dự án (My timesheet chỉ dự án đó, như Asana).
     *
     * @return array<string, mixed>
     */
    public function week(User $person, User $viewer, string $week, ?int $project = null): array
    {
        $own = $person->is($viewer);
        $days = self::days($week);
        $sub = Sub::with('reviewer:id,name', 'submitter:id,name')->where('user_id', $person->id)->where('week', $week)->first();
        $reviewable = ! $own && $this->canReview($viewer, $person, $week);
        $full = ! $own && $person->timesheet_reviewer_id === $viewer->id;
        $locked = in_array($sub?->status, $own ? Sub::LOCKS_SELF : [Sub::APPROVED], true);
        $entries = TimeEntry::where('user_id', $person->id)->whereBetween('spent_on', [$days[0], $days[6]])
            ->when($own, fn ($q) => $q->where($this->shown($person)), fn ($q) => $q->where($this->seen($viewer)))
            ->when($project, fn ($q) => $q->where('project_id', $project))
            ->with(['project', 'task.project'])->orderBy('id')->get();

        $groups = [];
        $put = function ($place, ?Project $p, string $key, ?Task $task, string $kind) use (&$groups) {
            $groups[$place] ??= ['project' => $p, 'my' => $place === 'my', 'rows' => []];
            $groups[$place]['rows'][$key] ??= ['task' => $task, 'kind' => $kind, 'entries' => []];

            return $key;
        };
        foreach ($entries as $e) {
            // dự án đã rời: không lộ tên dự án, tên việc; không có dự án: giờ ghi qua My tasks
            $hidden = self::hidden($e, $viewer);
            $place = ! $e->project_id ? 'my' : ($hidden || $e->project?->roleOf($viewer) ? $e->project_id : 0);
            $task = ! $hidden && $place !== 0 && $e->task && $e->task->project_id === $e->project_id && ($place !== 'my' || $e->task->assignee_id === $person->id) ? $e->task : null; // việc riêng đã sang người khác: không lộ tên
            $kind = $hidden ? 'hidden' : ($e->general && $place ? 'general' : ($task ? 'task' : 'gone'));
            $key = $put($place, $place ? $e->project : null, $kind === 'task' ? "t$task->id" : $kind, $task, $kind);
            $groups[$place]['rows'][$key]['entries'][] = ['id' => $e->id, 'date' => $e->spent_on->toDateString(), 'minutes' => $e->minutes,
                'billable' => $e->billable, 'description' => $hidden ? null : $e->description, 'can_update' => ! $locked && $viewer->can('update', $e)];
        }
        $removed = ['p' => [], 't' => []];
        if ($own) {
            [$removed, $projects, $tasks, $my] = $this->rows($person, $week, $project);
            foreach ($projects as $p) {
                $groups[$p->id] ??= ['project' => $p, 'my' => false, 'rows' => []];
            }
            if ($my) {
                $groups['my'] ??= ['project' => null, 'my' => true, 'rows' => []];
            }
            if ($project && ! isset($removed['p'][$project]) && $this->projectIds($person)->contains($project)) {
                $groups[$project] ??= ['project' => Project::find($project), 'my' => false, 'rows' => []]; // tab dự án: luôn có nhóm của dự án
            }
            if ($person->timesheet_prepopulate) {
                $tasks = $tasks->merge($this->due($person, $week, $project));
            }
            foreach ($tasks as $t) {
                if (! isset($removed['t'][$t->id]) && ! isset($removed['p'][$t->project_id ?? 'my'])) {
                    $put($t->project_id ?? 'my', $t->project, "t$t->id", $t, 'task');
                }
            }
        }

        return [
            'user' => ['id' => $person->id, 'name' => $person->name],
            'own' => $own,
            'week' => $week,
            'days' => $days,
            'today' => now($person->timezone)->toDateString(),
            'locked' => $locked,
            'reviewable' => $reviewable,
            'full' => $full,
            'elsewhere' => $reviewable && ! $full && $this->elsewhere($viewer, [$person->id], $week)->isNotEmpty(),
            'prepopulate' => $own ? $person->timesheet_prepopulate : null,
        ] + self::state($sub, $own || ($this->assigned(collect([$person->id]))[$person->id] ?? $viewer->id) === $viewer->id) + [
            'projects' => self::sorted(array_map(fn (array $g) => $this->group($g, $viewer, $own && ! $locked, $own && ! $locked), array_values($groups)), 'id', 'name'),
        ];
    }

    /**
     * Một nhóm của lưới: dự án (kèm dòng General work on project), My tasks, hoặc dự án đã rời.
     *
     * @param  array{project: ?Project, my: bool, rows: array<string, array{task: ?Task, kind: string, entries: list<array<string, mixed>>}>}  $g
     * @return array<string, mixed>
     */
    private function group(array $g, User $viewer, bool $open, bool $editable): array
    {
        $p = $g['project'];
        if ($p && $p->time_tracking && ! isset($g['rows']['hidden'])) {
            $g['rows']['general'] ??= ['task' => null, 'kind' => 'general', 'entries' => []];
        }
        $known = $p || $g['my'];
        $rows = array_map(fn (array $r) => $this->row($r, $p, $known, $viewer, $open, $editable), array_values($g['rows']));
        usort($rows, fn ($a, $b) => [$a['kind'] !== 'general', $a['kind'] === 'gone', mb_strtolower($a['title'])] <=> [$b['kind'] !== 'general', $b['kind'] === 'gone', mb_strtolower($b['title'])]);

        return [
            'id' => $p->id ?? ($g['my'] ? 'my' : null),
            'name' => $g['my'] ? 'My tasks' : $p->name ?? 'Projects you left',
            'route' => $p?->getAttribute('route_color'),
            'url' => isset($g['rows']['hidden']) ? null : ($p ? route('projects.show', $p) : ($g['my'] ? '/my-tasks' : null)),
            'removable' => $editable && $known && ! array_filter($rows, fn ($r) => $r['entries']),
            'rows' => $rows,
        ];
    }

    /**
     * @param  array{task: ?Task, kind: string, entries: list<array<string, mixed>>}  $r
     * @return array<string, mixed>
     */
    private function row(array $r, ?Project $p, bool $known, User $viewer, bool $open, bool $editable): array
    {
        $task = $r['task'];

        return [
            'task' => $task?->id,
            'kind' => $r['kind'],
            'title' => match ($r['kind']) {
                'general' => 'General work on project',
                'task' => $task->title,
                'hidden' => $p ? 'Time on this project' : 'Time on personal tasks',
                default => $known ? 'Deleted or moved tasks' : 'Time you logged there',
            },
            'done' => $task?->status === Task::DONE,
            'milestone' => (bool) $task?->is_milestone,
            'url' => $task ? ($task->project_id ? route('projects.show', ['project' => $task->project_id, 'task' => $task->parent_id ?? $task->id]) : '/my-tasks?task='.($task->parent_id ?? $task->id)) : null,
            'can_log' => $open && match ($r['kind']) {
                'general' => $viewer->can('createGeneral', [TimeEntry::class, $p]),
                'task' => $viewer->can('create', [TimeEntry::class, $task]),
                default => false,
            },
            'removable' => $editable && $r['kind'] === 'task' && ! $r['entries'],
            'entries' => $r['entries'],
        ];
    }

    /**
     * Dòng tự thêm hoặc đã bỏ của tuần: [đã bỏ (p: dự án hoặc 'my', t: việc), dự án tự thêm, việc tự thêm, đã thêm My tasks].
     *
     * @return array{array<string, array<int|string, true>>, Collection<int, Project>, Collection<int, Task>, bool}
     */
    private function rows(User $person, string $week, ?int $project): array
    {
        $rows = TimesheetRow::where('user_id', $person->id)->where('week', $week)->when($project, fn ($q) => $q->where('project_id', $project))->get();
        $removed = ['p' => [], 't' => []];
        foreach ($rows->where('removed', true) as $r) {
            $r->task_id ? $removed['t'][$r->task_id] = true : $removed['p'][$r->project_id ?? 'my'] = true;
        }
        $added = $rows->where('removed', false);
        $loggable = $this->projectIds($person);
        $projects = Project::whereIn('id', $added->whereNull('task_id')->pluck('project_id')->filter())->whereIn('id', $loggable)->get();
        $my = $person->time_tracking && $added->whereNull('task_id')->whereNull('project_id')->isNotEmpty();
        $tasks = Task::whereIn('id', $added->pluck('task_id')->filter())->where($this->loggable($person))->with('project')->get();

        return [$removed, $projects, $tasks, $my];
    }

    /**
     * Người có giờ trong tuần ở dự án $viewer không làm chủ (chỉ báo có, không lộ dự án, số giờ; giờ việc riêng thì không báo): duyệt
     * là khóa cả phần đó (D8).
     *
     * @param  list<int>  $ids
     * @return Collection<int, int>
     */
    private function elsewhere(User $viewer, array $ids, string $week): Collection
    {
        return TimeEntry::whereIn('user_id', $ids)->whereBetween('spent_on', self::span($week))
            ->whereNotNull('project_id')->whereNotIn('project_id', $this->owned($viewer)->select('id'))->distinct()->pluck('user_id');
    }

    /** @return array{string, string} thứ Hai, Chủ nhật */
    private static function span(string $week): array
    {
        return [$week, CarbonImmutable::parse($week)->addDays(6)->toDateString()];
    }

    /** @return list<string> */
    public static function days(string $week): array
    {
        return array_map(fn (int $i) => CarbonImmutable::parse($week)->addDays($i)->toDateString(), range(0, 6));
    }

    /**
     * Trạng thái tuần cho trang: null là Not submitted (Draft).
     *
     * @return array<string, mixed>
     */
    private static function state(?Sub $sub, bool $notes = true): array
    {
        return [
            'status' => $sub?->status,
            'submitted_at' => $sub?->submitted_at->toIso8601String(),
            'note' => $notes ? $sub?->note : null, // người nộp và người duyệt; Chủ dự án chỉ xem giờ thì không
            'submitted_by' => $sub && $sub->submitted_by !== $sub->user_id ? $sub->submitter?->name : null,
            'reviewed_by' => $sub?->reviewer?->name,
            'reviewed_at' => $sub?->reviewed_at?->toIso8601String(),
            'review_note' => $notes ? $sub?->review_note : null,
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
        $editable = $user->time_tracking ? $user->memberships()->whereIn('role', ProjectMember::WORKERS)
            ->whereHas('project', fn ($q) => $q->whereNull('archived_at'))->pluck('project_id') : collect();

        return fn (Builder $q) => $q->where(fn ($w) => $w->whereIn('project_id', $projects)
            ->when($user->time_tracking, fn ($o) => $o->orWhere(fn ($m) => $m->where('assignee_id', $user->id)
                ->where(fn ($p) => $p->whereNull('project_id')->orWhereIn('project_id', $editable)))));
    }

    /**
     * Time review (như Asana): mỗi người mình xem được một thẻ (gồm chính mình khi làm chủ): giờ mình xem được (seen), theo dự án ×
     * ngày, Billable, trạng thái tuần. Người đã có người duyệt khác: thẻ chỉ xem (can_review false).
     *
     * @return list<array<string, mixed>>
     */
    public function review(User $viewer, string $week): array
    {
        $people = $this->people($viewer, $week);
        if ($this->owned($viewer)->exists()) {
            $people->put($viewer->id, $viewer->name);
        }
        $days = self::days($week);
        $entries = TimeEntry::whereIn('user_id', $people->keys())->whereBetween('spent_on', [$days[0], $days[6]])
            ->where(fn ($q) => $q->where(fn ($o) => $o->where('user_id', $viewer->id)->whereIn('project_id', $this->owned($viewer)->select('id')))
                ->orWhere(fn ($o) => $o->where('user_id', '!=', $viewer->id)->where($this->seen($viewer))))
            ->with('project')->get()->groupBy('user_id');
        $assigned = $this->assigned($people->keys());
        $subs = Sub::where('week', $week)->whereIn('user_id', $people->keys())->with('reviewer:id,name', 'submitter:id,name')->get()->keyBy('user_id');
        $elsewhere = $this->elsewhere($viewer, $people->keys()->all(), $week);

        return $people->map(fn (string $name, int $id) => [
            'id' => $id,
            'name' => $name,
            'me' => $id === $viewer->id,
            'can_review' => ($assigned[$id] ?? $viewer->id) === $viewer->id,
            'elsewhere' => $id !== $viewer->id && ! isset($assigned[$id]) && $elsewhere->contains($id),
        ] + self::state($subs[$id] ?? null, $id === $viewer->id || ($assigned[$id] ?? $viewer->id) === $viewer->id) + [
            'projects' => self::sorted(($entries[$id] ?? collect())->groupBy('project_id')->map(fn (Collection $es) => [
                'id' => $es[0]->project_id ?? 'my',
                'name' => $es[0]->project->name ?? 'My tasks',
                'route' => $es[0]->project?->getAttribute('route_color'),
                'url' => $es[0]->project?->roleOf($viewer) ? route('projects.show', $es[0]->project) : null,
                'days' => array_map(fn (string $d) => (int) $es->filter(fn (TimeEntry $e) => $e->spent_on->toDateString() === $d)->sum('minutes'), $days),
                'billable' => (int) $es->where('billable', true)->sum('minutes'),
            ])->values()->all(), 'id', 'name'),
        ])->sortBy(fn (array $p) => mb_strtolower($p['name']))->values()->all();
    }

    /** Nộp tuần (của mình, hoặc Submit on behalf của người duyệt); tuần đã duyệt thì không. */
    public function submit(User $user, string $week, ?string $note = null, ?User $by = null): void
    {
        if ($week > Sub::monday(now($user->timezone)->toDateString())) {
            throw ValidationException::withMessages(['week' => 'A future week cannot be submitted.']);
        }
        $done = DB::transaction(function () use ($user, $week, $note, $by) {
            User::whereKey($user->id)->lockForUpdate()->firstOrFail(); // cùng khóa với TimeEntryService: không có giờ lọt vào lúc nộp
            $sub = Sub::where('user_id', $user->id)->where('week', $week)->lockForUpdate()->first();
            if ($sub && $sub->status !== Sub::REJECTED) {
                if ($by) {
                    throw ValidationException::withMessages(['status' => 'This timesheet changed. Reload to see its status.']);
                }

                return false; // đã nộp hoặc đã duyệt: bấm hai lần không đổi gì
            }
            app(TimerService::class)->stopFor($user, $week);
            Sub::updateOrCreate(['user_id' => $user->id, 'week' => $week], ['status' => Sub::SUBMITTED, 'note' => trim((string) $note) ?: null,
                'submitted_by' => ($by ?? $user)->id, 'submitted_at' => now(), 'reviewed_by' => null, 'reviewed_at' => null, 'review_note' => null]);

            return true;
        });
        if ($done) {
            $actor = $by ?? $user;
            foreach ($this->reviewers($user, $week) as $id) {
                InboxNotification::send($id, 'timesheet_status', actorId: $actor->id, data: $this->notice($user, $week, Sub::SUBMITTED, $actor, $note));
            }
            $by && InboxNotification::send($user->id, 'timesheet_status', actorId: $by->id, data: $this->notice($user, $week, 'submitted_for', $by));
        }
    }

    /** Recall submission: chỉ khi đang In review; đã duyệt thì người duyệt mới thu hồi được. */
    public function recall(User $user, string $week): void
    {
        $sub = Sub::where('user_id', $user->id)->where('week', $week);
        // một câu lệnh: người duyệt vừa duyệt xong thì không xóa nhầm
        if (! (clone $sub)->where('status', Sub::SUBMITTED)->delete() && $sub->where('status', Sub::APPROVED)->exists()) {
            throw ValidationException::withMessages(['week' => 'An approved timesheet cannot be recalled. Its reviewer can recall the approval.']);
        }
        app(SyncService::class)->touchTimesheetReviewers($user->id);
    }

    /**
     * Người duyệt: approve, reject (In review), recall (thu hồi Approved hoặc Rejected về In review), hoặc submit hộ (Not submitted,
     * Rejected). Báo Inbox cho người nộp.
     */
    public function decide(User $viewer, User $person, string $week, string $action, ?string $note = null): void
    {
        if (! $this->canReview($viewer, $person, $week)) {
            abort(403);
        }
        if ($action === 'submit') {
            $this->submit($person, $week, $note, $viewer);

            return;
        }
        DB::transaction(function () use ($viewer, $person, $week, $action, $note) {
            User::whereKey($person->id)->lockForUpdate()->firstOrFail(); // cùng khóa với submit, TimeEntryService
            $sub = Sub::where('user_id', $person->id)->where('week', $week)->lockForUpdate()->first();
            $from = $action === 'recall' ? [Sub::APPROVED, Sub::REJECTED] : [Sub::SUBMITTED];
            if (! in_array($sub?->status, $from, true)) {
                throw ValidationException::withMessages(['status' => 'This timesheet changed. Reload to see its status.']);
            }
            if ($action === 'recall') {
                app(TimerService::class)->stopFor($person, $week); // Rejected về In review lại khóa: đồng hồ đang chạy lưu trước
            }
            $sub->update($action === 'recall' ? ['status' => Sub::SUBMITTED, 'reviewed_by' => null, 'reviewed_at' => null, 'review_note' => null]
                : ['status' => $action === 'approve' ? Sub::APPROVED : Sub::REJECTED, 'reviewed_by' => $viewer->id, 'reviewed_at' => now(), 'review_note' => trim((string) $note) ?: null]);
        });
        InboxNotification::send($person->id, 'timesheet_status', actorId: $viewer->id,
            data: $this->notice($person, $week, ['approve' => Sub::APPROVED, 'reject' => Sub::REJECTED, 'recall' => 'recalled'][$action], $viewer, $note));
    }

    /** @return array<string, mixed> */
    private function notice(User $person, string $week, string $status, User $actor, ?string $note = null): array
    {
        $mine = $status !== Sub::SUBMITTED; // người nộp nhận: mở tuần của mình; người duyệt nhận: mở tuần của người nộp

        return ['title' => 'Timesheet', 'week' => $week, 'status' => $status, 'person' => $person->name, 'excerpt' => trim((string) $note) ?: null,
            'url' => '/timesheets?week='.$week.($mine ? '' : '&user='.$person->id)];
    }

    /**
     * Người duyệt được chỉ định của $user; chưa có thì Chủ dự án duyệt được tuần đó (trừ chính người đó), như canReview.
     *
     * @return Collection<int, int>
     */
    public function reviewers(User $user, string $week): Collection
    {
        $assigned = $this->assigned([$user->id])->values();
        if ($assigned->isNotEmpty()) {
            return $assigned;
        }
        $projects = Project::where('time_tracking', true)->where(fn ($q) => $q
            ->whereHas('members', fn ($m) => $m->where('user_id', $user->id)->whereIn('role', ProjectMember::WORKERS))
            ->orWhereIn('id', TimeEntry::where('user_id', $user->id)->whereBetween('spent_on', self::span($week))->whereNotNull('project_id')->select('project_id')))->pluck('id');

        return ProjectMember::whereIn('project_id', $projects)->where('role', ProjectMember::OWNER)->where('user_id', '!=', $user->id)
            ->distinct()->pluck('user_id');
    }

    /**
     * Cột Timesheet của Dashboard (chỉ Chủ dự án): tuần gần nhất đã tới hạn nộp và trạng thái của từng người trong $userIds.
     *
     * @param  Collection<int, int|string>  $userIds
     * @return array{week: string, people: array<int, int|string>, status: object} status: id => trạng thái
     */
    public function status(Collection $userIds, User $viewer): array
    {
        $now = now($viewer->timezone);
        $monday = $now->copy()->startOfWeek(CarbonInterface::MONDAY);
        $week = ($now->gte($this->dueAt($monday)) ? $monday : $monday->subWeek())->toDateString();

        return ['week' => $week, 'people' => $userIds->values()->all(),
            'status' => (object) Sub::where('week', $week)->whereIn('user_id', $userIds)->pluck('status', 'user_id')->all()];
    }

    /**
     * Nhắc Inbox một lần mỗi tuần, từ ngày, giờ người đó chọn (mặc định thứ Sáu 16:00) tới hết Chủ nhật giờ địa phương: chưa nộp (hoặc
     * bị từ chối), chưa tắt, và tuần này có việc (đang phụ trách việc chưa xong ghi giờ được, hoặc đã ghi giờ).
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
        if (! $this->tracks($user) || Sub::where('user_id', $user->id)->where('week', $week)->whereIn('status', Sub::LOCKS_SELF)->exists()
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
    public function owned(User $viewer): Builder
    {
        return Project::where('time_tracking', true)->whereHas('members', fn ($q) => $q->where('user_id', $viewer->id)->where('role', ProjectMember::OWNER));
    }
}
