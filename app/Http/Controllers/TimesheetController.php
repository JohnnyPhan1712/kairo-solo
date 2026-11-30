<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Models\TimesheetSubmission;
use App\Models\User;
use App\Services\TimesheetRowService;
use App\Services\TimesheetService;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;

/** Timesheet tuần (UC07.04, BR07.05). {week} là một ngày bất kỳ của tuần. */
class TimesheetController extends Controller
{
    public function __construct(private TimesheetService $timesheets) {}

    /** Trang: tuần, người lấy từ URL; số liệu tải riêng (show). */
    public function index(Request $request)
    {
        $me = $request->user();
        $today = now($me->timezone)->toDateString();
        $week = $request->query('week');

        return view('timesheets.index', ['config' => [
            'week' => is_string($week) && CarbonImmutable::hasFormat($week, 'Y-m-d') ? $week : $today,
            'user' => $request->integer('user') ?: $me->id,
            'me' => $me->id,
            'today' => $today,
            'tracks' => $this->timesheets->tracks($me),
            'people' => (object) $this->timesheets->people($me)->all(),
            'reviewer' => $this->timesheets->reviews($me), // Time review, Export submitters' time entries
            // + Add project: dự án ghi giờ được (D9), My tasks khi bật Time tracking của My tasks
            'loggable' => collect($me->time_tracking ? [['id' => 'my', 'name' => 'My tasks', 'route' => null]] : [])->concat(
                Project::whereIn('id', $this->timesheets->projectIds($me))->orderBy('name')->get(['id', 'name', 'color'])
                    ->map(fn (Project $p) => ['id' => $p->id, 'name' => $p->name, 'route' => $p->getAttribute('route_color')])),
        ]]);
    }

    /** Tuần của mình, hoặc của người mình duyệt, người trong dự án mình làm chủ (?user=); ?project=: tab Timesheets của dự án (chỉ tuần của mình). */
    public function show(Request $request, string $week)
    {
        $viewer = $request->user();
        $in = $request->validate(['user' => ['sometimes', 'integer'], 'project' => ['sometimes', 'integer']]);
        $person = User::find($in['user'] ?? $viewer->id);
        abort_unless($person && $this->timesheets->canView($viewer, $person), 403); // người không có thật cũng 403
        if (isset($in['project'])) {
            $project = Project::find($in['project']);
            abort_unless($person->is($viewer) && $project && $viewer->can('view', $project), 403);
        }

        return response()->json($this->timesheets->week($person, $viewer, self::monday($week), $in['project'] ?? null));
    }

    /** Time review: thẻ từng người mình duyệt, người trong dự án mình làm chủ. */
    public function review(Request $request, string $week)
    {
        return response()->json(['week' => $week = self::monday($week), 'people' => $this->timesheets->review($request->user(), $week)]);
    }

    /** Nộp tuần của mình, kèm ghi chú cho người duyệt (như Asana). */
    public function submit(Request $request, string $week)
    {
        $in = $request->validate(['note' => ['nullable', 'string', 'max:2000']]);
        $this->timesheets->submit($request->user(), $week = self::monday($week), $in['note'] ?? null);

        return $this->fresh($request, $week);
    }

    public function recall(Request $request, string $week)
    {
        $this->timesheets->recall($request->user(), $week = self::monday($week));

        return $this->fresh($request, $week);
    }

    /** Người duyệt: approve, reject, recall (thu hồi duyệt hoặc từ chối), submit (nộp hộ). */
    public function decide(Request $request, string $week)
    {
        $in = $request->validate(['user' => ['required', 'integer'], 'action' => ['required', 'in:approve,reject,recall,submit'],
            'note' => ['nullable', 'string', 'max:2000']]);
        $person = User::whereKey($in['user'])->firstOr(fn () => abort(403));
        $this->timesheets->decide($request->user(), $person, $week = self::monday($week), $in['action'], $in['note'] ?? null);

        return response()->json(['week' => $week, 'people' => $this->timesheets->review($request->user(), $week)]);
    }

    /** Add project, Add task (POST), Remove from timesheet (DELETE): {project: id|'my', task?}. */
    public function rows(Request $request, string $week, TimesheetRowService $rows)
    {
        $in = $request->validate(['project' => ['required', 'regex:/^(my|\d+)$/'], 'task' => ['nullable', 'integer']]);
        $project = $in['project'] === 'my' ? 'my' : (int) $in['project'];
        $request->isMethod('delete') ? $rows->remove($request->user(), $week = self::monday($week), $project, $in['task'] ?? null)
            : $rows->add($request->user(), $week = self::monday($week), $project, $in['task'] ?? null);

        return $this->fresh($request, $week);
    }

    /** Copy tasks (từ tuần trước), Clear timesheet. */
    public function bulk(Request $request, string $week, string $action, TimesheetRowService $rows)
    {
        $project = $this->scope($request);
        $rows->{$action}($request->user(), $week = self::monday($week), $project);

        return $this->fresh($request, $week);
    }

    /** Timesheets settings: Prepopulate (tự thêm việc mình phụ trách tới hạn trong tuần). */
    public function settings(Request $request)
    {
        $in = $request->validate(['prepopulate' => ['required', 'boolean']]);
        $request->user()->update(['timesheet_prepopulate' => $in['prepopulate']]);

        return response()->noContent();
    }

    public function export(Request $request, TimesheetRowService $rows)
    {
        $in = $request->validate(['scope' => ['required', 'in:mine,reviews'], 'from' => ['required', 'date_format:Y-m-d'],
            'to' => ['required', 'date_format:Y-m-d', 'after_or_equal:from']]);
        [$file, $lines] = $rows->export($request->user(), $in['scope'], $in['from'], $in['to']);

        return response()->streamDownload(function () use ($lines) {
            foreach ($lines as $line) {
                echo $line;
            }
        }, $file, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /** Tuần mới của mình sau khi đổi; ?project=: tab Timesheets của dự án. */
    private function fresh(Request $request, string $week)
    {
        return response()->json($this->timesheets->week($request->user(), $request->user(), $week, $this->scope($request)));
    }

    /** ?project= của tab Timesheets: dự án mình xem được. */
    private function scope(Request $request): ?int
    {
        $id = (int) $request->query('project') ?: null; // chỉ ?project= của URL: thân của /rows cũng có project
        abort_if($id && (! ($project = Project::find($id)) || ! $request->user()->can('view', $project)), 403);

        return $id;
    }

    private static function monday(string $week): string
    {
        abort_unless(CarbonImmutable::hasFormat($week, 'Y-m-d') && $week >= '2000-01-03' && $week < '2100', 404);

        return TimesheetSubmission::monday($week);
    }
}
