<?php

namespace App\Services;

use App\Models\CalendarEvent;
use App\Models\CalendarSource;
use App\Models\GoogleConnection;
use App\Models\Meeting;
use App\Models\Project;
use App\Models\ProjectMeeting;
use App\Models\ProjectMember;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

/**
 * 2026-12-02, lên lịch họp cho dự án (BR11.11, Asana không có): Schedule meeting ở view Meetings của dự án ghi sự kiện lên lịch chính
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
        $guests = $this->check($user, $project, $in);
        $body = $this->body($user, $project, $in, $guests) + ['extendedProperties' => ['private' => [self::PROJECT_MARK => (string) $project->id]]]
            + ($in['meet'] ? $this->meetRequest() : []);
        $res = $this->send($user, fn ($http) => $http->post('/calendars/primary/events?conferenceDataVersion=1&sendUpdates=all', $body));
        if (! $res->json('iCalUID')) {
            $this->fail('google', 'Google Calendar refused the meeting ('.$res->status().').');
        }

        return ProjectMeeting::create(['project_id' => $project->id, 'user_id' => $user->id, 'uid' => Str::limit((string) $res->json('iCalUID'), 255, ''),
            'google_event_id' => $res->json('id')] + $this->snapshot($user, $in, $guests, $res->json()));
    }

    /** Edit (cách A, người dùng chốt 2026-12-02): chỉ người lên lịch, sửa sự kiện Google của chính họ, Google báo khách mời. @param array{title: string, start: CarbonInterface, end: CarbonInterface, guests: list<int>, meet: bool, agenda: ?string} $in */
    public function update(User $user, ProjectMeeting $pm, array $in): ProjectMeeting
    {
        $this->organizer($user, $pm);
        $guests = $this->check($user, $pm->project, $in);
        $path = '/calendars/primary/events/'.rawurlencode((string) $pm->google_event_id);
        $now = $this->send($user, fn ($http) => $http->get($path), [404, 410]);
        if ($now->status() === 404 || $now->status() === 410 || $now->json('status') === 'cancelled') {
            $pm->delete();
            $this->fail('google', 'This meeting was already cancelled in Google Calendar.');
        }
        $body = $this->body($user, $pm->project, $in, $guests);
        // giữ khách mời ngoài dự án mà người lên lịch thêm ở Google (chỉ thay phần thành viên dự án)
        $memberEmails = $pm->project->users()->pluck('users.email')->map(fn ($e) => mb_strtolower($e))->all();
        $body['attendees'] = array_merge($body['attendees'], collect($now->json('attendees', []))
            ->reject(fn ($a) => ! empty($a['organizer']) || in_array(mb_strtolower((string) ($a['email'] ?? '')), $memberEmails, true))->values()->all());
        if (($in['agenda'] ?: null) === $pm->agenda) {
            unset($body['description']); // Agenda không đổi: giữ mô tả đang có ở Google (có thể đã sửa ở đó)
        }
        // đã có link Meet thì giữ (không gỡ link khi sửa); chưa có mà chọn Meet thì xin phòng mới
        $body += $in['meet'] && ! $pm->conference_url ? $this->meetRequest() : [];
        $res = $this->send($user, fn ($http) => $http->patch($path.'?conferenceDataVersion=1&sendUpdates=all', $body));
        $pm->update(['conference_url' => $this->callLink($res->json()) ?? $pm->conference_url] + $this->snapshot($user, $in, $guests, $res->json()));

        return $pm;
    }

    /** Cancel meeting: người lên lịch xóa sự kiện Google (Google báo hủy cho khách mời) rồi gỡ khỏi dự án. Sự kiện đã mất ở Google coi như xong. */
    public function cancel(User $user, ProjectMeeting $pm): void
    {
        $this->organizer($user, $pm);
        $this->send($user, fn ($http) => $http->delete('/calendars/primary/events/'.rawurlencode((string) $pm->google_event_id).'?sendUpdates=all'), [404, 410]);
        $pm->delete();
    }

    /** Add to project (Upcoming của My tasks): gắn một cuộc họp trong lịch của mình vào dự án mình sửa được. */
    public function attach(User $user, CalendarEvent $event, Project $project): ProjectMeeting
    {
        $this->editable($user, $project);
        if (! $event->is_meeting || $event->all_day || ! $event->end_at || $event->end_at->isPast()) {
            $this->fail('calendar_event_id', 'Only upcoming meetings can be added to a project.');
        }

        // đã thuộc dự án (vd. cuộc họp Kairo lên lịch, người dự gắn lại): giữ nguyên, không đổi người tổ chức
        return ProjectMeeting::firstOrCreate(
            ['project_id' => $project->id, 'uid' => $event->uid, 'recurrence_id' => $event->recurrence_id ?? ''],
            ['user_id' => $user->id, 'title' => $event->title ?: 'Meeting', 'start_at' => $event->start_at, 'end_at' => $event->end_at,
                'conference_url' => $event->conference_url, 'attendees' => $event->attendees, 'attendee_emails' => $event->attendee_emails]);
    }

    /**
     * Bỏ khỏi dự án, sự kiện trên Google Calendar giữ nguyên: Biên tập với cuộc họp gắn vào (Add to project); cuộc họp Kairo lên lịch
     * thì người lên lịch dùng Cancel, chỉ Chủ dự án bỏ được (người lên lịch đã rời dự án, mất kết nối Google).
     */
    public function detach(User $user, ProjectMeeting $pm): void
    {
        $this->editable($user, $pm->project);
        if ($pm->google_event_id && $pm->project->roleOf($user) !== ProjectMember::OWNER) {
            $this->fail('project_id', 'Only the person who scheduled this meeting can cancel it.');
        }
        $pm->delete();
    }

    /**
     * Theo Google (mỗi 15 phút, lệnh meetings:sync-planned): cuộc họp Kairo lên lịch chưa kết thúc đọc lại từ lịch của người lên lịch;
     * hủy, xóa ở Google thì gỡ khỏi dự án, sửa ở Google thì dự án thấy bản mới. Người mất kết nối Google thì giữ nguyên. Trả số đã đổi.
     */
    public function sync(): int
    {
        $changed = 0;
        $rows = ProjectMeeting::whereNotNull('google_event_id')->where('end_at', '>', now())
            ->whereHas('user', fn ($q) => $q->where('is_locked', false)) // BR16.03: tài khoản bị khóa không gọi Google
            ->whereHas('project', fn ($q) => $q->whereNull('archived_at'))
            ->with('user')->get()->groupBy('user_id');
        foreach ($rows as $list) {
            $user = $list->first()->user;
            if (! $user || ! self::canSchedule(GoogleConnection::where('user_id', $user->id)->first())) {
                continue;
            }
            try {
                $http = $this->google->client($user, GoogleService::CALENDAR_WRITE_SCOPE);
                foreach ($list as $pm) {
                    $changed += (int) $this->refresh($http, $user, $pm);
                }
            } catch (Throwable $e) { // một người lỗi không chặn người khác
                report($e);
            }
        }

        return $changed;
    }

    private function refresh(PendingRequest $http, User $user, ProjectMeeting $pm): bool
    {
        $res = $http->get('/calendars/primary/events/'.rawurlencode((string) $pm->google_event_id));
        if ($res->ok() && $res->json('status') === 'cancelled') {
            return (bool) $pm->delete();
        }
        if (in_array($res->status(), [404, 410], true)) {
            // 404 cũng là khi người lên lịch đã nối tài khoản Google khác: chỉ gỡ khi lịch này thấy sự kiện đã xóa (showDeleted)
            $same = $http->get('/calendars/primary/events', ['iCalUID' => $pm->uid, 'showDeleted' => 'true']);

            return $same->ok() && collect($same->json('items', []))->contains(fn ($e) => ($e['status'] ?? '') === 'cancelled') && $pm->delete();
        }
        if (! $res->ok() || ! isset($res['start']['dateTime'], $res['end']['dateTime'])) {
            return false; // lỗi tạm thời, hoặc bị đổi thành sự kiện cả ngày: giữ bản cũ
        }
        $guests = collect($res->json('attendees', []))->reject(fn ($a) => ! empty($a['resource']) || ! empty($a['organizer']));
        $pm->fill([
            'title' => Str::limit(trim((string) $res->json('summary')), 255, '') ?: $pm->title,
            'start_at' => Carbon::parse($res['start']['dateTime'])->utc(), 'end_at' => Carbon::parse($res['end']['dateTime'])->utc(),
            'conference_url' => $this->callLink($res->json()) ?? $pm->conference_url,
            'attendees' => collect([$user->name])->merge($guests->map(fn ($a) => trim((string) ($a['displayName'] ?? '')) ?: IcsSyncService::noEmail((string) ($a['email'] ?? ''))))->filter()->unique()->implode(', '),
            'attendee_emails' => IcsSyncService::emailList(collect([$user->email])->merge($guests->pluck('email'))),
        ]);

        return $pm->isDirty() && $pm->save();
    }

    /** @param array{title: string, start: CarbonInterface, end: CarbonInterface, guests: list<int>, meet: bool, agenda: ?string} $in @return Collection<int, User> */
    private function check(User $user, Project $project, array $in): Collection
    {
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

        return $guests;
    }

    /** Thân sự kiện chung của tạo và sửa (người lên lịch, múi giờ của họ). @param Collection<int, User> $guests */
    private function body(User $user, Project $project, array $in, Collection $guests): array
    {
        $tz = $user->timezone ?: config('app.timezone');
        $at = fn (CarbonInterface $t) => ['dateTime' => $t->copy()->tz($tz)->toRfc3339String(), 'timeZone' => $tz];
        $link = rtrim((string) config('app.url'), '/')."/projects/{$project->id}?view=meetings";

        return [
            'summary' => $in['title'],
            'description' => trim(($in['agenda'] ?? '')."\n\nKairo project “{$project->name}”: $link"),
            'start' => $at($in['start']), 'end' => $at($in['end']),
            'attendees' => $guests->map(fn (User $u) => ['email' => $u->email, 'displayName' => $u->name])->values()->all(),
        ];
    }

    private function meetRequest(): array
    {
        return ['conferenceData' => ['createRequest' => ['requestId' => (string) Str::uuid(), 'conferenceSolutionKey' => ['type' => 'hangoutsMeet']]]];
    }

    /** Bản chụp lưu ở dự án (người lên lịch đứng đầu người dự). @param Collection<int, User> $guests */
    private function snapshot(User $user, array $in, Collection $guests, array $event): array
    {
        $people = $guests->prepend($user);

        return ['title' => $in['title'], 'start_at' => $in['start']->copy()->utc(), 'end_at' => $in['end']->copy()->utc(),
            'agenda' => $in['agenda'] ?: null, 'conference_url' => $this->callLink($event),
            'attendees' => $people->pluck('name')->implode(', '), 'attendee_emails' => IcsSyncService::emailList($people->pluck('email'))];
    }

    /** Link Meet của sự kiện; Google còn đang tạo phòng thì chưa có (upcoming() và sync() lưu bù). */
    private function callLink(array $event): ?string
    {
        return IcsSyncService::callLink(($event['hangoutLink'] ?? '').' '.collect($event['conferenceData']['entryPoints'] ?? [])->pluck('uri')->implode(' '));
    }

    /** Gọi Calendar API bằng kết nối của $user; lỗi thành 422 đọc được, không lưu gì. @param list<int> $ok mã lỗi coi như xong */
    private function send(User $user, callable $call, array $ok = []): Response
    {
        try {
            $res = $call($this->google->client($user, GoogleService::CALENDAR_WRITE_SCOPE));
        } catch (ConnectionException) {
            $this->fail('google', 'Could not reach Google Calendar. Try again.');
        } catch (RuntimeException $e) { // chưa kết nối, mất quyền
            $this->fail('google', $e->getMessage());
        }
        if ($res->failed() && ! in_array($res->status(), $ok, true)) {
            $this->fail('google', 'Google Calendar refused the meeting ('.$res->status().').');
        }

        return $res;
    }

    /** Sửa, hủy: chỉ người lên lịch (sự kiện nằm trên lịch Google của họ), còn quyền Biên tập ở dự án. */
    private function organizer(User $user, ProjectMeeting $pm): void
    {
        $this->editable($user, $pm->project);
        if (! $pm->google_event_id || $pm->user_id !== $user->id) {
            $this->fail('project_id', 'Only the person who scheduled this meeting can change or cancel it.');
        }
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
        $members = $project->users()->get(['users.id', 'users.name', 'users.email'])->keyBy(fn (User $u) => mb_strtolower($u->email));
        $names = $members->map(fn (User $u) => $u->name);
        // sự kiện cùng uid trong lịch của chính người xem: nút Record gắn sự kiện đó (người dự có email)
        $mine = $this->events($rows->pluck('uid')->all(), $project)->whereIn('source_id', $viewer->calendarSources()->pluck('id'))->keyBy(fn ($e) => $e->uid."\n".$e->recurrence_id);
        $tz = $viewer->timezone ?: config('app.timezone');
        $canEdit = $project->isEditableBy($viewer);
        $isOwner = $project->roleOf($viewer) === ProjectMember::OWNER;

        return $rows->map(fn (ProjectMeeting $pm) => [
            'id' => $pm->id,
            'title' => $pm->title,
            'when' => $pm->start_at->copy()->tz($tz)->format('D, M j · H:i').'–'.$pm->end_at->copy()->tz($tz)->format('H:i'),
            'start' => $pm->start_at->toIso8601String(),
            'end' => $pm->end_at->toIso8601String(),
            'link' => $pm->conference_url,
            'call' => (bool) $pm->conference_url,
            'by' => $pm->user?->name, // cột Organizer: người lên lịch hoặc người gắn vào
            'scheduled' => (bool) $pm->google_event_id,
            'people' => collect(explode(',', (string) $pm->attendee_emails))->filter()->map(fn ($e) => $names[$e] ?? IcsSyncService::noEmail($e))->unique()->values()->all(),
            'event' => $mine[$pm->uid."\n".$pm->recurrence_id]->id ?? null,
            // cách A: sửa, hủy chỉ người lên lịch; bỏ khỏi dự án: Biên tập với cuộc họp gắn vào, Chủ dự án với mọi cuộc họp
            'canEdit' => $mineToEdit = $canEdit && $pm->google_event_id && $pm->user_id === $viewer->id,
            'canRemove' => $canEdit && ! $mineToEdit && (! $pm->google_event_id || $isOwner),
            // hộp Edit mở lại với dữ liệu cũ, theo múi giờ người lên lịch (chính người xem)
            'form' => $mineToEdit ? [
                'title' => $pm->title, 'date' => $pm->start_at->copy()->tz($tz)->toDateString(),
                'start' => $pm->start_at->copy()->tz($tz)->format('H:i'), 'end' => $pm->end_at->copy()->tz($tz)->format('H:i'),
                'guests' => collect(explode(',', (string) $pm->attendee_emails))->map(fn ($e) => $members[$e]->id ?? null)->filter()->reject(fn ($id) => $id === $viewer->id)->values()->all(),
                'meet' => (bool) $pm->conference_url, 'agenda' => (string) $pm->agenda,
            ] : null,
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
