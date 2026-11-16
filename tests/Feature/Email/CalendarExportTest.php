<?php

namespace Tests\Feature\Email;

use App\Models\Task;
use App\Models\User;
use App\Services\AuditService;
use App\Services\TaskService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Lịch xuất .ics: UC32, UC33 (BR34, NFR12). */
class CalendarExportTest extends TestCase
{
    use RefreshDatabase;

    private User $me;

    protected function setUp(): void
    {
        parent::setUp();
        $this->me = User::factory()->create(['timezone' => 'Asia/Ho_Chi_Minh']);
    }

    private function task(string $title, string $status = Task::TODO, ?string $due = null): Task
    {
        return Task::create(['creator_id' => $this->me->id, 'assignee_id' => $this->me->id, 'title' => $title, 'status' => $status,
            'due_at' => $due ? app(TaskService::class)->parseDue($due, $this->me->timezone) : null]);
    }

    private function feed(): string
    {
        return "/calendar/{$this->me->fresh()->calendar_token}.ics";
    }

    public function test_feed_has_blocks_and_open_due_dates_only(): void
    {
        $essay = $this->task('Essay', due: '2026-11-20T09:00');
        $essay->timeBlocks()->create(['user_id' => $this->me->id, 'start_at' => now()->addDay(), 'end_at' => now()->addDay()->addHour()]);
        $this->task('Quiz day', due: '2026-11-21');                              // hạn cả ngày
        $this->task('Done one', Task::DONE, '2026-11-22T10:00');
        $this->task('From Moodle', Task::INBOX, '2026-11-23T10:00');             // việc tự tạo từ .ics vẫn ở Inbox
        $gone = $this->task('Deleted', due: '2026-11-24T10:00');
        $gone->timeBlocks()->create(['user_id' => $this->me->id, 'start_at' => now()->addDays(2), 'end_at' => now()->addDays(2)->addHour()]);
        app(AuditService::class)->batch(fn () => $gone->delete());

        $res = $this->get($this->feed())->assertOk()->assertHeader('Content-Type', 'text/calendar; charset=utf-8')->assertCookieMissing(config('session.cookie'));
        $ics = $res->getContent();
        $this->assertStringStartsWith('BEGIN:VCALENDAR', $ics);
        $this->assertSame(0, substr_count($ics, "SUMMARY:Essay\r\n"));                 // không xuất khối giờ time_blocks
        $this->assertStringContainsString('SUMMARY:Due: Essay', $ics);
        $this->assertStringContainsString("DTSTART:20261120T020000Z\r\nDURATION:PT15M", $ics); // 09:00 giờ VN
        $this->assertStringContainsString('DTSTART;VALUE=DATE:20261121', $ics);
        foreach (['Done one', 'From Moodle', 'Deleted'] as $left) {
            $this->assertStringNotContainsString($left, $ics);
        }
    }

    public function test_new_link_kills_the_old_one_and_locked_accounts_get_nothing(): void
    {
        $old = $this->feed();
        $this->actingAs($this->me)->get('/settings/calendar-export?partial=1')->assertOk()->assertSee(url($old));
        $this->post('/settings/calendar-export')->assertRedirect('/settings/calendar-export?partial=1'); // về lại phần đang mở trong hộp Settings

        $this->get($old)->assertNotFound();
        $this->get($this->feed())->assertOk();
        $this->get('/calendar/'.str_repeat('a', 40).'.ics')->assertNotFound();

        $this->me->forceFill(['is_locked' => true])->save();
        $this->get($this->feed())->assertNotFound();
    }
}
