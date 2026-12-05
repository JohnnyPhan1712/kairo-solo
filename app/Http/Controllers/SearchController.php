<?php

namespace App\Http\Controllers;

use App\Models\Task;
use App\Models\User;
use App\Services\SearchService;
use App\Services\TimesheetService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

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
                // Timesheets › Add task: chỉ việc ghi giờ được (BR07.01)
                ->when($in['time'] ?? null, fn ($w) => $w->where(app(TimesheetService::class)->loggable($user)))
                ->when($in['project'], fn ($w, $p) => $p === 'my' ? $w->whereNull('project_id') : $w->where('project_id', (int) $p))
                ->with('project:id,name,archived_at,color', 'parent:id,title', 'assignee:id,name')
                ->orderByRaw("status = 'done'")->latest('id')->limit(self::LIMIT)->get()
                ->map(fn (Task $t) => SearchService::taskRow($t, $user));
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

    /** BR04.05: trang kết quả (Enter ở ô tìm kiếm, "View all results"), như trang "search results" của Asana. */
    public function results(Request $request, SearchService $search)
    {
        $day = ['nullable', 'date_format:Y-m-d', 'after:2000-01-01', 'before:2100-01-01'];
        $in = $request->validate(['q' => ['nullable', 'string', 'max:100'], 'type' => ['nullable', Rule::in(SearchService::TYPES)],
            'project' => ['nullable', 'regex:/^(my|\d+)$/'], 'assignee' => ['nullable', 'regex:/^(me|none|\d+)$/'], 'collaborator' => ['nullable', 'regex:/^(me|\d+)$/'], 'status' => ['nullable', 'in:all,open,done'],
            'due' => ['nullable', 'in:any,yesterday,today,tomorrow,last7,next7,range,none'], 'from' => $day, 'to' => [...$day, 'after_or_equal:from'],
            'title_only' => ['nullable', 'boolean'], 'sort' => ['nullable', 'in:relevance,due,modified,created']]);
        $in['type'] ??= 'tasks';
        if (($in['due'] ?? null) === 'range' && ! (isset($in['from']) && isset($in['to']))) {
            $in['due'] = 'any'; // Date range chưa đủ hai ngày: chưa lọc
        }
        $user = $request->user();
        $ids = $user->projects()->pluck('projects.id');

        return view('search.results', [
            'in' => $in,
            'data' => trim($in['q'] ?? '') === '' ? null : $search->results($user, $in),
            'projects' => $user->projects()->orderBy('projects.name')->get(['projects.id', 'projects.name']),
            // Cùng phạm vi App\Support\People::of: mình và người chung dự án
            'people' => User::where(fn ($w) => $w->whereKeyNot($user->id)->whereHas('memberships', fn ($m) => $m->whereIn('project_id', $ids)))->orderBy('name')->get(['id', 'name']),
        ]);
    }
}
