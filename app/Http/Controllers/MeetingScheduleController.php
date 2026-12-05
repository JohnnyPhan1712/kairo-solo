<?php

namespace App\Http\Controllers;

use App\Models\CalendarEvent;
use App\Models\Project;
use App\Models\ProjectMeeting;
use App\Services\MeetingScheduleService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/** 2026-12-02, lên lịch họp cho dự án (BR11.11): Schedule meeting, Add to project, bỏ khỏi dự án. */
class MeetingScheduleController extends Controller
{
    public function __construct(private MeetingScheduleService $schedule) {}

    /** Schedule meeting ở view Meetings của dự án. */
    public function store(Request $request)
    {
        $data = $this->input($request, true);
        $user = $request->user();
        $project = Project::findOrFail($data['project_id']);
        $this->authorize('view', $project); // người ngoài: 403, không lộ dự án qua lỗi 422
        $pm = $this->schedule->schedule($user, $project, $this->meeting($data, $user->timezone));

        return response()->json(['upcoming' => $this->schedule->present(collect([$pm->load('user:id,name')]), $project, $user)[0]], 201);
    }

    /** Edit (người lên lịch): sửa sự kiện Google, Google báo khách mời. */
    public function update(Request $request, ProjectMeeting $projectMeeting)
    {
        abort_if($projectMeeting->project === null, 404);
        $this->authorize('view', $projectMeeting->project);
        $user = $request->user();
        $pm = $this->schedule->update($user, $projectMeeting, $this->meeting($this->input($request, false), $user->timezone));

        return response()->json(['upcoming' => $this->schedule->present(collect([$pm->load('user:id,name')]), $pm->project, $user)[0]]);
    }

    /** Cancel meeting (người lên lịch): xóa sự kiện Google, Google báo hủy cho khách mời. */
    public function cancel(Request $request, ProjectMeeting $projectMeeting)
    {
        abort_if($projectMeeting->project === null, 404);
        $this->authorize('view', $projectMeeting->project);
        $this->schedule->cancel($request->user(), $projectMeeting);

        return response()->noContent();
    }

    private function input(Request $request, bool $withProject): array
    {
        return $request->validate(($withProject ? ['project_id' => ['required', 'integer']] : []) + [
            'title' => ['required', 'string', 'max:255'],
            'date' => ['required', 'date_format:Y-m-d', 'after:2000-01-01', 'before:2100-01-01'],
            'start' => ['required', 'date_format:H:i'],
            'end' => ['required', 'date_format:H:i'],
            'guests' => ['array', 'max:200'],
            'guests.*' => ['integer'],
            'meet' => ['boolean'],
            'agenda' => ['nullable', 'string', 'max:'.MeetingScheduleService::MAX_AGENDA],
        ]);
    }

    /** Dữ liệu hộp Schedule thành giờ theo múi giờ người lên lịch. */
    private function meeting(array $data, ?string $tz): array
    {
        $tz = $tz ?: config('app.timezone');

        return [
            'title' => trim($data['title']),
            'start' => Carbon::createFromFormat('Y-m-d H:i', $data['date'].' '.$data['start'], $tz),
            'end' => Carbon::createFromFormat('Y-m-d H:i', $data['date'].' '.$data['end'], $tz),
            'guests' => array_map('intval', $data['guests'] ?? []),
            'meet' => (bool) ($data['meet'] ?? true),
            'agenda' => isset($data['agenda']) ? trim($data['agenda']) : null,
        ];
    }

    /** Add to project ở Upcoming của My tasks: sự kiện trong lịch của chính mình. */
    public function attach(Request $request)
    {
        $data = $request->validate(['calendar_event_id' => ['required', 'integer'], 'project_id' => ['required', 'integer']]);
        $user = $request->user();
        $event = CalendarEvent::whereIn('source_id', $user->calendarSources()->select('id'))->findOrFail($data['calendar_event_id']);
        $project = Project::findOrFail($data['project_id']);
        $this->authorize('view', $project);
        $this->schedule->attach($user, $event, $project);

        return response()->json(['project' => ['id' => $project->id, 'name' => $project->name]]);
    }

    /** ✕ ở Upcoming của dự án: thôi hiện ở dự án, sự kiện trên Google Calendar giữ nguyên. */
    public function destroy(Request $request, ProjectMeeting $projectMeeting)
    {
        abort_if($projectMeeting->project === null, 404);
        $this->authorize('view', $projectMeeting->project);
        $this->schedule->detach($request->user(), $projectMeeting);

        return response()->noContent();
    }
}
