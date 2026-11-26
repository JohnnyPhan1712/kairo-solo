<?php

namespace Tests\Feature\Meetings;

use App\Models\GoogleConnection;
use App\Models\InboxNotification;
use App\Models\Meeting;
use App\Models\User;
use App\Services\GoogleService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Sleep;
use Tests\TestCase;

/** 2026-11-26, Meeting bước 5: lệnh meet:import lấy bản chép lời Meet đã xong thành meeting + biên bản. */
class MeetImportTest extends TestCase
{
    use RefreshDatabase;

    private User $me;

    private GoogleConnection $google;

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.gemini.key' => 'k', 'services.google.client_id' => 'cid', 'services.google.client_secret' => 's']);
        Http::preventStrayRequests();
        Sleep::fake();
        $this->me = User::factory()->create(['name' => 'Lan Nguyen', 'timezone' => 'UTC']);
        $this->google = GoogleConnection::create(['user_id' => $this->me->id, 'email' => 'lan@x.com', 'scopes' => GoogleService::MEET_SCOPE, 'refresh_token' => 'rt',
            'access_token' => 'at', 'expires_at' => now()->addHour()]);
    }

    /** Meet API giả: r1 có bản chép lời đã xong, r2 chưa xong, r3 lỗi 403. */
    private function fakeApis(): void
    {
        $start = now()->subHour()->utc()->toIso8601ZuluString();
        $routes = [
            'v2/conferenceRecords?' => ['conferenceRecords' => [
                ['name' => 'conferenceRecords/r1', 'startTime' => $start, 'endTime' => now()->subMinutes(10)->toIso8601ZuluString(), 'space' => 'spaces/s1'],
                ['name' => 'conferenceRecords/r2', 'startTime' => $start, 'endTime' => now()->toIso8601ZuluString(), 'space' => 'spaces/s2'],
                ['name' => 'conferenceRecords/r3', 'startTime' => $start, 'endTime' => now()->toIso8601ZuluString(), 'space' => 'spaces/s3'],
            ]],
            'r1/transcripts?' => ['transcripts' => [['name' => 'conferenceRecords/r1/transcripts/t1', 'state' => 'FILE_GENERATED']]],
            'r2/transcripts?' => ['transcripts' => [['name' => 'conferenceRecords/r2/transcripts/t2', 'state' => 'STARTED']]],
            'r1/participants?' => ['participants' => [
                ['name' => 'conferenceRecords/r1/participants/p1', 'signedinUser' => ['user' => 'users/1', 'displayName' => 'Lan Nguyen']],
                ['name' => 'conferenceRecords/r1/participants/p2', 'anonymousUser' => ['displayName' => 'Guest']],
            ]],
            't1/entries?' => ['transcriptEntries' => [
                ['participant' => 'conferenceRecords/r1/participants/p2', 'text' => 'Second line', 'startTime' => now()->subHour()->addSeconds(65)->toIso8601ZuluString()],
                ['participant' => 'conferenceRecords/r1/participants/p1', 'text' => 'Let us start', 'startTime' => now()->subHour()->addSeconds(3)->toIso8601ZuluString()],
            ]],
            'spaces/s1' => ['meetingCode' => 'abc-defg-hij'],
        ];
        Http::fake(function (Request $r) use ($routes) {
            if (str_contains($r->url(), 'generativelanguage')) {
                return Http::response(['candidates' => [['content' => ['parts' => [['text' => json_encode(['summary' => 'Done.', 'decisions' => [], 'open_questions' => [], 'suggestions' => []])]]]]]]);
            }
            if (str_contains($r->url(), 'r3/')) {
                return Http::response(['error' => ['message' => 'forbidden']], 403);
            }
            foreach ($routes as $part => $body) {
                if (str_contains($r->url(), $part)) {
                    return Http::response($body);
                }
            }

            return Http::response(['error' => 'unexpected '.$r->url()], 500);
        });
    }

    public function test_finished_transcripts_become_meetings_once(): void
    {
        $this->fakeApis();
        $source = $this->me->calendarSources()->create(['name' => 'Work', 'url' => 'https://93.184.216.34/c.ics', 'color' => '1']);
        $event = $source->events()->create(['uid' => 'e1', 'title' => 'Design review', 'start_at' => now()->subHour(), 'end_at' => now(),
            'conference_url' => 'https://meet.google.com/abc-defg-hij']); // bước 15: link họp lưu riêng lúc đồng bộ lịch

        $this->artisan('meet:import')->assertSuccessful()->expectsOutput('1 new meeting(s)');
        $this->artisan('meet:import')->assertSuccessful()->expectsOutput('0 new meeting(s)');

        $m = Meeting::sole();
        $this->assertSame(['conferenceRecords/r1', 'Design review', $event->id, 'ready'], [$m->external_id, $m->title, $m->calendar_event_id, $m->status]);
        $this->assertSame([['s' => 'Lan Nguyen', 't' => 3, 'x' => 'Let us start'], ['s' => 'Guest', 't' => 65, 'x' => 'Second line']], $m->transcript);
        $this->assertSame(['Lan Nguyen', 'Guest'], $m->attendees);
        $this->assertNull($m->project_id);
        $this->assertNotNull($this->google->fresh()->imported_at);
        Http::assertSent(fn (Request $r) => str_contains($r->url(), 'conferenceRecords?') && $r->hasHeader('Authorization', 'Bearer at')
            && str_contains(urldecode($r->url()), 'end_time>="'));
    }

    public function test_revoked_access_asks_to_reconnect_once_and_outages_do_not(): void
    {
        $this->google->update(['expires_at' => now()->subMinute()]);
        Http::fake([GoogleService::TOKEN_URL => Http::sequence()->push(['error' => 'temporarily_unavailable'], 503)->push(['error' => 'invalid_grant'], 400)]);

        $this->artisan('meet:import')->assertSuccessful(); // 503: lỗi tạm, không đòi kết nối lại
        $this->assertFalse($this->google->fresh()->needs_reconnect);
        $this->assertSame(0, InboxNotification::count());

        $this->artisan('meet:import')->assertSuccessful();
        $this->artisan('meet:import')->assertSuccessful(); // đã đánh dấu: bỏ qua, không báo lại
        $this->assertTrue($this->google->fresh()->needs_reconnect);
        $this->assertSame(1, InboxNotification::where('type', 'meeting')->where('data->reconnect', true)->count());
        $this->actingAs($this->me)->get('/inbox')->assertSee('Connect Google Meet again');
    }
}
