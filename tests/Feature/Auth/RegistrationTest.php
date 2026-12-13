<?php

namespace Tests\Feature\Auth;

use App\Mail\ProjectInvitationMail;
use App\Models\User;
use App\Services\ProjectService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_self_registration_is_enabled_by_default(): void
    {
        $this->assertTrue(config('app.registration'));
        $this->get('/login')->assertOk()->assertSee('Create an account');
    }

    public function test_open_registration_allows_inviting_new_emails_and_adding_existing_users(): void
    {
        Mail::fake();
        $owner = User::factory()->create();
        $known = User::factory()->create(['email' => 'known@example.edu']);
        $project = app(ProjectService::class)->create($owner, 'Team');

        $this->actingAs($owner)->postJson("/projects/{$project->id}/invitations", [
            'emails' => ['known@example.edu', 'newcomer@example.edu'],
            'role' => 'editor',
        ])->assertOk()
            ->assertJsonPath('added.0.email', $known->email)
            ->assertJsonCount(1, 'invited')
            ->assertJsonPath('unknown', []);

        $this->assertDatabaseHas('project_invitations', ['project_id' => $project->id, 'email' => 'newcomer@example.edu', 'role' => 'editor']);
        Mail::assertQueued(ProjectInvitationMail::class, fn ($m) => $m->hasTo('newcomer@example.edu'));
    }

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
