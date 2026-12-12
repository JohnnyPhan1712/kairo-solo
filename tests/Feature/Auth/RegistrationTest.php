<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_screen_can_be_rendered(): void
    {
        $response = $this->get('/register');

        $response->assertStatus(200);
    }

    /** Đợt 26: bước email của Log in / Sign up (như Atlassian) hỏi email đã có tài khoản chưa. */
    public function test_login_check_tells_whether_an_email_has_an_account(): void
    {
        User::factory()->create(['email' => 'me@kairo.test']);

        $this->postJson('/login/check', ['email' => 'ME@kairo.test'])->assertOk()->assertExactJson(['exists' => true]);
        $this->postJson('/login/check', ['email' => 'new@kairo.test'])->assertOk()->assertExactJson(['exists' => false]);
        $this->postJson('/login/check', ['email' => 'not an email'])->assertUnprocessable();
    }

    public function test_new_users_can_register(): void
    {
        $response = $this->post('/register', [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'password' => 'password', // Đợt 26: không còn ô nhập lại mật khẩu
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('my-tasks', absolute: false));
    }

    public function test_registration_saves_the_canonical_name_of_a_legacy_browser_time_zone(): void
    {
        $this->post('/register', ['name' => 'Tz User', 'email' => 'tz@example.com', 'password' => 'password', 'timezone' => 'Asia/Calcutta']);
        $this->assertSame('Asia/Kolkata', User::where('email', 'tz@example.com')->value('timezone'));
        auth()->logout();
        $this->post('/register', ['name' => 'Bad', 'email' => 'bad@example.com', 'password' => 'password', 'timezone' => 'Foo/Bar'])->assertSessionHasErrors('timezone');
    }
}
