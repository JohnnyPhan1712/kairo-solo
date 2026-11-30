<?php

namespace Tests\Feature\Notifications;

use App\Services\ReminderService;
use Carbon\Carbon;
use Illuminate\Support\Facades\Mail;

/** Settings → Notifications: UC11.01 (BR11.01, BR11.02). Thứ Năm 2026-11-05, giờ làm mặc định thứ Hai–thứ Sáu 08:00–17:00. */
class NotificationSettingsTest extends NotificationTestCase
{
    public function test_guests_cannot_open_or_change_anything(): void
    {
        $this->get('/settings/notifications')->assertRedirect('/login');
        $this->patchJson('/settings/notifications', ['daily_digest' => false])->assertUnauthorized();
        $this->postJson('/settings/notifications/test')->assertUnauthorized();
    }

    public function test_locked_accounts_are_sent_away(): void // BR13.03
    {
        $this->me->forceFill(['is_locked' => true])->save();
        $this->actingAs($this->me)->get('/settings/notifications')->assertRedirect('/login');
    }

    public function test_page_shows_the_switches_grouped_like_asana(): void
    {
        $this->me->update(['remind_week_before' => false, 'mention_digest' => false]);
        $res = $this->actingAs($this->me)->get('/settings/notifications?partial=1')->assertOk();

        $res->assertSee($this->me->email)->assertDontSee('When overdue')->assertSeeInOrder(['Updates on your work', '7 days before', 'When due', 'Communication', 'Summaries', 'Your day, every morning', 'Start-of-day review', 'Do not disturb', 'Until tomorrow 9 am']);
        $s = $res->viewData('settings');
        $this->assertSame([true, false, false, false, true], [$s['remind_day_before'], $s['remind_week_before'], $s['daily_digest'], $s['mention_digest'], $s['email_assigned']]);
        $this->assertSame([true, '17:00', '08:00', [0, 6]], [$s['quiet_on'], $s['quiet_from'], $s['quiet_to'], $s['quiet_days']]);
    }

    /** Đợt 26: lịch Do not disturb như Asana (khung giờ, ngày nghỉ) thay cho giờ làm việc. */
    public function test_do_not_disturb_schedule_saves_and_decides_when_emails_go(): void
    {
        $this->actingAs($this->me)->patchJson('/settings/notifications', ['quiet_from' => '7:5'])->assertUnprocessable();
        $this->patchJson('/settings/notifications', ['quiet_days' => [1, 1]])->assertUnprocessable();
        $this->patchJson('/settings/notifications', ['quiet_on' => true, 'quiet_from' => '12:00', 'quiet_to' => '13:30', 'quiet_days' => [3]])->assertOk();

        $me = $this->me->fresh();
        $r = app(ReminderService::class);
        $at = fn ($local) => Carbon::parse($local, 'Asia/Ho_Chi_Minh');
        $this->assertTrue($r->allowedAt($me, $at('2026-11-05 11:59')));   // thứ Năm
        $this->assertFalse($r->allowedAt($me, $at('2026-11-05 12:30')));  // giữa khung không làm phiền
        $this->assertTrue($r->allowedAt($me, $at('2026-11-05 23:00')));
        $this->assertFalse($r->allowedAt($me, $at('2026-11-04 09:00')));  // thứ Tư là ngày nghỉ
        $this->assertSame('2026-11-05 13:30', $r->snap($me, $at('2026-11-05 12:30'), false)->format('Y-m-d H:i'));
        $this->assertSame('2026-11-05 12:00', $r->snap($me, $at('2026-11-05 12:30'), true)->format('Y-m-d H:i'));
        $me->update(['quiet_on' => false, 'quiet_days' => []]);
        $this->assertTrue($r->allowedAt($me->fresh(), $at('2026-11-04 03:00')));
    }

    public function test_switches_save_right_away_and_only_the_ones_sent(): void
    {
        $this->actingAs($this->me)->patchJson('/settings/notifications', ['remind_hour_before' => false])->assertOk();
        $this->assertFalse($this->me->fresh()->remind_hour_before);
        $this->assertTrue($this->me->fresh()->remind_day_before);

        $this->patchJson('/settings/notifications', ['remind_day_before' => false, 'remind_at_due' => false, 'remind_week_before' => false, 'daily_digest' => true, 'mention_digest' => false])->assertOk();
        $me = $this->me->fresh();
        $this->assertSame([false, false, false, false, true, false],
            [$me->remind_day_before, $me->remind_hour_before, $me->remind_at_due, $me->remind_week_before, $me->daily_digest, $me->mention_digest]);
    }

    public function test_only_the_notification_switches_can_be_changed(): void
    {
        $this->actingAs($this->me)->patchJson('/settings/notifications', ['daily_digest' => 'maybe'])->assertJsonValidationErrors('daily_digest');
        $this->patchJson('/settings/notifications', ['role' => 'admin', 'is_locked' => true, 'email' => 'x@example.com', 'inbox_digest_sent_at' => null, 'daily_digest' => true])->assertOk();

        $me = $this->me->fresh();
        $this->assertSame('user', $me->role);
        $this->assertFalse($me->is_locked);
        $this->assertNotSame('x@example.com', $me->email);
    }

    public function test_send_test_email(): void
    {
        $this->actingAs($this->me)->postJson('/settings/notifications/test')->assertOk();

        $this->sent('test', $this->me)->sole();
        Mail::assertSentCount(1);
    }

    public function test_test_email_failure_is_reported(): void // UC11.01 3b
    {
        $this->mailFailsFor($this->me);

        $this->actingAs($this->me)->postJson('/settings/notifications/test')->assertStatus(422)->assertJsonPath('message', fn ($m) => str_contains($m, "couldn't send"));
    }

    public function test_test_email_is_rate_limited(): void
    {
        $this->actingAs($this->me);
        foreach (range(1, 5) as $_) {
            $this->postJson('/settings/notifications/test')->assertOk();
        }
        $this->postJson('/settings/notifications/test')->assertStatus(429);
    }
}
