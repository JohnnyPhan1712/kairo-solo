<?php

namespace App\Http\Controllers;

use App\Models\Task;
use App\Models\User;
use App\Services\TimesheetService;
use App\Support\TaskDates;
use Illuminate\Http\Request;

/** Ô tìm kiếm trên thanh trên: việc, dự án, người của người dùng. Đợt 26: tham số type, assignee; mỗi loại tối đa 20.
 * Lọc từ 1 ký tự; q rỗng kèm type thì liệt kê cả loại đó (việc: việc chưa xong giao cho mình). */
class SearchController extends Controller
{
    const LIMIT = 20; // giao diện hiện 5 dòng, "Show more" mở tới 20

    public function __invoke(Request $request)
    {
        $in = $request->validate(['q' => ['nullable', 'string', 'max:100'], 'type' => ['nullable', 'in:tasks,projects,people'], 'assignee' => ['nullable', 'integer'], 'time' => ['nullable', 'boolean'],
            'project' => ['nullable', 'regex:/^(my|\d+)$/']]); // project: Timesheets › Add task của một nhóm (my: My tasks)
        $q = trim($in['q'] ?? '');
        $type = $in['type'] ?? null;
        $assignee = $in['assignee'] ?? null; // việc của một người (thay cho q)
        $in['project'] = ($in['time'] ?? null) ? $in['project'] ?? null : null;
        $user = $request->user();
        if (! $assignee && $q === '' && ! $type) {
            return response()->json(['tasks' => [], 'projects' => [], 'people' => []]);
        }
        $like = '%'.addcslashes($q, '\\%_').'%'; // thoát \ % _ để chúng khớp đúng ký tự
        $want = fn (string $k) => ! $type || $type === $k;

        $tasks = collect();
        if ($want('tasks')) {
            $tasks = Task::visibleTo($user)
                ->when($assignee,
                    // việc của người khác chỉ lấy trong dự án mình là thành viên
                    fn ($w) => $w->where('assignee_id', $assignee)->whereNotNull('project_id'),
                    fn ($w) => $q === ''
                        ? $w->when(! $in['project'], fn ($m) => $m->where('assignee_id', $user->id))->where('status', '!=', Task::DONE)
                        : $w->where('title', 'like', $like))
                // Timesheets › Add task: chỉ việc ghi giờ được (BR105)
                ->when($in['time'] ?? null, fn ($w) => $w->where(app(TimesheetService::class)->loggable($user)))
                ->when($in['project'], fn ($w, $p) => $p === 'my' ? $w->whereNull('project_id') : $w->where('project_id', (int) $p))
                ->with('project:id,name,archived_at,color', 'parent:id,title', 'assignee:id,name')
                ->orderByRaw("status = 'done'")->latest('id')->limit(self::LIMIT)->get()
                ->map(function (Task $t) use ($user) {
                    // Việc con mở panel của việc cha
                    $top = ['task' => $t->parent_id ?? $t->id];

                    return [
                        'id' => $t->id,
                        'title' => $t->title,
                        'place' => $t->project?->name ?? 'My tasks',
                        'project' => $t->project_id, // ô chọn việc cha (2026-11-19) so nơi của hai việc
                        'milestone' => (bool) $t->is_milestone,
                        'parent' => $t->parent?->title,
                        'done' => $t->status === Task::DONE,
                        'archived' => (bool) $t->project?->archived_at,
                        'assignee' => $t->assignee?->name,
                        'due' => TaskDates::formatDue($t->due_at, $user->timezone) ?: null,
                        'route' => $t->project ? $t->project->route_color : null,
                        'url' => $t->project_id ? route('projects.show', ['project' => $t->project_id] + $top) : route('my-tasks', $top),
                    ];
                });
        }

        $projects = collect();
        if ($want('projects') && ! $assignee) {
            $projects = $user->projects()->where('projects.name', 'like', $like)
                ->orderByRaw('projects.archived_at IS NOT NULL')->orderBy('projects.name')->limit(self::LIMIT)->get(['projects.id', 'projects.name', 'projects.archived_at', 'projects.color'])
                ->map(fn ($p) => ['id' => $p->id, 'name' => $p->name, 'archived' => (bool) $p->archived_at, 'route' => $p->route_color, 'url' => route('projects.show', $p)]);
        }

        $people = collect();
        if ($want('people') && ! $assignee) {
            // Cùng phạm vi App\Support\People::of: mình và người chung dự án
            $ids = $user->projects()->pluck('projects.id');
            $people = User::query()
                ->where(fn ($w) => $w->whereKey($user->id)->orWhereHas('memberships', fn ($m) => $m->whereIn('project_id', $ids)))
                ->where(fn ($w) => $w->where('name', 'like', $like)->orWhere('email', 'like', $like))
                ->orderBy('name')->limit(self::LIMIT)->get(['id', 'name', 'email'])
                ->map(fn (User $p) => ['id' => $p->id, 'name' => $p->name, 'email' => $p->email]);
        }

        return response()->json(['tasks' => $tasks, 'projects' => $projects, 'people' => $people]);
    }
}
