<?php

namespace Tests\Feature\Calendars;

use App\Models\CalendarEvent;
use App\Models\Task;
use App\Models\User;
use App\Services\ProjectService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/** Inbox lấy đủ dữ liệu (2026-11-05): LOCATION, URL, CATEGORIES, ORGANIZER, ATTENDEE của .ics; chép vào mô tả khi Convert. */
class EventDetailsTest extends TestCase
{
    use LegacyInbox, RefreshDatabase;

    const URL = 'https://93.184.216.34/calendar/export.ics?token=SECRET';

    private User $me;

    protected function setUp(): void
    {
        parent::setUp();
        $this->me = User::factory()->create(['timezone' => 'UTC']);
        Http::preventStrayRequests();
    }

    private function ics(string ...$events): string
    {
        return "BEGIN:VCALENDAR\r\nVERSION:2.0\r\nPRODID:test\r\n".implode('', $events)."END:VCALENDAR\r\n";
    }

    private function event(string $uid, string $title, string $extra = '', int $days = 2): string
    {
        $at = now()->addDays($days)->format('Ymd').'T100000Z';

        return "BEGIN:VEVENT\r\nUID:$uid\r\nDTSTART:$at\r\nSUMMARY:$title\r\n{$extra}END:VEVENT\r\n";
    }

    /** Một sự kiện kiểu Moodle: tên môn ở CATEGORIES, link bài nộp ở URL, mô tả có `&amp;` trong link. */
    private function moodle(string $location = 'Room B1.10'): string
    {
        return $this->event('quiz@moodle', 'Quiz 4 is due',
            "LOCATION:$location\r\nURL:https://courses.uit.edu.vn/mod/quiz/view.php?id=7&a=1\r\n"
            ."CATEGORIES:IS207.Q11\r\nCATEGORIES:Web,Lab\r\n"
            ."ORGANIZER;CN=Dr. Nguyen:mailto:nguyen@uit.edu.vn\r\n"
            ."ATTENDEE;CN=An:mailto:an@uit.edu.vn\r\nATTENDEE:mailto:binh@uit.edu.vn\r\n"
            ."DESCRIPTION:Links:\\n[1] https://courses.uit.edu.vn/x.php?id=1&amp;listPosition=1\r\n");
    }

    /** Nguồn calendar kèm mục Inbox cũ (rà soát N1: đồng bộ không còn tạo mục Inbox, mục đã có vẫn hiện chi tiết sự kiện). */
    private function add(string $ics): void
    {
        Http::fake(['*' => Http::response($ics)]);
        $this->actingAs($this->me)->postJson('/calendar-sources', ['name' => 'UIT Courses', 'url' => self::URL])->assertCreated();
        $this->legacyInbox();
    }

    public function test_parse_keeps_location_url_categories_and_people_and_resync_updates_them(): void
    {
        Http::fake(['*' => Http::sequence()->push($this->ics($this->moodle()))->push($this->ics($this->moodle('Room C2.04')))]);
        $this->actingAs($this->me)->postJson('/calendar-sources', ['name' => 'UIT Courses', 'url' => self::URL, 'kind' => 'task'])->assertCreated();

        $e = CalendarEvent::sole();
        $this->assertSame([
            'Room B1.10', 'https://courses.uit.edu.vn/mod/quiz/view.php?id=7&a=1', 'IS207.Q11, Web, Lab', 'Dr. Nguyen', 'An, binh@uit.edu.vn',
        ], [$e->location, $e->url, $e->categories, $e->organizer, $e->attendees]);
        // Thực thể HTML của Moodle được giải mã một lần (giao diện escape khi in)
        $this->assertStringContainsString('?id=1&listPosition=1', $e->description);
        $this->assertStringNotContainsString('&amp;', $e->description);

        // Đồng bộ lại: cập nhật theo (nguồn, UID, recurrence_id), không nhân đôi
        $this->postJson('/calendar-sources/'.$e->source_id.'/sync')->assertOk();
        $this->assertSame('Room C2.04', CalendarEvent::sole()->location);
        $this->assertSame(1, Task::count());
    }

    public function test_long_values_are_cut_and_a_url_too_long_to_keep_whole_is_dropped(): void
    {
        $this->add($this->ics($this->event('long', 'Long', 'LOCATION:'.str_repeat('a', 400)."\r\nURL:https://x.example/".str_repeat('b', 2100)."\r\n")));

        $e = CalendarEvent::sole();
        $this->assertSame(255, mb_strlen($e->location));
        $this->assertNull($e->url);
    }

    public function test_unsafe_urls_are_never_kept_or_linked(): void
    {
        $this->add($this->ics(
            $this->event('js', 'Script', "URL:javascript:alert(document.cookie)\r\nLOCATION:<b>Hall</b>\r\n"),
            $this->event('data', 'Data', "URL:data:text/html,<script>alert(1)</script>\r\n"),
            $this->event('ftp', 'Ftp', "URL:ftp://files.example/a\r\n"),
        ));

        $this->assertSame(3, CalendarEvent::whereNull('url')->count());
        $html = $this->get('/inbox')->assertOk()->getContent();
        $this->assertStringNotContainsString('javascript:alert', $html);
        $this->assertStringNotContainsString('data:text/html', $html);
        $this->assertStringContainsString('&lt;b&gt;Hall&lt;/b&gt;', $html); // luôn escape
        // Blade vẫn kiểm scheme nếu CSDL có giá trị lạ (dữ liệu cũ, sửa tay)
        CalendarEvent::where('uid', 'js')->update(['url' => 'javascript:alert(2)']);
        $this->assertStringNotContainsString('javascript:alert(2)', $this->get('/inbox')->getContent());
    }

    public function test_inbox_shows_the_details_and_no_calendar_sources_link(): void
    {
        $this->add($this->ics($this->moodle()));

        $this->get('/inbox')->assertOk()
            ->assertSee('Room B1.10')->assertSee('IS207.Q11, Web, Lab')->assertSee('Dr. Nguyen')->assertSee('An, binh@uit.edu.vn')
            ->assertSee('href="https://courses.uit.edu.vn/mod/quiz/view.php?id=7&amp;a=1" target="_blank" rel="noopener noreferrer"', false)
            ->assertDontSee('Open calendar sources');
        $this->getJson('/inbox')->assertOk()->assertJsonPath('0.event.location', 'Room B1.10')
            ->assertJsonPath('0.event.categories', 'IS207.Q11, Web, Lab')->assertJsonPath('0.sender', null);
    }

    public function test_untouched_inbox_items_follow_their_event_and_lose_the_old_html_entities(): void
    {
        $ics = $this->ics($this->moodle(), $this->event('lab', 'Lab 2', "DESCRIPTION:Bring a laptop\r\n"), $this->event('quiz2', 'Quiz 5'));
        Http::fake(['*' => Http::response($ics)]);
        $this->actingAs($this->me)->postJson('/calendar-sources', ['name' => 'UIT Courses', 'url' => self::URL])->assertCreated();
        $this->legacyInbox();
        // Dữ liệu cũ (trước khi giải mã): sự kiện và mục Inbox còn `&amp;`
        $old = "Links:\n[1] https://courses.uit.edu.vn/x.php?id=1&amp;listPosition=1";
        CalendarEvent::where('uid', 'quiz@moodle')->update(['description' => $old]);
        Task::where('title', 'Quiz 4 is due')->update(['description' => $old]);
        Task::where('title', 'Lab 2')->update(['title' => 'Lab 2 (my notes)']); // người dùng đã sửa
        $quiz5 = Task::where('title', 'Quiz 5')->sole();
        $this->patchJson("/tasks/$quiz5->id/status", ['action' => 'convert'])->assertOk();

        $this->postJson('/calendar-sources/'.CalendarEvent::value('source_id').'/sync')->assertOk();

        $this->assertStringEndsWith('?id=1&listPosition=1', Task::where('title', 'Quiz 4 is due')->sole()->description);
        $this->assertSame('Bring a laptop', Task::where('title', 'Lab 2 (my notes)')->sole()->description); // tiêu đề đã sửa giữ nguyên
        $this->assertSame('todo', $quiz5->fresh()->status);
    }

    public function test_converting_copies_location_link_and_course_to_the_description(): void
    {
        $this->add($this->ics($this->moodle(), $this->event('lab@moodle', 'Lab 2', "LOCATION:Lab A\r\n"), $this->event('plain', 'Plain')));
        $url = 'https://courses.uit.edu.vn/mod/quiz/view.php?id=7&amp;a=1';
        // Đợt 15: có link thì mô tả thành HTML, dòng Link là thẻ <a> bấm được
        $lines = "<p>Location: Room B1.10</p><p>Link: <a href=\"$url\">$url</a></p><p>Course: IS207.Q11, Web, Lab</p>";

        // Convert to task (My tasks)
        $quiz = Task::where('title', 'Quiz 4 is due')->sole();
        $this->patchJson("/tasks/$quiz->id/status", ['action' => 'convert'])->assertOk();
        $this->assertStringEndsWith('listPosition=1</p>'.$lines, $quiz->fresh()->description);
        // Chuyển lại (UC30 3a) không chép hai lần
        $this->postJson('/calendar-events/'.$quiz->calendarEvent->id.'/convert')->assertOk();
        $this->assertSame(1, substr_count($quiz->fresh()->description, 'Location:'));

        // Convert vào dự án: không có mô tả thì chỉ còn các dòng chi tiết
        $project = app(ProjectService::class)->create($this->me, 'IS207');
        $lab = Task::where('title', 'Lab 2')->sole();
        $this->postJson('/inbox/bulk', ['ids' => [$lab->id], 'action' => 'convert', 'project_id' => $project->id])->assertOk();
        $this->assertSame(['Location: Lab A', $project->id], [$lab->fresh()->description, $lab->fresh()->project_id]);

        // Không có chi tiết thì mô tả giữ nguyên
        $plain = Task::where('title', 'Plain')->sole();
        $this->patchJson("/tasks/$plain->id/status", ['action' => 'convert'])->assertOk();
        $this->assertNull($plain->fresh()->description);

        // UC30: sự kiện có việc đã xóa thì tạo việc mới, cũng kèm chi tiết
        $this->deleteJson("/tasks/$quiz->id")->assertOk();
        \App\Models\CalendarSource::query()->update(['kind' => 'task']); // nguồn Event không Convert được (2026-11-19)
        $this->postJson('/calendar-events/'.CalendarEvent::where('uid', 'quiz@moodle')->value('id').'/convert')->assertCreated();
        $this->assertStringEndsWith($lines, Task::where('title', 'Quiz 4 is due')->sole()->description);
    }
}
