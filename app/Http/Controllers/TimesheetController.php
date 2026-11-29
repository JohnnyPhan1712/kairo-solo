<?php

namespace App\Http\Controllers;

use App\Models\TimesheetSubmission;
use App\Models\User;
use App\Services\TimesheetService;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;

/** Timesheet tuần (UC70, BR108). {week} là một ngày bất kỳ của tuần. */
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
            'projects' => $this->timesheets->projectIds($me)->all(),
            'people' => (object) $this->timesheets->people($me)->all(),
        ]]);
    }

    /** Tuần của mình, hoặc của người trong dự án mình làm chủ (?user=). */
    public function show(Request $request, string $week)
    {
        $viewer = $request->user();
        $id = $request->validate(['user' => ['sometimes', 'integer']])['user'] ?? $viewer->id;
        $person = User::find($id);
        abort_unless($person && $this->timesheets->canView($viewer, $person), 403); // người không có thật cũng 403

        return response()->json($this->timesheets->week($person, $viewer, self::monday($week)));
    }

    public function submit(Request $request, string $week)
    {
        $this->timesheets->submit($request->user(), $week = self::monday($week));

        return response()->json($this->timesheets->week($request->user(), $request->user(), $week));
    }

    public function recall(Request $request, string $week)
    {
        $this->timesheets->recall($request->user(), $week = self::monday($week));

        return response()->json($this->timesheets->week($request->user(), $request->user(), $week));
    }

    private static function monday(string $week): string
    {
        abort_unless(CarbonImmutable::hasFormat($week, 'Y-m-d') && $week >= '2000-01-03' && $week < '2100', 404);

        return TimesheetSubmission::monday($week);
    }
}
