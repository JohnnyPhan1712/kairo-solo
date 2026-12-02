<?php

namespace Tests\Feature\Account;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/** Module tài khoản: UC01.01–UC01.03, BR13.03. */
class AccountTest extends TestCase
{
    use RefreshDatabase;

    private function hours(array $days = [1 => ['08:00', '17:00']]): array
    {
        return array_map(fn ($h) => ['start' => $h[0], 'end' => $h[1]], $days);
    }

    private function profile(User $user, array $data = [])
    {
        return $this->actingAs($user)->patch('/profile', $data + ['name' => $user->name, 'email' => $user->email]);
    }

    /** Đợt 26: giờ làm việc và nghỉ trưa lưu ở Settings › Schedule */
    private function schedule(User $user, array $data = [])
    {
        return $this->actingAs($user)->from('/settings/schedule?partial=1')->patch('/settings/schedule', $data + ['hours' => $this->hours()]);
    }

    public function test_register_uses_browser_timezone_and_lands_on_schedule(): void
    {
        $this->post('/register', ['name' => 'Lan', 'email' => 'lan@example.edu', 'password' => 'password',
            'password_confirmation' => 'password', 'timezone' => 'Europe/London'])->assertRedirect('/my-tasks');

        $this->assertSame('Europe/London', User::firstWhere('email', 'lan@example.edu')->timezone);
        $this->post('/logout');
        $this->post('/register', ['name' => 'X', 'email' => 'lan@example.edu', 'password' => 'password', 'password_confirmation' => 'password'])
            ->assertSessionHasErrors(['email' => 'This email is already registered. Sign in instead?']);
    }

    public function test_locked_account_cannot_sign_in_and_open_sessions_end(): void
    {
        $user = User::factory()->create(['is_locked' => true]);
        $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertSessionHasErrors('email');
        $this->assertGuest();

        $this->actingAs($user)->get('/profile')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_failed_login_reopens_page_at_password_step(): void
    {
        $user = User::factory()->create();
        $html = $this->followingRedirects()->from('/login')->post('/login', ['email' => $user->email, 'password' => 'sai'])->assertOk()->getContent();

        $this->assertStringContainsString('step: 2', $html);
        $this->assertMatchesRegularExpression('/id="l-pass"[^>]*\bautofocus\b/', $html);
        $this->assertDoesNotMatchRegularExpression('/id="l-email"[^>]*\bautofocus\b/', $html);
        $this->assertStringContainsString('value="'.$user->email.'"', $html);
        $this->assertMatchesRegularExpression('/Log in\s*<\/button>/', $html); // Đợt 26: nhãn như Atlassian
    }

    public function test_login_page_starts_at_email_step_with_prefilled_invite_email(): void
    {
        $html = $this->get('/login?email=moi@example.edu')->assertOk()->getContent();
        $this->assertStringContainsString('step: 1', $html);
        $this->assertStringContainsString('value="moi@example.edu"', $html);
        $this->assertMatchesRegularExpression('/id="l-email"[^>]*\bautofocus\b/', $html);
        // Không JS: luật hiện form nằm trong @layer base (cùng layer với [x-cloak] của app.css), nút chỉ chạy bằng JS bị ẩn
        $this->assertStringContainsString('<noscript><style>@layer base {', $html);
        $this->assertMatchesRegularExpression('/class="btn btn-primary js-only[^"]*"[^>]*>\s*Continue/', $html);
    }

    public function test_forgot_password_does_not_reveal_who_has_an_account(): void
    {
        User::factory()->create(['email' => 'known@example.edu']);
        $known = $this->post('/forgot-password', ['email' => 'known@example.edu'])->getSession()->get('status');
        $unknown = $this->post('/forgot-password', ['email' => 'nobody@example.edu'])->getSession()->get('status');
        $this->assertSame($known, $unknown);
    }

    public function test_profile_saves_details_and_working_hours_and_timezone_comes_from_the_browser(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->get('/settings/schedule?partial=1')->assertOk()->assertSee('Working hours')->assertSee('Monday');
        $this->actingAs($user)->get('/profile?partial=1')->assertOk()->assertDontSee('Working hours');

        $this->profile($user, ['name' => 'New'])->assertRedirect('/profile?partial=1')->assertSessionHasNoErrors();
        $this->assertCount(5, $user->workingHours); // Profile không đụng giờ làm
        $this->schedule($user, ['hours' => $this->hours([1 => ['09:00', '12:15'], 6 => ['13:00', '15:00']])])
            ->assertRedirect('/settings/schedule?partial=1')->assertSessionHasNoErrors()->assertSessionHas('status', 'Working hours saved');

        $user->refresh();
        $this->assertSame('New', $user->name);
        // Đợt 26: múi giờ không còn trong Profile, trình duyệt tự gửi qua Display
        $this->patchJson('/settings/display', ['timezone' => 'Nowhere/City'])->assertUnprocessable();
        $this->patchJson('/settings/display', ['timezone' => 'Asia/Bangkok'])->assertOk();
        $this->assertSame('Asia/Bangkok', $user->fresh()->timezone);
        $this->assertSame([1 => '09:00:00', 6 => '13:00:00'], $user->workingHours()->pluck('start_time', 'weekday')->all());
    }

    public function test_working_hours_must_use_15_minute_steps_and_end_after_start(): void
    {
        $user = User::factory()->create();
        $this->schedule($user, ['hours' => $this->hours([1 => ['09:10', '12:00'], 2 => ['12:00', '11:00']])])
            ->assertSessionHasErrors(['hours.1.start', 'hours.2.end']);
        $this->assertCount(5, $user->workingHours); // không đổi gì
    }

    public function test_lunch_break_is_optional_and_stays_within_working_hours(): void
    {
        $user = User::factory()->create();
        $save = fn (array $data) => $this->actingAs($user)->patchJson('/settings/schedule', $data + ['hours' => $this->hours()]);
        $save(['lunch' => ['start' => '12:00', 'end' => '13:00']])->assertOk();
        $this->assertSame(['08:00', '17:00', ['12:00', '13:00']], $user->fresh()->dayHours()[1]);
        $this->get('/settings/schedule?partial=1')->assertOk()->assertSee('Lunch break')->assertDontSee('type="time"', false); // giờ 24 giờ, không theo ngôn ngữ trình duyệt

        $save([])->assertOk(); // không gửi thì giữ nguyên
        foreach ([['07:00', '08:30'], ['16:30', '17:30'], ['13:00', '12:00'], ['12:10', '13:00']] as [$start, $end]) {
            $save(['lunch' => ['start' => $start, 'end' => $end]])->assertUnprocessable();
        }
        $save(['lunch' => ['start' => '12:00']])->assertUnprocessable()->assertJsonValidationErrors('lunch.end');
        $this->assertSame(['12:00', '13:00'], $user->fresh()->dayHours()[1][2]);

        $this->patchJson('/settings/schedule', ['hours' => $this->hours([1 => ['13:00', '17:00']])])->assertUnprocessable(); // chỉ đổi giờ làm: vẫn kiểm nghỉ trưa đang lưu
        $save(['lunch' => null])->assertOk();
        $this->assertNull($user->fresh()->dayHours()[1][2]);
    }

    public function test_password_change_needs_current_password(): void
    {
        $user = User::factory()->create();
        $put = fn (array $data) => $this->actingAs($user)->put('/settings/password', $data + ['password' => 'new-password', 'password_confirmation' => 'new-password']);
        $put([])->assertSessionHasErrors('current_password');
        $put(['current_password' => 'wrong'])->assertSessionHasErrors('current_password');
        // X3 (rà soát 2026-11-17): Profile không còn là đường đổi mật khẩu thứ hai
        $this->profile($user, ['current_password' => 'password', 'password' => 'new-password', 'password_confirmation' => 'new-password'])
            ->assertSessionHasNoErrors();
        $this->assertTrue(Hash::check('password', $user->fresh()->password));
        $put(['current_password' => 'password'])->assertSessionHasNoErrors();
        $this->assertTrue(Hash::check('new-password', $user->fresh()->password));
    }

    /** 2026-11-29: hộp Settings lưu Profile khi rời ô và Schedule khi đổi, bằng JSON (không nút Save) */
    public function test_profile_and_schedule_save_as_json_from_the_dialog(): void
    {
        $user = User::factory()->create(['name' => 'Old']);
        $this->actingAs($user)->patchJson('/profile', ['name' => '', 'about' => 'x'])->assertUnprocessable()->assertJsonValidationErrors('name');
        $this->patchJson('/profile', ['name' => 'New', 'about' => 'Hi'])->assertOk()->assertJson(['saved' => true]);
        $this->assertSame(['New', 'Hi'], [$user->fresh()->name, $user->fresh()->about]);

        $this->patchJson('/settings/schedule', ['hours' => [2 => ['start' => '10:00', 'end' => '09:00']]])->assertUnprocessable();
        $this->patchJson('/settings/schedule', ['hours' => [2 => ['start' => '09:00', 'end' => '11:30']]])->assertOk()->assertJson(['saved' => true]);
        $this->assertSame([2 => '09:00:00'], $user->workingHours()->pluck('start_time', 'weekday')->all());
    }

    public function test_accounts_cannot_be_deleted(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user)->delete('/profile')->assertStatus(405); // BR13.03: chỉ khóa
    }
}
