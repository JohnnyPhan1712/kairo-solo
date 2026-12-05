<?php

namespace App\Http\Controllers;

use App\Jobs\ProcessMeeting;
use App\Models\GoogleConnection;
use App\Models\Meeting;
use App\Models\Project;
use App\Models\User;
use App\Services\MeetingAiService;
use App\Services\MeetingScheduleService;
use App\Services\MeetingService;
use App\Services\ProjectService;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/** 2026-11-26, trang Meetings (như Asana AI Meetings): tab Upcoming / Past meetings, trang một meeting. */
class MeetingController extends Controller
{
    public function __construct(private MeetingService $meetings) {}

    /**
     * Dữ liệu của view Meetings (2026-11-26: thay trang Meetings ở thanh bên): ?project=id là view của dự án đó, không có là của
     * My tasks (thêm tab Upcoming). Mở thẳng /meetings trên trình duyệt thì sang view Meetings của My tasks.
     */
    public function index(Request $request, MeetingScheduleService $schedule)
    {
        if (! $request->wantsJson()) {
            return redirect('/my-tasks?view=meetings');
        }
        $user = $request->user();
        $project = $request->filled('project') ? Project::findOrFail((int) $request->query('project')) : null;
        $project && $this->authorize('view', $project);
        $google = GoogleConnection::where('user_id', $user->id)->first();
        // Record now, Add meeting: ở My tasks luôn được; ở dự án cần quyền sửa (Viewer, dự án lưu trữ thì không)
        $canEdit = ! $project || $project->isEditableBy($user);

        return response()->json([
            'meetings' => $this->meetings->presentRows($this->meetings->visibleTo($user, $project), $user),
            // BR11.11: dự án có Upcoming riêng (cuộc họp đã lên lịch, gắn vào); My tasks kèm nhãn dự án của từng cuộc họp
            'upcoming' => $project ? $schedule->present($schedule->upcoming($project), $project, $user) : $this->myUpcoming($user, $schedule),
            'canSchedule' => (bool) $project && $canEdit && MeetingScheduleService::canSchedule($google),
            // hộp Schedule meeting: khách mời là thành viên dự án (trừ mình, người tổ chức)
            'members' => $project && $canEdit ? $project->members()->where('user_id', '!=', $user->id)->with('user:id,name')->get()
                ->filter->user->map(fn ($m) => ['id' => $m->user_id, 'name' => $m->user->name, 'role' => ucfirst($m->role)])->sortBy('name')->values() : [],
            'google' => $google ? ['email' => $google->email, 'reconnect' => (bool) $google->needs_reconnect] : null,
            'canRecord' => $canEdit,
            // Menu ⋯ "Move to project": dự án mình sửa được
            'choices' => collect(app(ProjectService::class)->createChoices($user))->map(fn ($p) => ['id' => $p['id'], 'name' => $p['name']])->values(),
            // Add meeting (dự án, như "Add meeting recap" của Asana): meeting cá nhân của mình đã ghi xong
            'mine' => $project && $canEdit ? $this->meetings->presentRows(Meeting::where('user_id', $user->id)->whereNull('project_id')
                ->where('status', '!=', 'recording')->select(['id', 'user_id', 'project_id', 'source', 'title', 'status', 'started_at', 'ended_at', 'created_at'])
                ->with('user:id,name')->latest('id')->limit(MeetingService::LIST_LIMIT)->get(), $user) : [],
            // tên lịch kiểu Event (nơi Upcoming lấy sự kiện): ô Upcoming trống và hộp cài đặt
            'sources' => $project ? [] : $user->calendarSources()->where('kind', 'event')->orderBy('name')->pluck('name'),
        ]);
    }

    /** Upcoming của My tasks, mỗi cuộc họp kèm dự án nó thuộc (nếu có). */
    private function myUpcoming(User $user, MeetingScheduleService $schedule): array
    {
        $events = $this->meetings->upcoming($user);
        $projects = $schedule->projectsOf($events, $user);

        return $events->map(fn ($e) => $this->meetings->presentEvent($e, $user) + ['project' => $projects[$e->id] ?? null])->values()->all();
    }

    public function show(Request $request, Meeting $meeting)
    {
        $this->authorize('view', $meeting);
        $user = $request->user();
        if ($request->wantsJson()) { // trang đang chờ AI hỏi lại trạng thái
            return response()->json(['meeting' => $this->meetings->present($meeting, $user)]);
        }

        return view('meetings.show', [
            'meeting' => $this->meetings->present($meeting, $user),
            'projects' => app(ProjectService::class)->createChoices($user),
        ]);
    }

    public function update(Request $request, Meeting $meeting)
    {
        $this->authorize('update', $meeting);
        $data = $request->validate(['project_id' => ['present', 'nullable', 'integer', 'exists:projects,id']]);
        $project = $data['project_id'] ? Project::findOrFail($data['project_id']) : null;

        $this->meetings->setProject($meeting, $request->user(), $project);

        return response()->json(['meeting' => $this->meetings->present($meeting->fresh(), $request->user())]);
    }

    /** Try again / Regenerate minutes: viết lại biên bản từ bản chép lời đã lưu. */
    public function regenerate(Request $request, Meeting $meeting)
    {
        $this->authorize('update', $meeting);
        $audio = $meeting->source === 'recording' && collect($meeting->parts)->sum('chunks'); // chép lời lỗi: tệp còn giữ (Q12)
        if ($meeting->status === 'recording' || (! $meeting->transcript && ! $audio)) {
            throw ValidationException::withMessages(['meeting' => 'This meeting has no transcript yet.']);
        }
        $meeting->update(['status' => 'processing', 'error' => null]);
        ProcessMeeting::dispatch($meeting);

        return response()->json(['meeting' => $this->meetings->present($meeting->fresh(), $request->user())]);
    }

    /** Add (một gợi ý) / Add all: items là gợi ý đã sửa { id, title, assignee, due }. */
    public function addSuggestions(Request $request, Meeting $meeting)
    {
        $this->authorize('update', $meeting);
        $data = $request->validate([
            'items' => ['required', 'array', 'min:1', 'max:'.MeetingAiService::MAX_SUGGESTIONS],
            'items.*.id' => ['required', 'string', 'max:20', 'distinct'],
            'items.*.title' => ['required', 'string', 'max:255'],
            'items.*.assignee' => ['nullable', 'integer'],
            'items.*.due' => ['nullable', 'string', 'regex:/^\d{4}-\d{2}-\d{2}(T\d{2}:\d{2})?$/'],
        ]);
        $made = $this->meetings->addSuggestions($meeting, $request->user(), $data['items']);

        return response()->json(['created' => count($made), 'meeting' => $this->meetings->present($meeting->fresh(), $request->user())]);
    }

    public function dismissSuggestion(Request $request, Meeting $meeting, string $suggestion)
    {
        $this->authorize('update', $meeting);
        $this->meetings->dismissSuggestion($meeting, $suggestion);

        return response()->json(['meeting' => $this->meetings->present($meeting->fresh(), $request->user())]);
    }

    public function destroy(Request $request, Meeting $meeting)
    {
        $this->authorize('delete', $meeting);

        return response()->json(['batch' => $this->meetings->delete($meeting)]);
    }
}
