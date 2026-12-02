<?php

namespace App\Services;

use App\Models\CalendarEvent;
use App\Models\CalendarSource;
use App\Models\GoogleConnection;
use App\Models\Meeting;
use App\Models\Project;
use App\Models\ProjectMeeting;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;

/**
 * 2026-12-02, lên lịch họp cho dự án (BR08.11, Asana không có): Schedule meeting ở view Meetings của dự án ghi sự kiện lên lịch chính
 * Google của người lên lịch (mời thành viên đã chọn, kèm link Meet), Add to project ở Upcoming của My tasks gắn một cuộc họp có sẵn.
 * Cuộc họp của dự án hiện ở Upcoming của dự án cho mọi thành viên; Record và bản chép lời Meet của nó tự gắn dự án.
 */
class MeetingScheduleService
{
    const UPCOMING = 50;

    /** Khóa extendedProperties.private của sự kiện Kairo lên lịch; khác MARK nên đọc lịch vẫn lấy sự kiện này (giờ bận, Upcoming). */
    const PROJECT_MARK = 'kairoProject';

    const MAX_AGENDA = 5000;

    public function __construct(private GoogleCalendarService $google) {}

    /** Người dùng ghi được lịch Google (kết nối còn hạn, có quyền ghi sự kiện). */
    public static function canSchedule(?GoogleConnection $c): bool
    {
        return $c && ! $c->needs_reconnect && $c->allows(GoogleService::CALENDAR_WRITE_SCOPE);
    }

    /**
     * Schedule meeting: tạo sự kiện trên lịch chính Google (gửi lời mời, link Meet nếu chọn) rồi lưu cuộc họp của dự án.
     *
     * @param  array{title: string, start: CarbonInterface, end: CarbonInterface, guests: list<int>, meet: bool, agenda: ?string}  $in
     */
    public function schedule(User $user, Project $project, array $in): ProjectMeeting
    {
        $this->editable($user, $project);
        if ($in['end']->lte($in['start'])) {
            $this->fail('end', 'The meeting must end after it starts.');
        }
        if ($in['end']->isPast()) {
            $this->fail('start', 'Pick a time that has not passed.');
        }
        $guests = $project->users()->whereIn('users.id', $in['guests'])->where('users.id', '!=', $user->id)->get(['users.id', 'users.name', 'users.email']);
        if ($guests->count() !== count(array_diff(array_unique($in['guests']), [$user->id]))) {
            $this->fail('guests', 'Guests must be members of this project.');
        }

        $tz = $user->timezone ?: config('app.timezone');
        $at = fn (CarbonInterface $t) => ['dateTime' => $t->copy()->tz($tz)->toRfc3339String(), 'timeZone' => $tz];
        $link = rtrim((string) config('app.url'), '/')."/projects/{$project->id}?view=meetings";
        $body = [
            'summary' => $in['title'],
            'description' => trim(($in['agenda'] ?? '')."\n\nKairo project “{$project->name}”: $link"),
            'start' => $at($in['start']), 'end' => $at($in['end']),
            'attendees' => $guests->map(fn (User $u) => ['email' => $u->email, 'displayName' => $u->name])->values()->all(),
            'extendedProperties' => ['private' => [self::PROJECT_MARK => (string) $project->id]],
        ] + ($in['meet'] ? ['conferenceData' => ['createRequest' => ['requestId' => (string) Str::uuid(), 'conferenceSolutionKey' => ['type' => 'hangoutsMeet']]]] : []);

        try {
            $http = $this->google->client($user, GoogleService::CALENDAR_WRITE_SCOPE);
            $res = $http->post('/calendars/primary/events?conferenceDataVersion=1&sendUpdates=all', $body);
        } catch (ConnectionException) {
            $this->fail('google', 'Could not reach Google Calendar. Try again.');
        } catch (RuntimeException $e) { // chưa kết nối, mất quyền
            $this->fail('google', $e->getMessage());
        }
        if ($res->failed() || ! $res->json('iCalUID')) {
            $this->fail('google', 'Google Calendar refused the meeting ('.$res->status().').');
        }
        $people = $guests->prepend($user);

        return ProjectMeeting::create([
            'project_id' => $project->id, 'user_id' => $user->id, 'uid' => Str::limit((string) $res->json('iCalUID'), 255, ''),
            'google_event_id' => $res->json('id'), 'title' => $in['title'], 'start_at' => $in['start']->copy()->utc(), 'end_at' => $in['end']->copy()->utc(),
            // Google còn đang tạo phòng thì chưa có link: upcoming() lưu bù từ sự kiện đồng bộ về
            'conference_url' => IcsSyncService::callLink($res->json('hangoutLink').' '.collect($res->json('conferenceData.entryPoints', []))->pluck('uri')->implode(' ')),
            'attendees' => $people->pluck('name')->implode(', '), 'attendee_emails' => IcsSyncService::emailList($people->pluck('email')),
        ]);
    }

    /** Add to project (Upcoming của My tasks): gắn một cuộc họp trong lịch của mình vào dự án mình sửa được. */
    public function attach(User $user, CalendarEvent $event, Project $project): ProjectMeeting
    {
        $this->editable($user, $project);
        if (! $event->is_meeting || $event->all_day || ! $event->end_at || $event->end_at->isPast()) {
            $this->fail('calendar_event_id', 'Only upcoming meetings can be added to a project.');
        }

        return ProjectMeeting::updateOrCreate(
            ['project_id' => $project->id, 'uid' => $event->uid, 'recurrence_id' => $event->recurrence_id ?? ''],
            ['user_id' => $user->id, 'title' => $event->title ?: 'Meeting', 'start_at' => $event->start_at, 'end_at' => $event->end_at,
                'conference_url' => $event->conference_url, 'attendees' => $event->attendees, 'attendee_emails' => $event->attendee_emails]);
    }

    /** Bỏ khỏi dự án (Biên tập): chỉ thôi hiện ở dự án, sự kiện trên Google Calendar giữ nguyên. */
    public function detach(User $user, ProjectMeeting $pm): void
    {
        $this->editable($user, $pm->project);
        $pm->delete();
    }

    /**
     * Upcoming của dự án: chưa kết thúc, sớm nhất trước. Giờ, tên, link lấy theo sự kiện lịch cùng uid mới đồng bộ (dời giờ ở Google
     * thì dự án thấy giờ mới); không có thì giữ bản chụp. @return Collection<int, ProjectMeeting>
     */
    public function upcoming(Project $project): Collection
    {
        $rows = ProjectMeeting::where('project_id', $project->id)->where('end_at', '>', now()->subDay())->with('user:id,name')->get();
        $fresh = $this->events($rows->pluck('uid')->all(), $project)->keyBy(fn ($e) => $e->uid."\n".$e->recurrence_id);
        foreach ($rows as $pm) {
            if ($e = $fresh[$pm->uid."\n".$pm->recurrence_id] ?? null) {
                if (! $pm->conference_url && $e->conference_url) { // lưu bù: projectFor khớp bản chép lời Meet theo link đã lưu
                    $pm->update(['conference_url' => $e->conference_url]);
                }
                $pm->fill(['title' => $e->title ?: $pm->title, 'start_at' => $e->start_at, 'end_at' => $e->end_at ?? $pm->end_at, 'conference_url' => $e->conference_url ?? $pm->conference_url]);
            }
        }

        return $rows->filter(fn ($pm) => $pm->end_at->isFuture())->sortBy('start_at')->take(self::UPCOMING)->values();
    }

    /**
     * Sự kiện cùng uid trong lịch của thành viên dự án (người ngoài biết uid, vd. khách mời, không đổi được giờ, link dự án thấy).
     *
     * @param  list<string>  $uids
     * @return Collection<int, CalendarEvent> mỗi (uid, recurrence_id) một sự kiện, bản đồng bộ sau cùng
     */
    private function events(array $uids, Project $project): Collection
    {
        return $uids ? CalendarEvent::whereIn('uid', array_unique($uids))
            ->whereIn('source_id', CalendarSource::whereIn('user_id', $project->members()->select('user_id'))->select('id'))
            ->orderBy('id')->get(['id', 'source_id', 'uid', 'recurrence_id', 'title', 'start_at', 'end_at', 'conference_url']) : collect();
    }

    /**
     * Dự án của một cuộc họp người này sắp ghi hoặc vừa nhập từ Meet: cuộc họp của dự án họ sửa được, khớp sự kiện lịch (uid) hoặc
     * mã phòng Meet trong ±2 giờ. Bản chép lời Meet mà dự án đã có (người dự khác nhập trước) thì không gắn thêm.
     */
    public function projectFor(User $user, ?CalendarEvent $event = null, ?string $meetCode = null, ?CarbonInterface $at = null, ?string $externalId = null): ?Project
    {
        $code = preg_replace('/[^a-z0-9-]/', '', (string) $meetCode); // mã phòng Meet: chữ thường và gạch nối (abc-defg-hij)
        if (! $event && strlen($code) < 3) {
            return null;
        }
        $q = ProjectMeeting::whereIn('project_id', $user->projects()->select('projects.id'))->with('project');
        if ($event) {
            $q->where('uid', $event->uid)->where('recurrence_id', $event->recurrence_id ?? '');
        } else {
            $q->where('conference_url', 'like', "%$code%")
                ->whereBetween('start_at', [Carbon::parse($at)->subHours(2), Carbon::parse($at)->addHours(2)]);
        }

        return $q->get()->map->project->filter(fn (?Project $p) => $p?->isEditableBy($user)
            && ! ($externalId && Meeting::where('project_id', $p->id)->where('external_id', $externalId)->exists()))->first();
    }

    // ---------- Dữ liệu cho giao diện ----------

    /** Dòng Upcoming của dự án; người dự khớp email thành viên dự án thì hiện tên Kairo, còn lại phần trước @. @param Collection<int, ProjectMeeting> $rows */
    public function present(Collection $rows, Project $project, User $viewer): array
    {
        $names = $project->users()->pluck('users.name', 'users.email')->mapWithKeys(fn ($n, $e) => [mb_strtolower($e) => $n]);
        // sự kiện cùng uid trong lịch của chính người xem: nút Record gắn sự kiện đó (người dự có email)
        $mine = $this->events($rows->pluck('uid')->all(), $project)->whereIn('source_id', $viewer->calendarSources()->pluck('id'))->keyBy(fn ($e) => $e->uid."\n".$e->recurrence_id);
        $tz = $viewer->timezone ?: config('app.timezone');
        $canEdit = $project->isEditableBy($viewer);

        return $rows->map(fn (ProjectMeeting $pm) => [
            'id' => $pm->id,
            'title' => $pm->title,
            'when' => $pm->start_at->copy()->tz($tz)->format('D, M j · H:i').'–'.$pm->end_at->copy()->tz($tz)->format('H:i'),
            'start' => $pm->start_at->toIso8601String(),
            'end' => $pm->end_at->toIso8601String(),
            'link' => $pm->conference_url,
            'call' => (bool) $pm->conference_url,
            'by' => $pm->user?->name,
            'people' => collect(explode(',', (string) $pm->attendee_emails))->filter()->map(fn ($e) => $names[$e] ?? IcsSyncService::noEmail($e))->unique()->values()->all(),
            'event' => $mine[$pm->uid."\n".$pm->recurrence_id]->id ?? null,
            'canRemove' => $canEdit,
        ])->all();
    }

    /** Nhãn dự án cho Upcoming của My tasks: (uid, recurrence_id) → dự án mình tham gia. @param Collection<int, CalendarEvent> $events @return array<int, array{id: int, name: string}> id sự kiện → dự án */
    public function projectsOf(Collection $events, User $user): array
    {
        if ($events->isEmpty()) {
            return [];
        }
        $byKey = ProjectMeeting::whereIn('uid', $events->pluck('uid')->unique())->whereIn('project_id', $user->projects()->select('projects.id'))
            ->with('project:id,name')->get()->keyBy(fn ($pm) => $pm->uid."\n".$pm->recurrence_id);

        return $events->mapWithKeys(fn (CalendarEvent $e) => [$e->id => ($pm = $byKey[$e->uid."\n".($e->recurrence_id ?? '')] ?? null)
            ? ['id' => $pm->project->id, 'name' => $pm->project->name] : null])->filter()->all();
    }

    private function editable(User $user, Project $project): void
    {
        if (! $project->isEditableBy($user)) {
            $this->fail('project_id', 'You can only schedule meetings in a project you can edit.');
        }
    }

    private function fail(string $key, string $message): never
    {
        throw ValidationException::withMessages([$key => $message]);
    }
}
