<?php

namespace Tests\Feature\Calendars;

use App\Models\CalendarSource;
use App\Models\GoogleConnection;
use App\Models\User;
use App\Services\GoogleCalendarService;
use App\Services\GoogleService;
use App\Services\IcsSyncService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/** 2026-11-27, Google Calendar hai chiều, chiều vào: chọn lịch từ danh sách, đọc sự kiện qua Calendar API, chặn trùng với link iCal. */
class GoogleCalendarTest extends TestCase
{
    use RefreshDatabase;

    const ICAL = 'https://calendar.google.com/calendar/ical/me%40gmail.com/private-abc/basic.ics';

    private User $me;

    protected function setUp(): void
    {
        parent::setUp();
        Http::preventStrayRequests();
        $this->me = User::factory()->create(['timezone' => 'Asia/Ho_Chi_Minh']);
        GoogleConnection::create(['user_id' => $this->me->id, 'email' => 'me@gmail.com', 'refresh_token' => 'rt', 'access_token' => 'at',
            'expires_at' => now()->addHour(), 'scopes' => implode(' ', GoogleService::SCOPES)]);
    }

    private function list(): array
    {
        return ['items' => [
            ['id' => 'team@group.calendar.google.com', 'summary' => 'Team'],
            ['id' => 'me@gmail.com', 'summary' => 'me@gmail.com', 'summaryOverride' => 'Phan Johnny', 'primary' => true],
        ]];
    }

    private array $items = [];

    private int $status = 200;

    /** Http::fake gọi lần hai không thay stub cũ: stub đọc $items, $status lúc trả lời để đổi giữa chừng. */
    private function fake(array $events, int $status = 200): void
    {
        [$this->items, $this->status] = [$events, $status];
        Http::fake([
            GoogleCalendarService::API.'/users/me/calendarList*' => fn () => Http::response($this->list()),
            GoogleCalendarService::API.'/calendars/*' => fn () => Http::response($this->status === 200 ? ['items' => $this->items] : ['error' => ['code' => $this->status]], $this->status),
        ]);
    }

    private function at(int $days, string $time = '10:00'): string
    {
        return now('Asia/Ho_Chi_Minh')->addDays($days)->format('Y-m-d')."T$time:00+07:00";
    }

    private function events(): array
    {
        return [
            ['iCalUID' => 'call@google.com', 'summary' => 'Design review', 'start' => ['dateTime' => $this->at(1)], 'end' => ['dateTime' => $this->at(1, '11:00')],
                'hangoutLink' => 'https://meet.google.com/abc-defg-hij', 'description' => '<b>Agenda</b> &amp; notes',
                'organizer' => ['email' => 'boss@x.com', 'displayName' => 'Boss'],
                'attendees' => [['email' => 'Boss@x.com', 'organizer' => true], ['email' => 'me@gmail.com', 'self' => true, 'responseStatus' => 'accepted'],
                    ['email' => 'room@resource.calendar.google.com', 'resource' => true]]],
            ['iCalUID' => 'trip@google.com', 'summary' => 'Trip', 'start' => ['date' => now('Asia/Ho_Chi_Minh')->addDays(2)->toDateString()],
                'end' => ['date' => now('Asia/Ho_Chi_Minh')->addDays(4)->toDateString()]],
            ['iCalUID' => 'gone@google.com', 'status' => 'cancelled', 'summary' => 'Gone', 'start' => ['dateTime' => $this->at(1)]],
            ['iCalUID' => 'no@google.com', 'summary' => 'Declined', 'start' => ['dateTime' => $this->at(1)], 'end' => ['dateTime' => $this->at(1, '12:00')],
                'attendees' => [['email' => 'me@gmail.com', 'self' => true, 'responseStatus' => 'declined']]],
            ['iCalUID' => 'home@google.com', 'eventType' => 'workingLocation', 'summary' => 'Home', 'start' => ['date' => now()->toDateString()]],
            ['iCalUID' => 'k@google.com', 'summary' => 'Write ERD', 'start' => ['dateTime' => $this->at(1)], 'end' => ['dateTime' => $this->at(1, '12:00')],
                'extendedProperties' => ['private' => [GoogleCalendarService::MARK => 'block:1']]],
        ];
    }

    public function test_calendar_list_marks_calendars_already_added_by_ical_link(): void
    {
        $this->fake([]);
        $this->me->calendarSources()->create(['name' => 'Old link', 'url' => self::ICAL, 'kind' => 'event']);

        $this->actingAs($this->me)->getJson('/calendar-sources/google')->assertOk()->assertExactJson([
            ['id' => 'me@gmail.com', 'name' => 'Phan Johnny', 'primary' => true, 'added' => true], // lịch chính đầu tiên
            ['id' => 'team@group.calendar.google.com', 'name' => 'Team', 'primary' => false, 'added' => false],
        ]);
        Http::assertSent(fn (Request $r) => $r->hasHeader('Authorization', 'Bearer at'));
    }

    public function test_calendar_list_without_calendar_access_explains_how_to_allow_it(): void
    {
        $this->me->googleConnection->update(['scopes' => GoogleService::MEET_SCOPE]);
        $this->actingAs($this->me)->getJson('/calendar-sources/google')->assertStatus(422)->assertJsonPath('errors.google.0', fn ($m) => str_contains($m, 'Settings › Integrations'));
        Http::assertNothingSent();
    }

    public function test_a_google_calendar_is_read_through_the_api(): void
    {
        $this->fake($this->events());

        $row = $this->actingAs($this->me)->postJson('/calendar-sources', ['name' => 'Team', 'google_calendar_id' => 'team@group.calendar.google.com'])
            ->assertCreated()->assertJsonPath('host', 'Google Calendar')->assertJsonPath('google', true)->json();

        $source = CalendarSource::find($row['id']);
        $this->assertNull($source->url);
        $events = $source->events()->orderBy('start_at')->get()->keyBy('uid');
        $this->assertSame(['call@google.com', 'trip@google.com'], $events->keys()->all()); // bỏ đã hủy, đã từ chối, sự kiện Kairo ghi
        $call = $events['call@google.com'];
        $this->assertSame([true, 'https://meet.google.com/abc-defg-hij', 'Agenda & notes', 'Boss'], [$call->is_meeting, $call->conference_url, $call->description, $call->organizer]);
        $this->assertSame('boss@x.com,me@gmail.com,room@resource.calendar.google.com', $call->attendee_emails);
        $this->assertSame('Boss, me, room', $call->attendees); // không có tên thì phần trước @: email không ra giao diện
        $this->assertSame(now('Asia/Ho_Chi_Minh')->addDays(1)->format('Y-m-d').' 03:00', $call->start_at->format('Y-m-d H:i'));
        $trip = $events['trip@google.com'];
        $this->assertTrue($trip->all_day);
        $this->assertSame('17:00', $trip->start_at->format('H:i')); // nửa đêm giờ Việt Nam
        $this->assertFalse($trip->is_meeting);
        Http::assertSent(fn (Request $r) => str_contains($r->url(), '/calendars/team%40group.calendar.google.com/events') && $r['singleEvents'] === 'true');
    }

    public function test_one_google_calendar_is_added_once_by_link_or_by_api(): void
    {
        $this->fake([]);
        $this->actingAs($this->me)->postJson('/calendar-sources', ['name' => 'Main', 'google_calendar_id' => 'me@gmail.com'])->assertCreated();

        $this->postJson('/calendar-sources', ['name' => 'Again', 'url' => self::ICAL])->assertStatus(422)
            ->assertJsonPath('errors.url.0', 'This calendar is already added as ‘Main’.');
        $this->postJson('/calendar-sources', ['name' => 'Again', 'google_calendar_id' => 'me@gmail.com'])->assertStatus(422)
            ->assertJsonValidationErrors('google_calendar_id');
        $this->postJson('/calendar-sources', ['name' => 'Stranger', 'google_calendar_id' => 'someone@else.com'])->assertStatus(422)
            ->assertJsonPath('errors.google_calendar_id.0', 'This Google calendar is not in your calendar list.');
        $this->postJson('/calendar-sources', ['name' => 'Both', 'url' => self::ICAL, 'google_calendar_id' => 'me@gmail.com'])->assertJsonValidationErrors('url');
        $this->assertSame(1, $this->me->calendarSources()->count());
    }

    public function test_a_failed_google_sync_keeps_the_earlier_events(): void
    {
        $this->fake($this->events());
        $this->actingAs($this->me)->postJson('/calendar-sources', ['name' => 'Team', 'google_calendar_id' => 'team@group.calendar.google.com']);
        $source = CalendarSource::first();

        $this->fake([], 404);
        $this->assertFalse(app(IcsSyncService::class)->sync($source));
        $this->assertSame(2, $source->events()->count());
        $this->assertStringContainsString('no longer exists', $source->fresh()->last_error);

        $this->me->googleConnection->update(['scopes' => GoogleService::MEET_SCOPE]); // bỏ quyền lịch
        app(IcsSyncService::class)->sync($source);
        $this->assertStringContainsString('Connect Google in Settings › Integrations', $source->fresh()->last_error);
    }

    public function test_a_google_ical_source_switches_to_the_api_and_keeps_its_events(): void
    {
        $source = $this->me->calendarSources()->create(['name' => 'Phan Johnny', 'url' => self::ICAL, 'kind' => 'event']);
        $other = $this->me->calendarSources()->create(['name' => 'Moodle', 'url' => 'https://93.184.216.34/export.ics', 'kind' => 'event']);
        $kept = $source->events()->create(['uid' => 'call@google.com', 'recurrence_id' => '', 'title' => 'Old title', 'start_at' => now()->addDay()]);
        $kept->update(['hidden_at' => now()]);
        $source->events()->create(['uid' => 'gone@ical', 'recurrence_id' => '', 'title' => 'Gone', 'start_at' => now()->addDay()]);
        $this->fake($this->events());

        $this->actingAs($this->me)->getJson('/calendar-sources')->assertJsonPath('0.switchable', false)->assertJsonPath('1.switchable', true);
        $this->postJson("/calendar-sources/{$other->id}/google")->assertStatus(422); // không phải lịch Google
        $this->postJson("/calendar-sources/{$source->id}/google")->assertOk()->assertJsonPath('host', 'Google Calendar')->assertJsonPath('switchable', false);

        $source->refresh();
        $this->assertSame(['me@gmail.com', null], [$source->google_calendar_id, $source->url]);
        $same = $source->events()->where('uid', 'call@google.com')->first();
        $this->assertSame([$kept->id, 'Design review'], [$same->id, $same->title]); // cùng dòng, nội dung mới
        $this->assertNotNull($same->hidden_at);
        $this->assertFalse($source->events()->where('uid', 'gone@ical')->exists());

        $stranger = User::factory()->create();
        $this->actingAs($stranger)->postJson("/calendar-sources/{$other->id}/google")->assertForbidden();
    }

    public function test_switching_fails_without_changes_when_the_calendar_is_not_in_the_list(): void
    {
        $source = $this->me->calendarSources()->create(['name' => 'Friend', 'url' => str_replace('me%40gmail.com', 'friend%40gmail.com', self::ICAL), 'kind' => 'event']);
        $this->fake([]);

        $this->actingAs($this->me)->postJson("/calendar-sources/{$source->id}/google")->assertStatus(422)
            ->assertJsonPath('errors.google.0', fn ($m) => str_contains($m, 'not in the calendar list'));
        $this->assertNull($source->fresh()->google_calendar_id);
    }

    /** Khóa sự kiện của API trùng của ICS (cả lần lặp) để nguồn iCal chuyển sang API giữ nguyên dòng. */
    public function test_event_keys_match_the_ical_feed_for_recurring_events(): void
    {
        $day = now()->addDays(1)->format('Ymd');
        $ics = "BEGIN:VCALENDAR\r\nVERSION:2.0\r\nPRODID:t\r\n"
            ."BEGIN:VEVENT\r\nUID:weekly@google.com\r\nDTSTART:{$day}T020000Z\r\nDTEND:{$day}T030000Z\r\nRRULE:FREQ=WEEKLY;COUNT=2\r\nSUMMARY:Standup\r\nEND:VEVENT\r\n"
            ."BEGIN:VEVENT\r\nUID:allday@google.com\r\nDTSTART;VALUE=DATE:{$day}\r\nDTEND;VALUE=DATE:".now()->addDays(2)->format('Ymd')."\r\nRRULE:FREQ=DAILY;COUNT=2\r\nSUMMARY:Off\r\nEND:VEVENT\r\n"
            ."END:VCALENDAR\r\n";
        $fromIcs = array_keys(app(IcsSyncService::class)->parse($ics, 'Asia/Ho_Chi_Minh'));

        $when = fn (int $d, string $t) => now()->addDays($d)->format('Y-m-d')."T$t:00Z";
        $date = fn (int $d) => now()->addDays($d)->toDateString();
        $api = [];
        foreach ([1, 8] as $d) {
            $api[] = ['iCalUID' => 'weekly@google.com', 'recurringEventId' => 'w', 'originalStartTime' => ['dateTime' => $when($d, '02:00')],
                'start' => ['dateTime' => $when($d, '02:00')], 'end' => ['dateTime' => $when($d, '03:00')], 'summary' => 'Standup'];
        }
        foreach ([1, 2] as $d) {
            $api[] = ['iCalUID' => 'allday@google.com', 'recurringEventId' => 'a', 'originalStartTime' => ['date' => $date($d)],
                'start' => ['date' => $date($d)], 'end' => ['date' => $date($d + 1)], 'summary' => 'Off'];
        }
        $this->fake($api);
        $fromApi = array_keys(app(GoogleCalendarService::class)->events($this->me, 'me@gmail.com'));

        sort($fromIcs);
        sort($fromApi);
        $this->assertCount(4, $fromApi);
        $this->assertSame($fromIcs, $fromApi);
    }
}
