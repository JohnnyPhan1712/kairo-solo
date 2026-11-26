<?php

namespace App\Services;

use App\Models\CalendarEvent;
use App\Models\Meeting;
use App\Models\Project;
use App\Models\ProjectMember;
use App\Models\Task;
use App\Models\User;
use App\Support\TaskDates;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** 2026-11-26, Meeting (docs/plans/2026-11-25-meeting.md): danh sách, gắn dự án, xóa, dạng JSON cho giao diện. */
class MeetingService
{
    /** Số sự kiện tối đa ở tab Upcoming. */
    const UPCOMING = 50;

    public function __construct(private AuditService $audit, private DocumentService $docs, private TaskService $tasks) {}

    /** Số meeting tối đa ở tab Previous meetings. */
    const LIST_LIMIT = 300;

    /** View Meetings của dự án, hoặc của My tasks khi meeting cá nhân. */
    public static function viewUrl(?int $projectId): string
    {
        return $projectId ? "/projects/$projectId?view=meetings" : '/my-tasks?view=meetings';
    }

    /**
     * View Meetings: của My tasks là meeting cá nhân của mình + của các dự án mình tham gia; của một dự án chỉ meeting dự án đó
     * (người gọi đã kiểm quyền xem dự án). Mới nhất trước; cột JSON chỉ lấy người dự và số gợi ý chờ duyệt. @return Collection<int, Meeting>
     */
    public function visibleTo(User $user, ?Project $project = null): Collection
    {
        return Meeting::where(fn ($q) => $project ? $q->where('project_id', $project->id)
            : $q->where(fn ($q) => $q->whereNull('project_id')->where('user_id', $user->id))->orWhereIn('project_id', $user->projects()->select('projects.id')))
            ->select(['id', 'user_id', 'project_id', 'calendar_event_id', 'source', 'title', 'status', 'started_at', 'ended_at', 'created_at', 'attendees'])
            ->selectRaw('COALESCE(JSON_LENGTH(suggestions), 0) AS pending')
            ->with(['project:id,name,archived_at,deleted_at', 'user:id,name', 'calendarEvent:id,attendee_emails'])->orderByDesc(DB::raw('COALESCE(started_at, created_at)'))->orderByDesc('id')->limit(self::LIST_LIMIT)->get();
    }

    /**
     * Upcoming (như Asana): cuộc họp chưa kết thúc, có độ dài, không ẩn, của nguồn kiểu Event (nguồn Task đã thành việc). Cuộc họp =
     * có link Meet/Zoom/Teams hoặc có khách mời (`is_meeting`, đánh dấu lúc đồng bộ). @return Collection<int, CalendarEvent>
     */
    public function upcoming(User $user): Collection
    {
        return CalendarEvent::whereIn('source_id', $user->calendarSources()->where('kind', 'event')->select('id'))->where('is_meeting', true)
            ->whereNull('hidden_at')->where('all_day', false)->where('end_at', '>', now())->whereColumn('end_at', '>', 'start_at')
            ->orderBy('start_at')->limit(self::UPCOMING)->get();
    }

    /** Gắn vào một dự án (Biên tập trở lên) hoặc về cá nhân (chỉ người tạo); biên bản đi theo. */
    public function setProject(Meeting $meeting, User $actor, ?Project $project): Meeting
    {
        if ($project && ! $project->isEditableBy($actor)) {
            $this->fail('project_id', 'You can only move a meeting to a project you can edit.');
        }
        if (! $project && $meeting->user_id !== $actor->id) {
            $this->fail('project_id', 'Only the person who recorded this meeting can make it private.');
        }

        return DB::transaction(function () use ($meeting, $project) {
            $meeting->update(['project_id' => $project?->id]);
            // category là option riêng của từng nơi chứa (như DocumentService::movePage)
            $meeting->page?->update(['project_id' => $project?->id, 'user_id' => $project ? null : $meeting->user_id, 'category' => null]);

            return $meeting;
        });
    }

    /** Q10: xóa meeting (bản chép lời, gợi ý mất hẳn); biên bản xóa mềm vào Trash, khôi phục thì thành page thường; việc đã tạo giữ nguyên. */
    public function delete(Meeting $meeting): string
    {
        $batch = $this->audit->batch(function () use ($meeting) {
            $page = $meeting->page;
            $meeting->delete();
            $page && $this->docs->deletePage($page);
        });
        app(MeetingRecordingService::class)->deleteFiles($meeting); // tệp ghi âm (nếu còn) đi theo meeting, sau khi xóa xong

        return $batch;
    }

    /** Người gán được: thành viên không phải Viewer của dự án; meeting cá nhân chỉ người tạo. @return array<string, int> tên → id */
    public function assignable(Meeting $meeting): array
    {
        $users = $meeting->project
            ? $meeting->project->members()->where('role', '!=', ProjectMember::VIEWER)->with('user:id,name')->get()->pluck('user')->filter()
            : collect([$meeting->user]);

        return $users->mapWithKeys(fn (User $u) => [$u->name => $u->id])->all();
    }

    /**
     * Bước 3, Add / Add all: tạo việc từ các gợi ý (đã sửa tên, người, hạn) vào dự án của meeting hoặc My tasks, mô tả có link về
     * meeting, rồi bỏ các gợi ý đó. Khóa dòng meeting để hai người bấm cùng lúc không tạo trùng. @return array<int, Task>
     */
    public function addSuggestions(Meeting $meeting, User $actor, array $items): array
    {
        return DB::transaction(function () use ($meeting, $actor, $items) {
            $meeting = Meeting::lockForUpdate()->findOrFail($meeting->id);
            $left = collect($meeting->suggestions ?? [])->keyBy('id');
            $link = '<p>From meeting <a href="'.e(url("/meetings/{$meeting->id}")).'">'.e($meeting->title).'</a></p>';
            $made = [];
            foreach ($items as $item) {
                if (! $left->has($item['id'])) {
                    $this->fail('items', 'This suggestion was already added or dismissed. Reload the page.');
                }
                $task = $this->tasks->create($actor, ['title' => $item['title'], 'description' => $link, 'project_id' => $meeting->project_id,
                    'due' => $item['due'] ?? '']);
                $task->forceFill(['source' => 'meeting', 'source_ref' => "meeting:{$meeting->id}"])->save();
                if ($meeting->project_id && ! empty($item['assignee'])) { // BR04: việc dự án tạo xong mới giao
                    $this->tasks->update($task, $actor, ['assignee_id' => (int) $item['assignee']]);
                }
                $made[] = $task;
                $left->forget($item['id']);
            }
            $meeting->update(['suggestions' => $left->values()->all()]);

            return $made;
        });
    }

    /** Dismiss: bỏ một gợi ý. */
    public function dismissSuggestion(Meeting $meeting, string $id): void
    {
        DB::transaction(function () use ($meeting, $id) {
            $meeting = Meeting::lockForUpdate()->findOrFail($meeting->id);
            $meeting->update(['suggestions' => collect($meeting->suggestions ?? [])->reject(fn ($s) => $s['id'] === $id)->values()->all()]);
        });
    }

    /**
     * Tài liệu Tiptap của biên bản từ kết quả AI: đoạn tóm tắt, rồi "Decisions" và "Open questions" (bỏ mục rỗng).
     * Chữ đi vào nút text (không phải HTML) nên AI không chèn được thẻ.
     */
    public static function minutesDoc(string $summary, array $decisions, array $questions): array
    {
        $text = fn (string $s) => [['type' => 'text', 'text' => $s]];
        $para = fn (string $s) => ['type' => 'paragraph', 'content' => $text($s)];
        $list = fn (array $items) => ['type' => 'bulletList', 'content' => array_map(
            fn ($s) => ['type' => 'listItem', 'content' => [$para($s)]], $items)];
        $section = fn (string $title, array $items) => $items
            ? [['type' => 'heading', 'attrs' => ['level' => 2], 'content' => $text($title)], $list($items)] : [];
        $clean = fn (array $a) => array_values(array_filter(array_map(fn ($s) => trim((string) $s), $a), fn ($s) => $s !== ''));

        $paras = array_map($para, $clean(preg_split('/\n\s*\n/', trim($summary)) ?: []));

        return ['type' => 'doc', 'content' => array_merge(
            $paras ?: [['type' => 'paragraph']],
            $section('Decisions', $clean($decisions)),
            $section('Open questions', $clean($questions)),
        )];
    }

    // ---------- Dữ liệu cho giao diện ----------

    /** Bảng của view Meetings: dòng kèm số việc đã tạo từ mỗi meeting mà người xem thấy được (một truy vấn cho cả danh sách). @param Collection<int, Meeting> $meetings */
    public function presentRows(Collection $meetings, User $viewer): array
    {
        $made = Task::visibleTo($viewer)->whereIn('source_ref', $meetings->map(fn ($m) => "meeting:{$m->id}"))
            ->selectRaw('source_ref, COUNT(*) AS n')->groupBy('source_ref')->pluck('n', 'source_ref');

        $byEmail = self::usersByEmail($meetings->flatMap(fn ($m) => self::emails($m))->unique()->values()->all(), $viewer);

        return $meetings->map(fn ($m) => $this->presentRow($m, $viewer, $byEmail) + ['made' => (int) ($made["meeting:{$m->id}"] ?? 0)])->values()->all();
    }

    /**
     * Người dự (như Asana): email trên sự kiện lịch đi kèm trùng email một người cùng dự án với người xem thì hiện tên Kairo của
     * người đó; còn lại giữ tên từ Meet hoặc lịch, bỏ tên, email của người đã khớp. Email không bao giờ ra giao diện hay Gemini:
     * người dự chỉ có email thì giữ phần trước @. Không có sự kiện lịch thì chỉ có tên. @param Collection<string, string>|null
     * $byEmail email chữ thường → tên (presentRows tra sẵn cho cả danh sách); null thì tự tra theo $viewer (mặc định người tạo).
     *
     * @return list<string>
     */
    public function participants(Meeting $m, ?Collection $byEmail = null, ?User $viewer = null): array
    {
        $emails = self::emails($m);
        $byEmail ??= self::usersByEmail($emails, $viewer ?? $m->user);
        $matched = collect($emails)->filter(fn ($e) => isset($byEmail[$e]));
        $known = $matched->map(fn ($e) => $byEmail[$e])->unique()->values();
        $skip = $known->map(fn ($n) => mb_strtolower($n))->merge($matched)->all();
        $rest = collect($m->attendees ?? [])->map(fn ($n) => trim((string) $n))->reject(fn ($n) => $n === '' || in_array(mb_strtolower($n), $skip, true))
            ->map(fn ($n) => self::noEmail($n));

        return $known->merge($rest)->unique()->values()->all();
    }

    /** Email không ra giao diện hay Gemini: chỉ giữ phần trước @. */
    private static function noEmail(string $n): string
    {
        return filter_var($n, FILTER_VALIDATE_EMAIL) ? strstr($n, '@', true) : $n;
    }

    /** @return list<string> email chữ thường của sự kiện lịch đi kèm (chỉ khi đã nạp quan hệ, tránh truy vấn từng dòng) */
    private static function emails(Meeting $m): array
    {
        $raw = $m->relationLoaded('calendarEvent') ? $m->calendarEvent?->attendee_emails : null;

        return $raw ? explode(',', $raw) : [];
    }

    /**
     * Chỉ khớp người đã thấy được trong Kairo (chính mình, thành viên các dự án mình tham gia): lịch không dò được tên, tài khoản
     * của người lạ. @param list<string> $emails @return Collection<string, string> email chữ thường → tên
     */
    private static function usersByEmail(array $emails, ?User $viewer): Collection
    {
        if (! $emails || ! $viewer) {
            return collect();
        }

        return User::whereIn('email', $emails)
            ->where(fn ($q) => $q->whereKey($viewer->id)->orWhereIn('id', ProjectMember::whereIn('project_id', $viewer->projects()->select('projects.id'))->select('user_id')))
            ->pluck('name', 'email')->mapWithKeys(fn ($n, $e) => [mb_strtolower($e) => $n]);
    }

    /** @param Collection<string, string>|null $byEmail xem participants() */
    public function presentRow(Meeting $m, User $viewer, ?Collection $byEmail = null): array
    {
        $start = $m->started_at ?? $m->created_at;
        $tz = $viewer->timezone ?: config('app.timezone');

        return [
            'id' => $m->id,
            'title' => $m->title,
            'source' => $m->source,
            'status' => $m->status,
            'when' => $this->when($start, $m->ended_at, $viewer),
            'date' => $start?->copy()->setTimezone($tz)->format('M j, Y'),
            'time' => $start ? $start->copy()->setTimezone($tz)->format('H:i').($m->ended_at ? '–'.$m->ended_at->copy()->setTimezone($tz)->format('H:i') : '') : '',
            'at' => $start?->toIso8601String(),
            'project' => $m->project ? ['id' => $m->project->id, 'name' => $m->project->name] : null,
            'by' => $m->user?->name,
            'mine' => $m->user_id === $viewer->id,
            'participants' => $this->participants($m, $byEmail, $viewer),
            // gợi ý chờ duyệt: danh sách lấy sẵn JSON_LENGTH (visibleTo), trang một meeting đếm từ cột
            'pending' => (int) ($m->getAttributes()['pending'] ?? count($m->suggestions ?? [])),
            'canEdit' => $viewer->can('update', $m),
            'canDelete' => $viewer->can('delete', $m),
            'canMakePrivate' => $m->user_id === $viewer->id && $m->project_id && $viewer->can('update', $m), // PATCH cần quyền sửa
        ];
    }

    public function present(Meeting $m, User $viewer): array
    {
        $m->loadMissing(['project:id,name', 'user:id,name', 'calendarEvent', 'page']);
        $event = $m->calendarEvent;

        return $this->presentRow($m, $viewer) + [
            'error' => $m->error,
            'organizer' => $event?->organizer ? self::noEmail($event->organizer) : null,
            'link' => $event?->link(),
            'transcript' => $m->transcript ?? [],
            'page' => $m->page ? $this->docs->presentPage($m->page, $viewer) : null,
            'suggestions' => $m->suggestions ?? [],
            'people' => collect($this->assignable($m))->map(fn ($id, $name) => ['id' => $id, 'name' => $name])->values()->all(),
            // việc đã tạo từ meeting này mà người xem thấy được
            'tasks' => Task::where('source_ref', "meeting:{$m->id}")->visibleTo($viewer)->with('assignee:id,name')->orderBy('id')
                ->get(['id', 'title', 'status', 'project_id', 'assignee_id', 'due_at'])
                ->map(fn (Task $t) => ['id' => $t->id, 'title' => $t->title, 'done' => $t->status === Task::DONE,
                    'assignee' => $t->assignee?->name, 'due' => $t->due_at ? TaskDates::dueLabel($t->due_at, $viewer->timezone ?: config('app.timezone')) : '',
                    'url' => ($t->project_id ? "/projects/{$t->project_id}" : '/my-tasks')."?task={$t->id}"])->all(),
            'canPrivate' => $m->user_id === $viewer->id, // ô chọn dự án của trang meeting: "Private" chỉ người tạo
            // Bước 7: người đang ghi mở lại trang thì Ghi tiếp hoặc Kết thúc; giây đã ghi để đồng hồ chạy tiếp
            'canRecord' => $viewer->can('record', $m),
            'canRetry' => $m->status !== 'recording' && ($m->transcript || ($m->source === 'recording' && MeetingRecordingService::seconds($m) > 0)),
            'recorded' => MeetingRecordingService::seconds($m),
            'maxSeconds' => MeetingRecordingService::MAX_SECONDS,
            'chunkSeconds' => MeetingRecordingService::CHUNK_SECONDS,
        ];
    }

    public function presentEvent(CalendarEvent $e, User $viewer): array
    {
        $link = $e->link();

        return [
            'id' => $e->id,
            'title' => $e->title,
            'when' => $this->when($e->start_at, $e->end_at, $viewer),
            'link' => $link,
            // "Join" chỉ cho link họp đã kiểm máy chủ (Meet/Zoom/Teams); link khác trong mô tả chỉ là "Open" (lời mời lạ có thể gài link lừa)
            'call' => (bool) $e->conference_url,
            'start' => $e->start_at->toIso8601String(), // nút Record chỉ hiện từ 5 phút trước giờ họp (như Start của Asana)
            'end' => $e->end_at->toIso8601String(),
        ];
    }

    /** "Thu, Nov 26 · 14:00–15:30" theo múi giờ người xem. */
    private function when(?CarbonInterface $start, ?CarbonInterface $end, User $viewer): string
    {
        if (! $start) {
            return '';
        }
        $tz = $viewer->timezone ?: config('app.timezone');
        $s = $start->copy()->setTimezone($tz);

        return $s->format('D, M j · H:i').($end ? '–'.$end->copy()->setTimezone($tz)->format('H:i') : '');
    }

    private function fail(string $key, string $message): never
    {
        throw ValidationException::withMessages([$key => $message]);
    }
}
