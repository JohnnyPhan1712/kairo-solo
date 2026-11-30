<?php

namespace Tests\Feature\Notifications;

use App\Mail\NotificationMail;
use App\Models\CalendarEvent;
use App\Models\CalendarSource;
use App\Models\ProjectMember;
use App\Models\Task;
use App\Services\AuditService;
use App\Services\CommentService;
use App\Services\ProjectService;
use App\Services\TaskService;
use Illuminate\Support\Facades\Mail;

/** Email buổi sáng "Your day": UC11.02 bước 3 (BR11.02, BR13.03; NFR06). Thứ Năm 2026-11-05. */
class YourDayTest extends NotificationTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->me->update(['daily_digest' => true]);
    }

    public function test_sent_once_per_working_day_at_the_start_of_hours(): void
    {
        $this->task('Report', '2026-11-05T15:00');
        $count = function (string $time): int {
            $this->at($time);
            $this->runScheduler();

            return $this->sent('your-day', $this->me)->count();
        };

        $this->assertSame(0, $count('2026-11-05 07:59'));          // chưa vào giờ làm
        $this->assertSame(1, $count('2026-11-05 08:00'));
        $this->assertSame('2026-11-05', $this->me->fresh()->daily_digest_sent_on->toDateString());
        $this->assertSame(1, $count('2026-11-05 09:00'));          // cùng ngày không gửi lại
        $this->assertSame(1, $count('2026-11-05 08:00'));          // chạy lại cùng phút cũng không
        $this->assertSame(2, $count('2026-11-06 08:00'));          // hôm sau, Report đã quá hạn
        $this->assertSame(2, $count('2026-11-07 08:00'));          // thứ Bảy nghỉ
        $this->assertSame(2, $count('2026-11-08 08:00'));
    }

    public function test_nothing_to_report_sends_nothing(): void
    {
        $this->at('2026-11-05 08:00');
        $this->runScheduler();

        $this->assertCount(0, $this->sent('your-day'));
    }

    public function test_switch_off_and_locked_accounts_get_nothing(): void // BR13.03
    {
        $off = $this->person(['daily_digest' => false]);
        $locked = $this->person(['daily_digest' => true, 'is_locked' => true]);
        foreach ([$off, $locked] as $user) {
            $this->task('Report', '2026-11-05T15:00', for: $user);
        }
        $this->at('2026-11-05 08:00');
        $this->runScheduler();

        $this->assertCount(0, $this->sent('your-day', $off));
        $this->assertCount(0, $this->sent('your-day', $locked));
    }

    public function test_follows_the_time_zone_of_each_person(): void // NFR06
    {
        $ny = $this->person(['timezone' => 'America/New_York', 'daily_digest' => true]);
        $this->task('Report', '2026-11-05T15:00', for: $ny);
        $this->task('Report', '2026-11-05T22:00');
        $this->at('2026-11-05 13:00', 'UTC'); // 08:00 New York, 20:00 Hồ Chí Minh
        $this->runScheduler();

        $this->assertCount(1, $this->sent('your-day', $ny));
        $this->assertCount(0, $this->sent('your-day', $this->me));
    }

    public function test_contents(): void
    {
        $other = $this->person();
        $project = app(ProjectService::class)->create($this->me, 'Team');
        $project->members()->create(['user_id' => $other->id, 'role' => ProjectMember::EDITOR]);

        // dựng lúc thứ Năm 08:00 rồi chỉnh created_at, updated_at cho các dòng cần "cũ"
        $this->at('2026-11-05 08:00');
        $source = CalendarSource::create(['user_id' => $this->me->id, 'name' => 'Timetable', 'url' => 'https://example.edu/a.ics']);
        $gone = CalendarSource::create(['user_id' => $this->me->id, 'name' => 'Old', 'url' => 'https://example.edu/b.ics']);
        $event = fn ($s, $title, $start, $allDay = false) => CalendarEvent::create([
            'source_id' => $s->id, 'uid' => $title, 'title' => $title, 'start_at' => $start, 'end_at' => $allDay ? null : date('Y-m-d H:i:s', strtotime($start) + 3600), 'all_day' => $allDay,
        ]);
        $event($source, 'Database lecture', '2026-11-05 03:00:00');   // 10:00 giờ địa phương
        $event($source, 'Public holiday', '2026-11-04 17:00:00', true); // cả ngày 05/11 giờ địa phương
        $event($source, 'Tomorrow lecture', '2026-11-06 03:00:00');
        $event($gone, 'Event of trashed source', '2026-11-05 04:00:00');
        app(AuditService::class)->batch(fn () => $gone->delete());

        $block = $this->task('Write intro', null);
        $block->timeBlocks()->create(['user_id' => $this->me->id, 'start_at' => '2026-11-05 06:00:00', 'end_at' => '2026-11-05 07:00:00']); // 13:00–14:00
        $tomorrowBlock = $this->task('Block tomorrow', null);
        $tomorrowBlock->timeBlocks()->create(['user_id' => $this->me->id, 'start_at' => '2026-11-06 06:00:00', 'end_at' => '2026-11-06 07:00:00']);

        $this->task('Due today A', '2026-11-05T15:00');
        $this->task('Due today B', '2026-11-05');
        $this->task('Overdue C', '2026-11-04T10:00');
        $this->task('Due tomorrow D', '2026-11-06T10:00');
        $this->task('Done E', '2026-11-05T15:00', ['status' => Task::DONE]);
        $this->task('Not mine J', '2026-11-05T15:00', for: $other);

        $this->runScheduler();

        $mail = $this->sent('your-day', $this->me)->sole();
        foreach (['Database lecture', 'Public holiday', 'Write intro', 'Due today A', 'Due today B', 'Overdue C'] as $text) {
            $mail->assertSeeInText($text);
        }
        foreach (['Tomorrow lecture', 'Event of trashed source', 'Block tomorrow', 'Due tomorrow D', 'Done E', 'Not mine J'] as $text) {
            $mail->assertDontSeeInText($text);
        }
        $this->assertCount(1, $this->sent('your-day', $this->me));
    }

    public function test_mentions_in_the_morning_email_are_not_sent_again(): void // BR11.02
    {
        $other = $this->person();
        $project = app(ProjectService::class)->create($this->me, 'Team');
        $project->members()->create(['user_id' => $other->id, 'role' => ProjectMember::EDITOR]);
        $task = $this->task('Essay', null, ['project_id' => $project->id]);
        $this->at('2026-11-04 20:00');
        app(CommentService::class)->add($task, $other, 'overnight-comment', [$this->me->id]);
        $this->me->forceFill(['created_at' => '2026-11-01 00:00:00'])->save();

        $this->at('2026-11-05 08:00');
        $this->runScheduler();
        $this->sent('your-day', $this->me)->sole()->assertSeeInText('overnight-comment');
        $this->assertCount(0, $this->sent('mentions', $this->me)); // cùng lúc không gửi thêm email riêng

        $this->at('2026-11-05 10:00');
        $this->runScheduler();
        $this->assertCount(0, $this->sent('mentions', $this->me)); // đã nằm trong email buổi sáng
    }

    public function test_work_assigned_overnight_is_in_the_morning_email_not_lost(): void // BR11.02
    {
        $other = $this->person();
        $project = app(ProjectService::class)->create($this->me, 'Team');
        $project->members()->create(['user_id' => $other->id, 'role' => ProjectMember::EDITOR]);
        $lab = $this->task('Lab report', null, ['project_id' => $project->id, 'assignee_id' => null]);
        $essay = $this->task('Essay', null, ['project_id' => $project->id]);
        $this->me->forceFill(['created_at' => '2026-11-01 00:00:00'])->save();
        $this->at('2026-11-04 20:00');
        $this->actingAs($other);
        app(TaskService::class)->update($lab, $other, ['assignee_id' => $this->me->id]);
        app(CommentService::class)->add($essay, $other, 'overnight-comment', [$this->me->id]);

        $this->at('2026-11-05 08:00');
        $this->runScheduler();
        // Email buổi sáng dời mốc của email gom, nên phải có luôn dòng giao việc, không thì dòng đó không bao giờ được gửi
        $this->sent('your-day', $this->me)->sole()->assertSeeInText("{$other->name} assigned you \"Lab report\"");
    }

    public function test_morning_email_skips_mentions_when_that_switch_is_off(): void
    {
        $this->me->forceFill(['mention_digest' => false, 'created_at' => '2026-11-01 00:00:00'])->save();
        $other = $this->person();
        $project = app(ProjectService::class)->create($this->me, 'Team');
        $project->members()->create(['user_id' => $other->id, 'role' => ProjectMember::EDITOR]);
        $task = $this->task('Essay', '2026-11-05T15:00', ['project_id' => $project->id]);
        $this->at('2026-11-04 20:00');
        app(CommentService::class)->add($task, $other, 'overnight-comment', [$this->me->id]);

        $this->at('2026-11-05 08:00');
        $this->runScheduler();
        $mail = $this->sent('your-day', $this->me)->sole();
        $mail->assertSeeInText('Essay');
        $mail->assertDontSeeInText('overnight-comment');
        Mail::assertNotSent(NotificationMail::class, fn ($m) => $m->kind === 'mentions');
    }

    public function test_a_failed_morning_email_is_retried(): void // UC11.02 4a
    {
        $this->task('Report', '2026-11-05T15:00');
        $fake = $this->mailFailsFor($this->me);
        $this->at('2026-11-05 08:00');
        $this->runScheduler();
        $this->assertNull($this->me->fresh()->daily_digest_sent_on);

        $fake->failing = false;
        $this->at('2026-11-05 08:01');
        $this->runScheduler();
        $this->assertSame('2026-11-05', $this->me->fresh()->daily_digest_sent_on->toDateString());
        $this->assertCount(1, $fake->sent(NotificationMail::class, fn ($m) => $m->kind === 'your-day'));
    }
}
