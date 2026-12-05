<?php

namespace App\Http\Controllers;

use App\Models\CalendarEvent;
use App\Models\Meeting;
use App\Models\Project;
use App\Models\ProjectMeeting;
use App\Services\MeetingRecordingService;
use App\Services\MeetingScheduleService;
use App\Services\MeetingService;
use Illuminate\Http\Request;

/** 2026-11-26, Meeting bước 7: tự ghi âm trong trình duyệt (bắt đầu, đoạn 30 giây, Ghi tiếp, Kết thúc). */
class MeetingRecordingController extends Controller
{
    public function __construct(private MeetingRecordingService $rec, private MeetingScheduleService $schedule) {}

    /** "Record" ở tab Upcoming (gắn sự kiện lịch của mình) hoặc "Record now". */
    public function store(Request $request)
    {
        $user = $request->user();
        $data = $request->validate(['calendar_event_id' => ['nullable', 'integer'], 'project_id' => ['nullable', 'integer'], 'project_meeting_id' => ['nullable', 'integer']]);
        $event = empty($data['calendar_event_id']) ? null
            : CalendarEvent::whereIn('source_id', $user->calendarSources()->select('id'))->findOrFail($data['calendar_event_id']);
        // BR11.11: Record ở Upcoming của dự án (cuộc họp của dự án); Record ở My tasks thì tự gắn dự án nếu cuộc họp thuộc dự án mình sửa được
        $planned = empty($data['project_meeting_id']) ? null : ProjectMeeting::findOrFail($data['project_meeting_id']);
        $project = $planned ? $planned->project : (empty($data['project_id']) ? $this->schedule->projectFor($user, $event) : Project::findOrFail($data['project_id']));
        $project && $this->authorize('view', $project); // người ngoài: 403, không lộ dự án qua lỗi 422
        $meeting = $this->rec->start($user, $event, $project, $planned);

        return response()->json(['url' => "/meetings/{$meeting->id}?record=1"], 201);
    }

    public function part(Request $request, Meeting $meeting)
    {
        $this->authorize('record', $meeting);

        return response()->json(['part' => $this->rec->newPart($meeting)]);
    }

    public function chunk(Request $request, Meeting $meeting)
    {
        $this->authorize('record', $meeting);
        $data = $request->validate([
            'part' => ['required', 'integer', 'min:0', 'max:100'],
            'seq' => ['required', 'integer', 'min:0', 'max:1000'],
            // Không kiểm kiểu theo nội dung: đoạn giữa của WebM không có phần đầu tệp; tệp chỉ gửi cho Gemini, không mở trên web
            'chunk' => ['required', 'file', 'max:'.MeetingRecordingService::MAX_CHUNK_KB],
        ]);

        return response()->json(['next' => $this->rec->chunk($meeting, (int) $data['part'], (int) $data['seq'], $data['chunk'])]);
    }

    public function finish(Request $request, Meeting $meeting)
    {
        $this->authorize('record', $meeting);
        $project = $meeting->project_id; // bản ghi rỗng thì meeting bị xóa: về view Meetings nơi nó thuộc
        $m = $this->rec->finish($meeting);

        return response()->json(['url' => $m ? "/meetings/{$m->id}" : MeetingService::viewUrl($project)]);
    }
}
