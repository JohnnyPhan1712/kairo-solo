<?php

namespace App\Services;

use App\Models\CalendarEvent;
use App\Models\Meeting;
use App\Models\Project;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** 2026-11-26, Meeting (docs/plans/2026-11-25-meeting.md): danh sách, gắn dự án, xóa, dạng JSON cho giao diện. */
class MeetingService
{
    /** Số sự kiện tối đa ở tab Upcoming. */
    const UPCOMING = 50;

    public function __construct(private AuditService $audit, private DocumentService $docs) {}

    /** Số meeting tối đa ở tab Previous meetings. */
    const LIST_LIMIT = 300;

    /** Meeting xem được: của mình (cá nhân) và của các dự án mình tham gia, mới nhất trước (không nạp cột JSON). @return Collection<int, Meeting> */
    public function visibleTo(User $user): Collection
    {
        return Meeting::where(fn ($q) => $q->where(fn ($q) => $q->whereNull('project_id')->where('user_id', $user->id))
            ->orWhereIn('project_id', $user->projects()->select('projects.id')))
            ->select(['id', 'user_id', 'project_id', 'source', 'title', 'status', 'started_at', 'ended_at', 'created_at'])
            ->with('project:id,name')->orderByDesc(DB::raw('COALESCE(started_at, created_at)'))->orderByDesc('id')->limit(self::LIST_LIMIT)->get();
    }

    /** Tab Upcoming (như Asana): sự kiện lịch của mình chưa kết thúc, có độ dài, không ẩn. @return Collection<int, CalendarEvent> */
    public function upcoming(User $user): Collection
    {
        return CalendarEvent::whereIn('source_id', $user->calendarSources()->select('id'))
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
        return $this->audit->batch(function () use ($meeting) {
            $page = $meeting->page;
            $meeting->delete();
            $page && $this->docs->deletePage($page);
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

    public function presentRow(Meeting $m, User $viewer): array
    {
        return [
            'id' => $m->id,
            'title' => $m->title,
            'source' => $m->source,
            'status' => $m->status,
            'when' => $this->when($m->started_at ?? $m->created_at, $m->ended_at, $viewer),
            'at' => ($m->started_at ?? $m->created_at)?->toIso8601String(),
            'project' => $m->project ? ['id' => $m->project->id, 'name' => $m->project->name] : null,
        ];
    }

    public function present(Meeting $m, User $viewer): array
    {
        $m->loadMissing(['project:id,name', 'user:id,name', 'calendarEvent', 'page']);
        $event = $m->calendarEvent;

        return $this->presentRow($m, $viewer) + [
            'error' => $m->error,
            'by' => $m->user->name,
            'organizer' => $event?->organizer,
            'link' => $event?->link(),
            'attendees' => $m->attendees ?? [],
            'transcript' => $m->transcript ?? [],
            'page' => $m->page ? $this->docs->presentPage($m->page, $viewer) : null,
            'canEdit' => $viewer->can('update', $m),
            'canDelete' => $viewer->can('delete', $m),
            'canPrivate' => $m->user_id === $viewer->id,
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
            'meet' => (bool) ($link && str_contains($link, 'meet.google.com/')),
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
