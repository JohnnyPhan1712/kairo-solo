<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use App\Services\ProjectService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/** Khi tắt đăng ký bằng REGISTRATION=false: /register và /login/check trả 404, chỉ mời người đã có tài khoản; luồng cấp tài khoản cũ đã gỡ bỏ (2026-12-13). */
class InternalUseTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['app.registration' => false]);
    }

    public function test_registration_and_email_check_are_off(): void
    {
        User::factory()->create(['email' => 'me@kairo.test']);

        $this->get('/register')->assertNotFound();
        $this->post('/register', ['name' => 'X', 'email' => 'x@kairo.test', 'password' => 'password'])->assertNotFound();
        $this->assertDatabaseMissing('users', ['email' => 'x@kairo.test']);
        $this->postJson('/login/check', ['email' => 'me@kairo.test'])->assertNotFound(); // không còn dò email nào có tài khoản
        $this->get('/login')->assertOk()->assertDontSee('Create an account');
    }

    public function test_admin_account_provisioning_and_first_password_routes_are_removed(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $this->actingAs($admin)->get('/admin/users')->assertOk()->assertDontSee('Create user')->assertDontSee('New account');
        $this->actingAs($admin)->post('/admin/users', ['name' => 'Lan Pham', 'email' => 'lan@example.edu'])->assertMethodNotAllowed();
        $this->assertDatabaseMissing('users', ['email' => 'lan@example.edu']);

        $this->actingAs($admin)->get('/first-password')->assertNotFound();
        $this->actingAs($admin)->post('/first-password', ['password' => 'my-own-pass-42', 'password_confirmation' => 'my-own-pass-42'])->assertNotFound();
    }

    public function test_invitations_only_go_to_existing_accounts_when_registration_is_off(): void
    {
        Mail::fake();
        $owner = User::factory()->create();
        $known = User::factory()->create(['email' => 'known@example.edu']);
        $project = app(ProjectService::class)->create($owner, 'Team');

        $this->actingAs($owner)->postJson("/projects/{$project->id}/invitations", ['emails' => ['KNOWN@example.edu', 'stranger@example.edu'], 'role' => 'editor'])
            ->assertOk()->assertJsonCount(0, 'invited')->assertJsonPath('added.0.email', $known->email) // 2026-11-21: có tài khoản thì vào thẳng
            ->assertJson(['unknown' => ['stranger@example.edu']]);
        $this->assertDatabaseMissing('project_invitations', ['email' => 'stranger@example.edu']);
    }
}
