<?php

namespace Tests\Feature\Meetings;

use App\Models\CalendarEvent;
use App\Models\GoogleConnection;
use App\Models\Meeting;
use App\Models\Project;
use App\Models\ProjectMeeting;
use App\Models\ProjectMember;
use App\Models\User;
use App\Services\GoogleService;
use App\Services\MeetingScheduleService;
use App\Services\ProjectService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/** 2026-12-02, BR08.11: Schedule meeting của dự án, Upcoming của dự án, Add to project, Record và Meet tự gắn dự án. */
class MeetingScheduleTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private User $editor;

    private User $viewer;

    private User $outsider;

    private Project $project;

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        Carbon::setTestNow('2026-12-02 08:00:00');
        $this->owner = User::factory()->create(['name' => 'Lan Nguyen', 'email' => 'lan@kairo.test', 'timezone' => 'Asia/Ho_Chi_Minh']);
        $this->editor = User::factory()->create(['name' => 'Quan Tran', 'email' => 'quan@kairo.test', 'timezone' => 'UTC']);
        $this->viewer = User::factory()->create(['name' => 'Phat Le', 'email' => 'phat@kairo.test', 'timezone' => 'UTC']);
        $this->outsider = User::factory()->create(['timezone' => 'UTC']);
        $this->project = app(ProjectService::class)->create($this->owner, 'IS207');
        $this->project->members()->createMany([
            ['user_id' => $this->editor->id, 'role' => ProjectMember::EDITOR],
            ['user_id' => $this->viewer->id, 'role' => ProjectMember::VIEWER],
        ]);
    }

    private function connect(User $u, string $scopes = GoogleService::CALENDAR_WRITE_SCOPE): void
    {
        GoogleConnection::create(['user_id' => $u->id, 'email' => 'g-'.$u->email, 'scopes' => $scopes, 'refresh_token' => 'rt', 'access_token' => 'at', 'expires_at' => now()->addHour()]);
    }

    private function fakeGoogle(): void
    {
        Http::fake(['www.googleapis.com/calendar/v3/*' => Http::response(['id' => 'ev1', 'iCalUID' => 'ev1@google.com', 'hangoutLink' => 'https://meet.google.com/abc-defg-hij'])]);
    }

    private function input(array $over = []): array
    {
        return $over + ['project_id' => $this->project->id, 'title' => 'Weekly sync', 'date' => '2026-12-03', 'start' => '14:00', 'end' => '15:00',
            'guests' => [$this->editor->id, $this->viewer->id], 'meet' => true, 'agenda' => 'Chapter 3'];
    }

    public function test_schedule_puts_the_meeting_on_google_and_in_the_project(): void
    {
        $this->connect($this->owner);
        $this->fakeGoogle();

        $this->actingAs($this->owner)->postJson('/meetings/schedule', $this->input())->assertCreated()
            ->assertJsonPath('upcoming.title', 'Weekly sync')->assertJsonPath('upcoming.when', 'Thu, Dec 3 · 14:00–15:00')
            ->assertJsonPath('upcoming.link', 'https://meet.google.com/abc-defg-hij')->assertJsonPath('upcoming.people', ['Lan Nguyen', 'Quan Tran', 'Phat Le']);

        Http::assertSent(function (Request $r) {
            $b = $r->data();

            return str_contains($r->url(), '/calendars/primary/events?conferenceDataVersion=1&sendUpdates=all') && $r->method() === 'POST'
                && $b['start'] === ['dateTime' => '2026-12-03T14:00:00+07:00', 'timeZone' => 'Asia/Ho_Chi_Minh']
                && array_column($b['attendees'], 'email') === ['quan@kairo.test', 'phat@kairo.test']
                && $b['conferenceData']['createRequest']['conferenceSolutionKey']['type'] === 'hangoutsMeet'
                && $b['extendedProperties']['private'][MeetingScheduleService::PROJECT_MARK] === (string) $this->project->id
                && str_starts_with($b['description'], "Chapter 3\n\nKairo project “IS207”: ");
        });
        $pm = ProjectMeeting::sole();
        $this->assertSame(['ev1@google.com', '2026-12-03 07:00:00'], [$pm->uid, $pm->start_at->format('Y-m-d H:i:s')]);

        // mọi thành viên thấy ở Upcoming của dự án; Viewer không bỏ được
        $this->actingAs($this->viewer)->getJson("/meetings?project={$this->project->id}")->assertOk()
            ->assertJsonPath('upcoming.0.title', 'Weekly sync')->assertJsonPath('upcoming.0.by', 'Lan Nguyen')->assertJsonPath('upcoming.0.canRemove', false)
            ->assertJsonPath('canSchedule', false);
        $this->actingAs($this->outsider)->getJson("/meetings?project={$this->project->id}")->assertForbidden();
    }

    public function test_schedule_checks_rights_guests_time_and_google(): void
    {
        Http::fake(['*' => Http::response(['error' => ['message' => 'no']], 403)]);
        // chưa kết nối Google
        $this->actingAs($this->owner)->postJson('/meetings/schedule', $this->input())->assertUnprocessable()->assertJsonValidationErrors('google');
        $this->connect($this->owner, GoogleService::MEET_SCOPE); // có kết nối nhưng không có quyền ghi lịch
        $this->actingAs($this->owner)->postJson('/meetings/schedule', $this->input())->assertJsonValidationErrors('google');
        GoogleConnection::where('user_id', $this->owner->id)->update(['scopes' => GoogleService::CALENDAR_WRITE_SCOPE]);

        $this->actingAs($this->owner)->postJson('/meetings/schedule', $this->input(['guests' => [$this->outsider->id]]))->assertJsonValidationErrors('guests');
        $this->actingAs($this->owner)->postJson('/meetings/schedule', $this->input(['end' => '13:30']))->assertJsonValidationErrors('end');
        $this->actingAs($this->owner)->postJson('/meetings/schedule', $this->input(['date' => '2026-12-01']))->assertJsonValidationErrors('start');
        $this->connect($this->viewer);
        $this->actingAs($this->viewer)->postJson('/meetings/schedule', $this->input())->assertJsonValidationErrors('project_id');
        $this->actingAs($this->outsider)->postJson('/meetings/schedule', $this->input())->assertForbidden();
        Http::assertNothingSent();
        $this->assertSame(0, ProjectMeeting::count());

        $this->actingAs($this->owner)->postJson('/meetings/schedule', $this->input())->assertJsonValidationErrors(['google' => 'Google Calendar refused the meeting (403).']);
    }

    public function test_upcoming_follows_the_synced_event_and_editors_can_remove_it(): void
    {
        $pm = ProjectMeeting::create(['project_id' => $this->project->id, 'user_id' => $this->owner->id, 'uid' => 'u1', 'title' => 'Old name',
            'start_at' => now()->addDay(), 'end_at' => now()->addDay()->addHour()]);
        // người dự đồng bộ lịch: sự kiện dời giờ ở Google thì dự án thấy giờ mới
        $this->editor->calendarSources()->create(['name' => 'Work', 'url' => 'https://93.184.216.34/c.ics', 'color' => '1'])->events()->create([
            'uid' => 'u1', 'title' => 'New name', 'start_at' => now()->addDays(2), 'end_at' => now()->addDays(2)->addHour(), 'is_meeting' => true]);

        $this->actingAs($this->owner)->getJson("/meetings?project={$this->project->id}")
            ->assertJsonPath('upcoming.0.title', 'New name')->assertJsonPath('upcoming.0.start', now()->addDays(2)->toIso8601String())->assertJsonPath('upcoming.0.event', null);
        $this->actingAs($this->editor)->getJson("/meetings?project={$this->project->id}")->assertJsonPath('upcoming.0.event', CalendarEvent::sole()->id);

        $this->actingAs($this->viewer)->deleteJson("/meetings/upcoming/{$pm->id}")->assertUnprocessable();
        $this->actingAs($this->outsider)->deleteJson("/meetings/upcoming/{$pm->id}")->assertForbidden();
        $this->actingAs($this->editor)->deleteJson("/meetings/upcoming/{$pm->id}")->assertNoContent();
        $this->assertSame(0, ProjectMeeting::count());
    }

    public function test_add_to_project_from_my_tasks_and_record_goes_to_the_project(): void
    {
        $event = $this->editor->calendarSources()->create(['name' => 'Work', 'url' => 'https://93.184.216.34/c.ics', 'color' => '1'])->events()->create([
            'uid' => 'u2', 'title' => 'Demo', 'start_at' => now()->addMinutes(3), 'end_at' => now()->addHour(), 'is_meeting' => true,
            'attendees' => 'Quan Tran, Lan Nguyen', 'attendee_emails' => 'quan@kairo.test,lan@kairo.test', 'conference_url' => 'https://meet.google.com/xyz-abcd-efg']);

        $this->actingAs($this->owner)->postJson('/meetings/upcoming', ['calendar_event_id' => $event->id, 'project_id' => $this->project->id])->assertNotFound(); // lịch người khác
        $this->actingAs($this->editor)->postJson('/meetings/upcoming', ['calendar_event_id' => $event->id, 'project_id' => $this->project->id])->assertOk()
            ->assertJsonPath('project.name', 'IS207');
        $this->actingAs($this->editor)->getJson('/meetings')->assertJsonPath('upcoming.0.project.name', 'IS207');
        $this->actingAs($this->owner)->getJson("/meetings?project={$this->project->id}")->assertJsonPath('upcoming.0.title', 'Demo')
            ->assertJsonPath('upcoming.0.people', ['Quan Tran', 'Lan Nguyen']);

        // Record ở Upcoming của My tasks: tự vào dự án
        $this->actingAs($this->editor)->postJson('/meetings/record', ['calendar_event_id' => $event->id])->assertCreated();
        $this->assertSame([$this->project->id, 'Demo'], [Meeting::sole()->project_id, Meeting::sole()->title]);
    }

    public function test_record_from_project_upcoming_uses_the_planned_meeting(): void
    {
        $pm = ProjectMeeting::create(['project_id' => $this->project->id, 'user_id' => $this->owner->id, 'uid' => 'u3', 'title' => 'Planning',
            'start_at' => now(), 'end_at' => now()->addHour(), 'attendees' => 'Lan Nguyen, Quan Tran']);

        $this->actingAs($this->viewer)->postJson('/meetings/record', ['project_meeting_id' => $pm->id])->assertUnprocessable();
        $this->actingAs($this->outsider)->postJson('/meetings/record', ['project_meeting_id' => $pm->id])->assertForbidden();
        $this->actingAs($this->editor)->postJson('/meetings/record', ['project_meeting_id' => $pm->id])->assertCreated();
        $m = Meeting::sole();
        $this->assertSame([$this->project->id, 'Planning', ['Lan Nguyen', 'Quan Tran']], [$m->project_id, $m->title, $m->attendees]);
    }

    public function test_meet_transcript_of_a_planned_meeting_goes_to_the_project_once(): void
    {
        ProjectMeeting::create(['project_id' => $this->project->id, 'user_id' => $this->owner->id, 'uid' => 'u4', 'title' => 'Sync',
            'start_at' => now(), 'end_at' => now()->addHour(), 'conference_url' => 'https://meet.google.com/abc-defg-hij']);
        $s = app(MeetingScheduleService::class);

        $this->assertSame($this->project->id, $s->projectFor($this->owner, null, 'abc-defg-hij', now()->addMinutes(5), 'conferenceRecords/r1')?->id);
        $this->assertNull($s->projectFor($this->viewer, null, 'abc-defg-hij', now(), 'conferenceRecords/r1')); // Viewer: không gắn
        $this->assertNull($s->projectFor($this->owner, null, 'abc-defg-hij', now()->addHours(5), 'conferenceRecords/r1')); // khác giờ
        $this->assertNull($s->projectFor($this->owner, null, '%', now(), null)); // mã lạ không khớp mọi dòng
        Meeting::create(['user_id' => $this->owner->id, 'project_id' => $this->project->id, 'source' => 'meet', 'external_id' => 'conferenceRecords/r1',
            'title' => 'Sync', 'status' => 'ready']);
        $this->assertNull($s->projectFor($this->editor, null, 'abc-defg-hij', now(), 'conferenceRecords/r1')); // dự án đã có bản này
    }
}
