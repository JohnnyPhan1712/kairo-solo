<?php

namespace Tests\Feature\Notifications;

use Illuminate\Support\Facades\Mail;

/** Settings → Notifications: UC31 (BR28, BR29). Thứ Năm 2026-11-05, giờ làm mặc định thứ Hai–thứ Sáu 08:00–17:00. */
class NotificationSettingsTest extends NotificationTestCase
{
    public function test_guests_cannot_open_or_change_anything(): void
    {
        $this->get('/settings/notifications')->assertRedirect('/login');
        $this->patchJson('/settings/notifications', ['daily_digest' => false])->assertUnauthorized();
        $this->postJson('/settings/notifications/test')->assertUnauthorized();
    }

    public function test_locked_accounts_are_sent_away(): void // BR31
    {
        $this->me->forceFill(['is_locked' => true])->save();
        $this->actingAs($this->me)->get('/settings/notifications')->assertRedirect('/login');
    }

    public function test_page_shows_the_switches_and_real_send_times(): void
    {
        $this->me->update(['remind_overdue' => false, 'mention_digest' => false]);
        $res = $this->actingAs($this->me)->get('/settings/notifications')->assertOk();

        $res->assertSee($this->me->email);
        // ví dụ hạn thứ Năm 18:00 với giờ làm 08:00–17:00 thứ Hai–thứ Sáu (BR28)
        $res->assertSee('Wed 17:00')->assertSee('Thu 17:00')->assertSee('Fri 08:00')->assertSee('Mon 08:00');
        $this->assertSame(['day' => true, 'hour' => true, 'at' => true, 'overdue' => false], $res->viewData('settings')['due']);
        $this->assertFalse($res->viewData('settings')['daily']); // người dùng trong test tắt email buổi sáng
        $this->assertFalse($res->viewData('settings')['mentions']);
    }

    public function test_switches_save_right_away_and_only_the_ones_sent(): void
    {
        $this->actingAs($this->me)->patchJson('/settings/notifications', ['remind_hour_before' => false])->assertOk();
        $this->assertFalse($this->me->fresh()->remind_hour_before);
        $this->assertTrue($this->me->fresh()->remind_day_before);

        $this->patchJson('/settings/notifications', ['remind_day_before' => false, 'remind_at_due' => false, 'remind_overdue' => false, 'daily_digest' => true, 'mention_digest' => false])->assertOk();
        $me = $this->me->fresh();
        $this->assertSame([false, false, false, false, true, false],
            [$me->remind_day_before, $me->remind_hour_before, $me->remind_at_due, $me->remind_overdue, $me->daily_digest, $me->mention_digest]);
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

    public function test_test_email_failure_is_reported(): void // UC31 3b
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
