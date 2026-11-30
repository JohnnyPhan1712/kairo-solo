<?php

namespace Tests\Feature\Notifications;

use App\Mail\NotificationMail;
use App\Models\Task;
use App\Services\AuditService;
use App\Services\ProjectService;
use App\Support\TaskDates;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;

/** Email nhắc theo hạn: UC11.02 (BR11.01, BR11.02, BR13.03; NFR06). Giờ làm mặc định thứ Hai–thứ Sáu 08:00–17:00. */
class DueRemindersTest extends NotificationTestCase
{
    private function stages(?int $userId = null): array
    {
        return DB::table('reminder_logs')->when($userId, fn ($q) => $q->where('user_id', $userId))->orderBy('id')->pluck('stage')->all();
    }

    /** @param array<int, array{0: string, 1: list<string>}> $steps giờ chạy → các mốc đã gửi cho tới lúc đó */
    private function walk(array $steps, ?int $userId = null): void
    {
        foreach ($steps as [$time, $expected]) {
            $this->at($time);
            $this->runScheduler();
            $this->assertSame($expected, $this->stages($userId), "lúc $time");
        }
    }

    public function test_four_stages_go_out_at_their_times(): void
    {
        $this->me->update(['quiet_days' => [0]]); // Đợt 26: thứ Bảy không còn là ngày nghỉ của Do not disturb
        $this->at('2026-10-28 16:00');
        $this->task('Essay', '2026-11-05T18:00'); // thứ Năm 18:00, sau giờ làm
        $this->walk([
            ['2026-10-29 16:59', []],
            ['2026-10-29 17:00', ['week_before']],                                      // thứ Năm tuần trước: 7 ngày trước rơi 18:00, gửi sớm
            ['2026-11-04 16:59', ['week_before']],
            ['2026-11-04 17:00', ['week_before', 'day_before']],                        // thứ Tư 17:00: trước hạn 1 ngày rơi 18:00, gửi sớm
            ['2026-11-05 16:59', ['week_before', 'day_before']],
            ['2026-11-05 17:00', ['week_before', 'day_before', 'hour_before']],         // thứ Năm 17:00: cuối giờ làm
            ['2026-11-05 18:00', ['week_before', 'day_before', 'hour_before']],         // tới hạn nhưng ngoài giờ: chờ
            ['2026-11-06 07:59', ['week_before', 'day_before', 'hour_before']],
            ['2026-11-06 08:00', ['week_before', 'day_before', 'hour_before', 'at_due']], // thứ Sáu 08:00
            ['2026-11-08 08:00', ['week_before', 'day_before', 'hour_before', 'at_due']], // không còn mốc quá hạn
        ]);
        $this->assertCount(4, $this->sent('reminders', $this->me));
    }

    /** Rà soát N1: việc từ nguồn course vào thẳng My tasks nên hạn 20 phút nữa có mail nhắc ở lần notifications:send kế tiếp. */
    public function test_a_course_deadline_twenty_minutes_away_is_reminded_on_the_next_run(): void
    {
        $this->at('2026-11-05 10:00');
        Http::fake(['*' => Http::response("BEGIN:VCALENDAR\r\nVERSION:2.0\r\nPRODID:test\r\nBEGIN:VEVENT\r\nUID:quiz\r\nDTSTART:20261105T032000Z\r\nSUMMARY:Quiz 4 is due\r\nEND:VEVENT\r\nEND:VCALENDAR\r\n")]);
        $this->actingAs($this->me)->postJson('/calendar-sources', ['name' => 'Moodle', 'url' => 'https://93.184.216.34/export.ics', 'kind' => 'task'])->assertCreated();
        $this->assertSame('2026-11-05 10:20', Task::sole()->due_at->tz($this->me->timezone)->format('Y-m-d H:i'));

        $this->at('2026-11-05 10:01');
        $this->runScheduler();
        $this->assertCount(1, $this->sent('reminders', $this->me));
        $this->assertContains('hour_before', $this->stages()); // các mốc đã qua gộp vào cùng một thư
    }

    public function test_due_date_without_time_counts_as_start_of_hours_and_skips_hour_before(): void
    {
        $this->task('Quiz', '2026-11-05'); // cả ngày thứ Năm = 08:00
        $this->walk([
            ['2026-11-04 07:59', []],
            ['2026-11-04 08:00', ['day_before']],
            ['2026-11-05 08:00', ['day_before', 'at_due']],
            ['2026-11-05 16:00', ['day_before', 'at_due']],                             // không có mốc 1 giờ trước
        ]);
    }

    public function test_each_stage_switch_is_respected(): void
    {
        $this->me->update(['remind_hour_before' => false, 'remind_week_before' => false]);
        $off = $this->person(['remind_day_before' => false, 'remind_hour_before' => false, 'remind_at_due' => false, 'remind_week_before' => false]);
        $this->task('Essay', '2026-11-05T18:00');
        $this->task('Essay', '2026-11-05T18:00', for: $off);
        $this->at('2026-11-04 17:00');
        $this->runScheduler();
        foreach (['2026-11-05 17:00', '2026-11-06 08:00', '2026-11-09 08:00'] as $time) { // thứ Hai 09/11: sau cuối tuần
            $this->at($time);
            $this->runScheduler();
        }

        $this->assertSame(['day_before', 'at_due'], $this->stages($this->me->id));
        $this->assertSame([], $this->stages($off->id));
        $this->assertCount(0, $this->sent('reminders', $off));
    }

    public function test_nothing_goes_out_on_a_day_off_or_after_hours(): void
    {
        $this->me->update(['remind_day_before' => false, 'remind_hour_before' => false, 'remind_week_before' => false]);
        $this->task('Essay', '2026-11-06T18:00'); // thứ Sáu 18:00
        $this->walk([
            ['2026-11-06 18:00', []],
            ['2026-11-07 10:00', []],                // thứ Bảy nghỉ
            ['2026-11-08 10:00', []],                // Chủ nhật nghỉ
            ['2026-11-09 07:59', []],
            ['2026-11-09 08:00', ['at_due']],        // thứ Hai: đầu giờ làm kế tiếp
        ]);
    }

    public function test_running_twice_sends_once(): void
    {
        $this->task('Essay', '2026-11-05T18:00');
        $this->at('2026-11-04 17:00');
        $this->runScheduler();
        $this->runScheduler();

        $this->assertCount(1, $this->sent('reminders', $this->me));
        $this->assertSame(['day_before'], $this->stages());
    }

    public function test_changing_the_due_date_recomputes_the_stages(): void
    {
        $task = $this->task('Essay', '2026-11-05T18:00');
        $this->at('2026-11-04 17:00');
        $this->runScheduler();
        $task->update(['due_at' => TaskDates::parseDue('2026-11-06T18:00', $this->me->timezone)]); // dời sang thứ Sáu 18:00
        $this->at('2026-11-05 17:00');
        $this->runScheduler();

        // mốc hạn mới (1 ngày trước = thứ Năm 18:00, gửi sớm 17:00); mốc 1 giờ trước của hạn cũ không còn
        $this->assertSame(['day_before', 'day_before'], $this->stages());
        $this->assertCount(2, DB::table('reminder_logs')->distinct()->pluck('due_at'));
        $this->assertCount(2, $this->sent('reminders', $this->me));
    }

    public function test_finishing_or_clearing_the_due_date_cancels_pending_stages(): void
    {
        $done = $this->task('Done soon', '2026-11-05T18:00');
        $cleared = $this->task('Cleared', '2026-11-05T18:00');
        $this->at('2026-11-04 17:00');
        $this->runScheduler();
        $this->assertCount(2, $this->stages());

        $done->update(['status' => Task::DONE]);
        $cleared->update(['due_at' => null]);
        foreach (['2026-11-05 17:00', '2026-11-06 08:00'] as $time) {
            $this->at($time);
            $this->runScheduler();
        }
        $this->assertCount(2, $this->stages());
        $this->assertCount(1, $this->sent('reminders', $this->me));
    }

    public function test_only_open_assigned_tasks_with_a_due_date_are_reminded(): void
    {
        $other = $this->person();
        $project = app(ProjectService::class)->create($this->me, 'Team');
        $this->task('Essay', '2026-11-05T18:00');
        $this->task('Finished one', '2026-11-05T18:00', ['status' => Task::DONE]);
        $this->task('No due date', null);
        $this->task('Not mine', '2026-11-05T18:00', for: $other);
        app(AuditService::class)->batch(fn () => $this->task('In the trash', '2026-11-05T18:00')->delete());
        $this->task('In a closed project', '2026-11-05T18:00', ['project_id' => $project->id]);
        $project->update(['archived_at' => now()]);

        $this->at('2026-11-04 17:00');
        $this->runScheduler();

        $this->assertSame(['day_before', 'day_before'], $this->stages()); // Essay của mình và Not mine của người kia
        $mail = $this->sent('reminders', $this->me)->sole();
        $mail->assertSeeInText('Essay');
        foreach (['Finished one', 'No due date', 'Not mine', 'In the trash', 'In a closed project'] as $title) {
            $mail->assertDontSeeInText($title);
        }
        $this->sent('reminders', $other)->sole()->assertSeeInText('Not mine');
    }

    public function test_reminders_waiting_together_arrive_as_one_email(): void
    {
        $this->task('Essay', '2026-11-05T18:00');
        $this->task('Lab report', '2026-11-05T19:00');
        $this->at('2026-11-04 17:00');
        $this->runScheduler();

        $this->assertCount(2, $this->stages());
        $mail = $this->sent('reminders', $this->me)->sole();
        $mail->assertSeeInText('Essay');
        $mail->assertSeeInText('Lab report');
    }

    public function test_hours_follow_each_persons_time_zone(): void
    {
        $ny = $this->person(['timezone' => 'America/New_York']);
        foreach ([$this->me, $ny] as $user) {
            Task::create(['creator_id' => $user->id, 'assignee_id' => $user->id, 'title' => 'Same moment', 'status' => Task::TODO, 'due_at' => '2026-11-05 11:00:00']); // UTC
        }
        // 13:00 UTC = 08:00 New York (trong giờ làm) = 20:00 Hồ Chí Minh (ngoài giờ)
        $this->at('2026-11-05 13:00', 'UTC');
        $this->runScheduler();

        $this->assertSame(['at_due'], $this->stages($ny->id));
        $this->assertSame([], $this->stages($this->me->id));
    }

    public function test_locked_accounts_get_nothing(): void // BR13.03
    {
        $this->task('Essay', '2026-11-05T18:00');
        $this->me->forceFill(['is_locked' => true])->save();
        $this->at('2026-11-04 17:00');
        $this->runScheduler();

        $this->assertSame([], $this->stages());
        Mail::assertNothingSent();
    }

    public function test_a_failed_email_does_not_break_the_batch_and_is_retried(): void // UC11.02 4a
    {
        $bad = $this->person();
        $this->task('Essay', '2026-11-05T12:00');
        $this->task('Essay', '2026-11-05T12:00', for: $bad);
        $fake = $this->mailFailsFor($bad);

        $this->at('2026-11-04 12:00');
        $this->runScheduler();
        $this->assertSame([], $this->stages($bad->id));                  // không ghi log, lần sau thử lại
        $this->assertSame(['day_before'], $this->stages($this->me->id)); // người khác vẫn nhận

        $fake->failing = false;
        $this->at('2026-11-04 12:01');
        $this->runScheduler();
        $this->assertSame(['day_before'], $this->stages($bad->id));
        $this->assertCount(1, $fake->sent(NotificationMail::class, fn ($m) => $m->hasTo($bad->email)));
    }

    public function test_the_scheduler_runs_the_command_every_minute(): void
    {
        $this->artisan('schedule:list')->assertSuccessful(); // nạp routes/console.php
        $event = collect(app(Schedule::class)->events())->first(fn ($e) => str_contains($e->command, 'notifications:send'));
        $this->assertNotNull($event);
        $this->assertSame('* * * * *', $event->expression);
    }
}
