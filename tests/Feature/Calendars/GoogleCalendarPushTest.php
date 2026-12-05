<?php

namespace Tests\Feature\Calendars;

use App\Jobs\PushGoogleCalendar;
use App\Models\GoogleConnection;
use App\Models\Task;
use App\Models\TimeBlock;
use App\Models\User;
use App\Services\AuditService;
use App\Services\GoogleCalendarPushService;
use App\Services\GoogleCalendarService;
use App\Services\GoogleService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

/** 2026-11-27, Google Calendar hai chiều, chiều ra: hạn (Due) của việc lên lịch chính, chỉ đụng sự kiện có dấu Kairo. */
class GoogleCalendarPushTest extends TestCase
{
    use RefreshDatabase;

    private User $me;

    private array $remote = [];

    private bool $down = false; // Google trả 503 (Http::fake gọi lần hai không thay stub cũ)

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        $this->me = User::factory()->create(['timezone' => 'Asia/Ho_Chi_Minh']);
        GoogleConnection::create(['user_id' => $this->me->id, 'email' => 'me@gmail.com', 'refresh_token' => 'rt', 'access_token' => 'at',
            'expires_at' => now()->addHour(), 'scopes' => implode(' ', GoogleService::SCOPES), 'push_calendar' => true]);
        Http::fake([
            GoogleCalendarService::API.'/users/me/calendarList*' => Http::response(['items' => [['id' => 'me@gmail.com', 'summary' => 'Me', 'primary' => true]]]),
            GoogleCalendarService::API.'/calendars/primary/events*' => fn (Request $r) => $this->down ? Http::response([], 503)
                : ($r->method() === 'GET' ? Http::response(['items' => $this->remote]) : Http::response(['id' => 'new'])),
            GoogleCalendarService::API.'/calendars/me%40gmail.com/events*' => Http::response(['items' => []]),
        ]);
    }

    private function task(array $attrs = []): Task
    {
        return Task::create($attrs + ['title' => 'Write ERD', 'creator_id' => $this->me->id, 'assignee_id' => $this->me->id, 'status' => Task::TODO]);
    }

    private function sent(string $method): array
    {
        return Http::recorded(fn (Request $r) => $r->method() === $method && str_contains($r->url(), '/calendars/primary/events'))->map(fn ($p) => $p[0])->values()->all();
    }

    public function test_only_due_dates_of_open_tasks_are_written(): void
    {
        Queue::fake();
        $timed = $this->task(['due_at' => now()->addDays(2)->setTime(9, 0)]);
        $allDay = $this->task(['title' => 'Report', 'due_at' => now('Asia/Ho_Chi_Minh')->addDays(3)->setTime(23, 59, 59)->utc()]);
        $this->task(['title' => 'Done', 'status' => Task::DONE, 'due_at' => now()->addDay()]);
        $this->task(['title' => 'Far', 'due_at' => now()->addDays(200)]);
        $this->task(['title' => 'Planned by day only', 'planned_on' => now()->addDay()->toDateString()]);
        TimeBlock::create(['task_id' => $timed->id, 'user_id' => $this->me->id, 'start_at' => now()->addDay()->setTime(7, 0), 'end_at' => now()->addDay()->setTime(8, 30)]);
        $trashed = $this->task(['title' => 'Trashed', 'due_at' => now()->addDay()]);
        app(AuditService::class)->batch(fn () => $trashed->delete());

        $want = app(GoogleCalendarPushService::class)->desired($this->me);

        $this->assertEqualsCanonicalizing(["due:$timed->id", "due:$allDay->id"], array_keys($want)); // Planned không ghi (người dùng chốt)
        $d = $want["due:$timed->id"];
        $this->assertSame(['Due: Write ERD', 'transparent', false], [$d['summary'], $d['transparency'], $d['reminders']['useDefault']]); // hạn không chiếm giờ
        $this->assertSame(now()->addDays(2)->setTime(9, 0)->tz('Asia/Ho_Chi_Minh')->toRfc3339String(), $d['end']['dateTime']); // kết thúc đúng giờ hạn
        $this->assertSame(now()->addDays(2)->setTime(8, 45)->tz('Asia/Ho_Chi_Minh')->toRfc3339String(), $d['start']['dateTime']);
        $this->assertSame(["due:$timed->id", '1'], [$d['extendedProperties']['private'][GoogleCalendarService::MARK], $d['extendedProperties']['private']['kairoApp']]);
        $this->assertStringContainsString("/my-tasks?task=$timed->id", $d['description']);
        $day = now('Asia/Ho_Chi_Minh')->addDays(3);
        $this->assertSame([['date' => $day->toDateString()], ['date' => $day->copy()->addDay()->toDateString()]], [$want["due:$allDay->id"]['start'], $want["due:$allDay->id"]['end']]); // cả ngày
    }

    public function test_reconcile_adds_changes_and_removes_only_kairo_events(): void
    {
        Queue::fake();
        $t = $this->task(['due_at' => now()->addDays(2)->setTime(9, 0)]);
        $new = $this->task(['title' => 'New', 'due_at' => now()->addDays(3)]);
        $want = app(GoogleCalendarPushService::class)->desired($this->me);
        $mark = fn ($key, $h) => ['extendedProperties' => ['private' => [GoogleCalendarService::MARK => $key, 'kairoApp' => '1', 'h' => $h]]];
        $this->remote = [
            ['id' => 'e1', 'start' => ['dateTime' => now()->addDays(2)->setTime(8, 45)->tz('America/New_York')->toRfc3339String()]] + $want["due:$t->id"], // đúng rồi (giờ ghi theo múi khác): không gọi
            ['id' => 'e2'] + $mark('due:999', 'x'), // việc đã xóa hay đã xong
            ['id' => 'e3', 'summary' => 'My dentist'], // sự kiện của người dùng (lọt vào kết quả cũng không bị đụng)
        ];

        $this->assertSame([1, 0, 1], app(GoogleCalendarPushService::class)->reconcile($this->me));

        $this->assertSame("due:$new->id", $this->sent('POST')[0]['extendedProperties']['private'][GoogleCalendarService::MARK]);
        $this->assertCount(1, $deleted = $this->sent('DELETE'));
        $this->assertStringEndsWith('/events/e2', $deleted[0]->url());
        $this->assertSame([], $this->sent('PUT'));
        $this->assertTrue(collect($this->sent('GET'))->contains(fn (Request $r) => $r['privateExtendedProperty'] === 'kairoApp=1'));

        // Kairo luôn thắng: người dùng kéo sự kiện sang ngày khác trên Google (băm không đổi) thì bị trả về
        $this->remote[0]['start'] = ['dateTime' => now()->addDays(3)->toRfc3339String()];
        app(GoogleCalendarPushService::class)->reconcile($this->me);
        $this->assertStringEndsWith('/events/e1', $this->sent('PUT')[0]->url());
        $this->assertSame($want["due:$t->id"]['start'], $this->sent('PUT')[0]['start']);
    }

    public function test_locked_accounts_are_not_written_to_google(): void // BR16.03
    {
        Queue::fake();
        $this->task(['due_at' => now()->addDay()]);
        $this->me->forceFill(['is_locked' => true])->save();

        $this->artisan('calendar:push')->expectsOutputToContain('Reconciled 0')->assertSuccessful();
        app()->call([new PushGoogleCalendar($this->me->id), 'handle']);

        Http::assertNothingSent();
    }

    public function test_changes_queue_one_push_only_for_people_who_turned_it_on(): void
    {
        config(['queue.default' => 'database']); // như máy chủ: hàng đợi có trễ; sync chạy sau khi trả lời
        Queue::fake();
        $t = $this->task(['due_at' => now()->addDay()]);
        Queue::assertPushed(PushGoogleCalendar::class, fn ($job) => $job->userId === $this->me->id && $job->delay !== null);

        Queue::fake();
        TimeBlock::create(['task_id' => $t->id, 'user_id' => $this->me->id, 'start_at' => now()->addHour(), 'end_at' => now()->addHours(2)]);
        Queue::assertNothingPushed(); // Planned không ghi lên Google

        $other = User::factory()->create();
        Queue::fake();
        Task::create(['title' => 'Theirs', 'creator_id' => $other->id, 'assignee_id' => $other->id, 'status' => Task::TODO, 'due_at' => now()->addDay()]);
        Queue::assertNothingPushed();
    }

    public function test_turning_on_switches_the_main_calendar_ical_source_and_turning_off_removes_kairo_events(): void
    {
        config(['queue.default' => 'database']); // hàng đợi sync chạy job sau khi trả lời, Queue::fake không thấy
        Queue::fake();
        $this->me->googleConnection->update(['push_calendar' => false]);
        $source = $this->me->calendarSources()->create(['name' => 'Main', 'url' => 'https://calendar.google.com/calendar/ical/me%40gmail.com/private-x/basic.ics', 'kind' => 'event']);
        $t = $this->task(['due_at' => now()->addDays(2)]);

        $this->actingAs($this->me)->from('/settings/apps')->post('/google/calendar-push', ['on' => 1])->assertRedirect('/settings/apps')
            ->assertSessionHas('status', fn ($s) => str_contains($s, 'adding'));
        $this->assertTrue($this->me->googleConnection->fresh()->push_calendar);
        Queue::assertPushed(PushGoogleCalendar::class); // ghi trong job: nhiều sự kiện thì lâu hơn một request
        $this->assertSame('me@gmail.com', $source->fresh()->google_calendar_id); // không còn đọc lại sự kiện Kairo qua file iCal

        $this->remote = [['id' => 'e9', 'extendedProperties' => ['private' => [GoogleCalendarService::MARK => "due:$t->id", 'kairoApp' => '1', 'h' => 'h']]]];
        $this->post('/google/calendar-push', ['on' => 0])->assertSessionHas('status', 'Removed 1 Kairo events from Google Calendar.');
        $this->assertFalse($this->me->googleConnection->fresh()->push_calendar);
    }

    public function test_a_failed_turn_off_stays_on_and_a_failed_disconnect_keeps_google(): void
    {
        $this->down = true;

        $this->actingAs($this->me)->post('/google/calendar-push', ['on' => 0])->assertSessionHas('status.kind', 'error');
        $this->assertTrue($this->me->googleConnection->fresh()->push_calendar); // còn bật để dọn được lần sau

        $this->delete('/google')->assertSessionHas('status.kind', 'error');
        $this->assertNotNull($this->me->fresh()->googleConnection);
        Http::assertNotSent(fn (Request $r) => $r->url() === GoogleService::REVOKE_URL);
    }

    public function test_the_main_calendar_ical_link_cannot_be_added_while_kairo_writes_to_it(): void
    {
        $this->actingAs($this->me)->postJson('/calendar-sources', ['name' => 'Main', 'url' => 'https://calendar.google.com/calendar/ical/me%40gmail.com/private-x/basic.ics'])
            ->assertStatus(422)->assertJsonPath('errors.url.0', fn ($m) => str_contains($m, 'My Google calendars'));
    }

    public function test_turning_on_needs_write_access(): void
    {
        $this->me->googleConnection->update(['push_calendar' => false, 'scopes' => GoogleService::CALENDAR_READ_SCOPE]);
        $this->actingAs($this->me)->post('/google/calendar-push', ['on' => 1])->assertSessionHas('status.kind', 'error');
        $this->assertFalse($this->me->googleConnection->fresh()->push_calendar);
        Http::assertNothingSent();
    }

    public function test_disconnecting_removes_kairo_events_first(): void
    {
        Http::fake([GoogleService::REVOKE_URL => Http::response([])]);
        $this->remote = [['id' => 'e5', 'extendedProperties' => ['private' => [GoogleCalendarService::MARK => 'due:1', 'kairoApp' => '1', 'h' => 'h']]]];

        $this->actingAs($this->me)->delete('/google')->assertSessionHas('status', 'Google disconnected');

        $this->assertCount(1, $this->sent('DELETE'));
        $this->assertNull($this->me->fresh()->googleConnection);
    }
}
