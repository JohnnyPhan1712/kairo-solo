<?php

namespace Tests\Feature\Calendars;

use App\Models\CalendarEvent;
use App\Models\CalendarSource;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/** Inbox lấy đủ dữ liệu (2026-11-05): LOCATION, URL, CATEGORIES, ORGANIZER, ATTENDEE của .ics; chép vào mô tả khi Convert. */
class EventDetailsTest extends TestCase
{
    use RefreshDatabase;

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

    /** Nguồn Event (rà soát N1): chỉ lưu sự kiện, không tạo việc. */
    private function add(string $ics): void
    {
        Http::fake(['*' => Http::response($ics)]);
        $this->actingAs($this->me)->postJson('/calendar-sources', ['name' => 'UIT Courses', 'url' => self::URL])->assertCreated();
    }

    public function test_parse_keeps_location_url_categories_and_people_and_resync_updates_them(): void
    {
        Http::fake(['*' => Http::sequence()->push($this->ics($this->moodle()))->push($this->ics($this->moodle('Room C2.04')))]);
        $this->actingAs($this->me)->postJson('/calendar-sources', ['name' => 'UIT Courses', 'url' => self::URL, 'kind' => 'task'])->assertCreated();

        $e = CalendarEvent::sole();
        $this->assertSame([
            'Room B1.10', 'https://courses.uit.edu.vn/mod/quiz/view.php?id=7&a=1', 'IS207.Q11, Web, Lab', 'Dr. Nguyen', 'An, binh', // không có tên: phần trước @ (2026-11-27, email không ra giao diện)
        ], [$e->location, $e->url, $e->categories, $e->organizer, $e->attendees]);
        // Bước 14 Meeting: email người dự (chữ thường) để khớp tài khoản Kairo
        $this->assertSame('an@uit.edu.vn,binh@uit.edu.vn', $e->attendee_emails);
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
    }

    public function test_converting_copies_location_link_and_course_to_the_description(): void
    {
        $this->add($this->ics($this->moodle(), $this->event('lab@moodle', 'Lab 2', "LOCATION:Lab A\r\n"), $this->event('plain', 'Plain')));
        $url = 'https://courses.uit.edu.vn/mod/quiz/view.php?id=7&amp;a=1';
        // Đợt 15: có link thì mô tả thành HTML, dòng Link là thẻ <a> bấm được
        $lines = "<p>Location: Room B1.10</p><p>Link: <a href=\"$url\">$url</a></p><p>Course: IS207.Q11, Web, Lab</p>";

        $this->actingAs($this->me);
        CalendarSource::query()->update(['kind' => 'task']); // nguồn Event không Convert được (2026-11-19)
        $convert = fn (string $uid) => $this->postJson('/calendar-events/'.CalendarEvent::where('uid', $uid)->value('id').'/convert');

        $convert('quiz@moodle')->assertCreated();
        $quiz = Task::where('title', 'Quiz 4 is due')->sole();
        $this->assertStringEndsWith('listPosition=1</p>'.$lines, $quiz->description);
        // Chuyển lại (UC13.03 3a) không chép hai lần
        $convert('quiz@moodle')->assertOk();
        $this->assertSame(1, substr_count($quiz->fresh()->description, 'Location:'));

        // Không có mô tả thì chỉ còn các dòng chi tiết
        $convert('lab@moodle')->assertCreated();
        $this->assertSame('Location: Lab A', Task::where('title', 'Lab 2')->sole()->description);

        // Không có chi tiết thì mô tả giữ nguyên
        $convert('plain')->assertCreated();
        $this->assertNull(Task::where('title', 'Plain')->sole()->description);

        // UC13.03: sự kiện có việc đã xóa thì tạo việc mới, cũng kèm chi tiết
        $this->deleteJson("/tasks/$quiz->id")->assertOk();
        $convert('quiz@moodle')->assertCreated();
        $this->assertStringEndsWith($lines, Task::where('title', 'Quiz 4 is due')->sole()->description);
    }
}
