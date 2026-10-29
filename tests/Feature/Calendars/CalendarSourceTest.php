<?php

namespace Tests\Feature\Calendars;

use App\Models\CalendarEvent;
use App\Models\CalendarSource;
use App\Models\Task;
use App\Models\User;
use App\Services\AuditService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/** Nguồn lịch .ics: UC25–UC27 (BR24, BR25, NFR04, NFR05, NFR08). */
class CalendarSourceTest extends TestCase
{
    use RefreshDatabase;

    // IP công khai: không cần DNS khi chạy test
    const URL = 'https://93.184.216.34/calendar/export.ics?token=SECRET';

    private User $me;

    protected function setUp(): void
    {
        parent::setUp();
        $this->me = User::factory()->create(['timezone' => 'UTC']);
        Http::preventStrayRequests();
    }

    private function ics(array $events): string
    {
        return "BEGIN:VCALENDAR\r\nVERSION:2.0\r\nPRODID:test\r\n".implode('', $events)."END:VCALENDAR\r\n";
    }

    private function event(string $uid, string $start, string $title, string $extra = ''): string
    {
        return "BEGIN:VEVENT\r\nUID:$uid\r\nDTSTART$start\r\nSUMMARY:$title\r\n{$extra}END:VEVENT\r\n";
    }

    private function at(int $days, string $time = '100000'): string
    {
        return ':'.now()->addDays($days)->format('Ymd')."T{$time}Z";
    }

    private function calendar(): string
    {
        $weekly = now()->subDays(2)->format('Ymd').'T080000Z';
        $skip = now()->addDays(5)->format('Ymd').'T080000Z';

        return $this->ics([
            $this->event('a', $this->at(1), 'Quiz 4', "DESCRIPTION:Chapter 3\r\n"),
            $this->event('a', $this->at(1), 'Quiz 4'),                                          // trùng UID: giữ bản có mô tả
            $this->event('b', ';VALUE=DATE:'.now()->addDays(3)->format('Ymd'), 'Assignment due'), // cả ngày
            $this->event('c', ":$weekly", 'Lecture', "RRULE:FREQ=WEEKLY;COUNT=4\r\nEXDATE:$skip\r\n"),
            $this->event('d', $this->at(2), 'Cancelled lab', "STATUS:CANCELLED\r\n"),
            $this->event('e', $this->at(-3), 'Old quiz'),
            $this->event('f', $this->at(200), 'Too far'),
        ]);
    }

    private function add(): CalendarSource
    {
        $this->actingAs($this->me)->postJson('/calendar-sources', ['name' => 'Moodle', 'url' => self::URL, 'color' => 2])
            ->assertCreated()->assertJsonMissingPath('url')->assertJson(['host' => '93.184.216.34']);

        return CalendarSource::sole();
    }

    public function test_adding_a_source_keeps_events_in_range_and_sends_new_future_ones_to_inbox(): void
    {
        Http::fake(['*' => Http::response($this->calendar())]);
        $source = $this->add();

        $this->assertSame(self::URL, $source->url);
        $this->assertStringNotContainsString('SECRET', $source->getRawOriginal('url')); // NFR05: mã hóa khi lưu
        // a, b, Lecture 3 lần (lần 2 bị EXDATE; lần 1 đã qua), e đã qua; d bị hủy, f ngoài 90 ngày
        $this->assertEqualsCanonicalizing(['Quiz 4', 'Assignment due', 'Lecture', 'Lecture', 'Lecture', 'Old quiz'], CalendarEvent::pluck('title')->all());
        $this->assertSame('Chapter 3', CalendarEvent::where('uid', 'a')->value('description'));
        $this->assertTrue(CalendarEvent::where('uid', 'b')->value('all_day'));

        // BR25: chỉ sự kiện từ hôm nay trở đi vào Inbox, việc mang tiêu đề, mô tả, hạn; cả ngày thì 23:59
        $inbox = Task::where('status', Task::INBOX)->get();
        $this->assertEqualsCanonicalizing(['Quiz 4', 'Assignment due', 'Lecture', 'Lecture'], $inbox->pluck('title')->all());
        $due = $inbox->firstWhere('title', 'Assignment due')->due_at;
        $this->assertSame([now()->addDays(3)->toDateString(), '23:59:59'], [$due->toDateString(), $due->format('H:i:s')]);
        $this->assertSame('ics', $inbox->first()->source);
    }

    public function test_unsafe_or_bad_links_are_refused_and_nothing_is_saved(): void
    {
        Http::fake([
            '93.184.216.34/redirect' => Http::response('', 302, ['Location' => 'http://127.0.0.1/admin']),
            '93.184.216.34/html*' => Http::response('<html>Login</html>'),
            '93.184.216.34/big' => Http::response('BEGIN:VCALENDAR'.str_repeat('x', 5 * 1024 * 1024 + 10)),
        ]);
        $this->actingAs($this->me);
        foreach ([
            'ftp://93.184.216.34/a.ics' => 'url',
            'http://127.0.0.1/a.ics' => 'private network',
            'http://10.0.0.5/a.ics' => 'private network',
            'https://93.184.216.34/redirect' => 'private network',     // NFR04: kể cả khi chuyển hướng
            'https://93.184.216.34/html?token=SECRET' => 'not an iCalendar',
            'https://93.184.216.34/big' => 'larger than 5 MB',
        ] as $url => $why) {
            $msg = $this->postJson('/calendar-sources', ['name' => 'X', 'url' => $url])->assertJsonValidationErrors('url')->json('errors.url.0');
            $this->assertStringContainsStringIgnoringCase($why, $msg);
            $this->assertStringNotContainsString('SECRET', $msg); // NFR05: chỉ tên máy chủ
        }
        $this->assertSame(0, CalendarSource::count());
    }

    public function test_sync_updates_by_uid_keeps_converted_tasks_and_keeps_old_events_on_error(): void
    {
        // Lần sau: a đổi tên, b biến mất, thêm g; không tạo lại việc Inbox cho a. Lần thứ ba: máy chủ lỗi
        Http::fake(['*' => Http::sequence()
            ->push($this->calendar())
            ->push($this->ics([$this->event('a', $this->at(1), 'Quiz 4 (moved)'), $this->event('g', $this->at(4), 'New lab')]))
            ->push('Service unavailable', 503)]);
        $source = $this->add();
        $quiz = CalendarEvent::where('uid', 'a')->sole();
        $this->postJson("/calendar-sources/$source->id/sync")->assertOk()->assertJson(['error' => null]);

        $this->assertSame('Quiz 4 (moved)', $quiz->fresh()->title);
        $this->assertEqualsCanonicalizing(['a', 'g'], CalendarEvent::pluck('uid')->all());
        $this->assertTrue(Task::where('title', 'Assignment due')->exists()); // BR24: việc đã chuyển vẫn giữ
        $this->assertSame(1, Task::where('title', 'New lab')->count());
        $this->assertSame(1, Task::where('title', 'Quiz 4')->count());

        // Lỗi: giữ nguyên sự kiện cũ, chỉ ghi lỗi kèm tên máy chủ
        $this->postJson("/calendar-sources/$source->id/sync")->assertOk()->assertJsonPath('error', '93.184.216.34 answered with error 503. Your earlier events are kept.');
        $this->assertSame(2, CalendarEvent::count());
    }

    public function test_convert_to_task_never_makes_two_tasks_for_one_event(): void
    {
        Http::fake(['*' => Http::response($this->calendar())]);
        $source = $this->add();
        $source->update(['send_to_inbox' => false]);
        $event = CalendarEvent::where('uid', 'a')->sole();

        // 3b: còn ở Inbox thì chuyển sang todo; 3a: lần sau mở việc cũ
        $id = $this->postJson("/calendar-events/$event->id/convert")->assertOk()->assertJson(['created' => false, 'task' => ['status' => 'todo']])->json('task.id');
        $this->postJson("/calendar-events/$event->id/convert")->assertOk()->assertJsonPath('task.id', $id);

        // 3c: việc cũ đã xóa thì tạo việc mới vào My tasks
        app(AuditService::class)->batch(fn () => Task::find($id)->delete());
        $this->postJson("/calendar-events/$event->id/convert")->assertCreated()->assertJson(['created' => true, 'task' => ['title' => 'Quiz 4', 'status' => 'todo']]);

        $this->actingAs(User::factory()->create())->postJson("/calendar-events/$event->id/convert")->assertNotFound();
    }

    public function test_only_the_owner_edits_and_deleting_goes_to_trash_with_undo(): void
    {
        Http::fake(['*' => Http::response($this->calendar())]);
        $source = $this->add();
        $this->patchJson("/calendar-sources/$source->id", ['name' => 'Timetable', 'send_to_inbox' => false])->assertOk()->assertJson(['name' => 'Timetable', 'send_to_inbox' => false]);

        $this->actingAs(User::factory()->create())->patchJson("/calendar-sources/$source->id", ['name' => 'X'])->assertForbidden();
        $this->deleteJson("/calendar-sources/$source->id")->assertForbidden();

        $batch = $this->actingAs($this->me)->deleteJson("/calendar-sources/$source->id")->assertOk()->json('batch_id');
        $this->getJson('/calendar-sources')->assertJsonCount(0);
        $this->assertTrue(Task::where('title', 'Quiz 4')->exists()); // việc đã chuyển vẫn giữ
        $this->postJson("/undo/$batch")->assertOk();
        $this->getJson('/calendar-sources')->assertJsonCount(1)->assertJsonPath('0.events.0.title', 'Quiz 4');
    }
}
