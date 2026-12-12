<?php

namespace Tests\Feature\Account;

use App\Models\InboxNotification;
use App\Models\ProjectMember;
use App\Models\Task;
use App\Models\User;
use App\Services\ProjectService;
use App\Support\People;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/** Đợt 25: hộp Settings như Asana (phần thân ?partial=1), Account, Display, Out of office, Pause notifications, Inbox peek. */
class SettingsDialogTest extends TestCase
{
    use RefreshDatabase;

    private User $me;

    protected function setUp(): void
    {
        parent::setUp();
        $this->me = User::factory()->create(['name' => 'Me Person', 'timezone' => 'UTC']);
        $this->actingAs($this->me);
    }

    public function test_old_settings_links_open_my_tasks_with_the_dialog_and_partials_have_no_frame(): void
    {
        $this->get('/profile')->assertRedirect('/my-tasks?settings=profile');
        $this->get('/settings/notifications')->assertRedirect('/my-tasks?settings=notifications');
        $this->get('/calendar-sources?add=1')->assertRedirect('/my-tasks?settings=integrations&add=1'); // Create › Calendar link
        $this->get('/settings/account?partial=1')->assertOk()->assertSee('Log out other sessions')->assertDontSee('<html', false);
        $this->get('/settings/display?partial=1')->assertOk()->assertSee('First day of the week');
        $this->getJson('/calendar-sources')->assertOk(); // JSON vẫn như cũ
    }

    public function test_password_and_log_out_other_sessions_need_the_current_password(): void
    {
        $this->me->update(['password' => 'old-password']);
        $back = '/settings/account?partial=1';

        $this->from($back)->put('/settings/password', ['current_password' => 'nope', 'password' => 'new-password', 'password_confirmation' => 'new-password'])
            ->assertRedirect($back)->assertSessionHasErrors('current_password');
        $this->from($back)->put('/settings/password', ['current_password' => 'old-password', 'password' => 'new-password', 'password_confirmation' => 'new-password'])
            ->assertRedirect($back)->assertSessionHas('status', 'Password changed');
        $this->assertTrue(Hash::check('new-password', $this->me->fresh()->password));

        $this->from($back)->post('/settings/logout-others', ['password' => 'old-password'])->assertSessionHasErrorsIn('logout', 'password');
        $this->from($back)->post('/settings/logout-others', ['password' => 'new-password'])->assertRedirect($back)->assertSessionHas('status');
    }

    public function test_log_out_other_sessions_ends_the_other_browsers_and_keeps_this_one(): void
    {
        $this->me->update(['password' => 'secret-pass']);
        $this->get('/my-tasks')->assertOk();
        $before = session('password_hash_web'); // phiên của máy khác mang dấu mật khẩu lúc nó đăng nhập

        $this->post('/settings/logout-others', ['password' => 'secret-pass'])->assertSessionHas('status');
        $this->get('/my-tasks')->assertOk(); // trình duyệt này vẫn đăng nhập

        $this->withSession(['password_hash_web' => $before])->get('/my-tasks')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_changing_my_password_keeps_this_browser_and_ends_the_others(): void
    {
        $this->me->update(['password' => 'old-password']);
        $this->get('/my-tasks')->assertOk();
        $before = session('password_hash_web');

        $this->put('/settings/password', ['current_password' => 'old-password', 'password' => 'new-password', 'password_confirmation' => 'new-password']);
        $this->get('/my-tasks')->assertOk();

        $this->withSession(['password_hash_web' => $before])->get('/my-tasks')->assertRedirect('/login');
    }

    public function test_choosing_the_first_password_keeps_me_signed_in(): void // BR01.04
    {
        $this->me->forceFill(['password' => 'from-email', 'must_change_password' => true])->save();
        $this->get('/first-password')->assertOk();

        $this->post('/first-password', ['password' => 'my-own-pass', 'password_confirmation' => 'my-own-pass'])->assertRedirect('/');
        $this->get('/my-tasks')->assertOk();
    }

    public function test_display_and_about_me(): void
    {
        $this->patchJson('/settings/display', ['week_start' => 0, 'toast_seconds' => 10, 'compact' => true, 'row_numbers' => true])->assertOk();
        $this->patchJson('/settings/display', ['toast_seconds' => 7])->assertUnprocessable();
        $this->assertSame([0, 10, true, true], [(int) $this->me->fresh()->week_start, $this->me->fresh()->toast_seconds, $this->me->fresh()->compact, $this->me->fresh()->row_numbers]);
        $this->get('/my-tasks')->assertOk()->assertSee('data-compact', false)->assertSee('weekStart\u0022:0', false);
    }

    /** Chrome báo tên cũ Asia/Saigon; PHP trên Linux (thiếu tzdata-legacy) không nhận nên phải chuẩn hóa trước khi kiểm */
    public function test_browser_legacy_time_zone_is_saved_under_its_canonical_name(): void
    {
        $this->patchJson('/settings/display', ['timezone' => 'Asia/Saigon'])->assertOk();
        $this->assertSame('Asia/Ho_Chi_Minh', $this->me->fresh()->timezone);
        $this->patchJson('/settings/display', ['timezone' => 'Foo/Bar'])->assertUnprocessable();
        $this->assertSame('Asia/Ho_Chi_Minh', $this->me->fresh()->timezone);
    }

    public function test_out_of_office_pauses_email_and_shows_to_teammates(): void
    {
        $mate = User::factory()->create(['name' => 'Mate']);
        $stranger = User::factory()->create(['name' => 'Stranger']);
        $project = app(ProjectService::class)->create($this->me, 'Team');
        $project->members()->create(['user_id' => $mate->id, 'role' => ProjectMember::EDITOR]);
        $today = now('UTC')->toDateString();

        $this->putJson('/settings/away', ['ranges' => [['start' => $today, 'end' => '2020-01-01']], 'pause' => true])->assertUnprocessable();
        $this->putJson('/settings/away', ['ranges' => [['start' => '2020-01-01', 'end' => '2020-01-03'], ['start' => $today, 'end' => now('UTC')->addDays(2)->toDateString()]], 'pause' => true])
            ->assertOk()->assertJsonPath('until', now('UTC')->addDays(2)->toDateString())->assertJsonCount(2, 'ranges');
        $me = $this->me->fresh();
        $this->assertTrue($me->notificationsPaused());
        $me->update(['away_pause' => false]);
        $this->assertFalse($me->fresh()->notificationsPaused());

        $seen = People::of($mate);
        $this->assertSame([[$today, now('UTC')->addDays(2)->toDateString()]], $seen['Me Person']['away']); // khoảng đã qua không gửi
        $this->assertArrayNotHasKey('Stranger', $seen);
    }

    public function test_pause_notifications_browser_notifications_and_inbox_peek(): void
    {
        $this->patchJson('/settings/notifications', ['notify_paused_until' => now()->subHour()->toIso8601String()])->assertUnprocessable();
        $this->patchJson('/settings/notifications', ['notify_paused_until' => now()->addHour()->toIso8601String(), 'browser_notify' => true])->assertOk();
        $this->assertTrue($this->me->fresh()->notificationsPaused());
        $this->assertTrue($this->me->fresh()->browser_notify);
        $this->patchJson('/settings/notifications', ['notify_paused_until' => null])->assertOk();
        $this->assertFalse($this->me->fresh()->notificationsPaused());

        $this->getJson('/inbox/peek')->assertOk()->assertJson(['count' => 0, 'last' => null]);
        $task = Task::create(['creator_id' => $this->me->id, 'assignee_id' => $this->me->id, 'title' => 'From email', 'status' => Task::TODO]);
        InboxNotification::send($this->me->id, 'email_task', $task, $this->me->id);
        $this->getJson('/inbox/peek')->assertJson(['count' => 1, 'last' => ['title' => 'From email']]); // 2026-11-19: số thông báo chưa đọc
    }

    /** Rà soát L4: hai người trùng tên không đè nhau; nhãn như trên trang (tên kèm email). */
    public function test_people_with_the_same_name_keep_their_own_entry(): void
    {
        $a = User::factory()->create(['name' => 'Lan', 'about' => 'A']);
        $b = User::factory()->create(['name' => 'Lan', 'about' => 'B']);
        $project = app(ProjectService::class)->create($this->me, 'Team');
        $project->members()->createMany([['user_id' => $a->id, 'role' => ProjectMember::EDITOR], ['user_id' => $b->id, 'role' => ProjectMember::EDITOR]]);

        $seen = People::of($this->me);
        $this->assertSame(['A', 'B'], [$seen["Lan ($a->email)"]['about'] ?? null, $seen["Lan ($b->email)"]['about'] ?? null]);
    }
}
