<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use App\Services\ProjectService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/** Rà soát S3, Đợt 7: dùng nội bộ. REGISTRATION=false thì không tự đăng ký, quản trị viên cấp tài khoản. */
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

    public function test_admin_creates_an_account_that_can_sign_in_with_default_data(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)->get('/admin/users')->assertOk()->assertSee('Create user');

        $this->actingAs($admin)->post('/admin/users', ['name' => 'Lan Pham', 'email' => 'Lan@Example.edu', 'password' => 'temp-pass-123'])
            ->assertRedirect()->assertSessionHasNoErrors();
        $lan = User::where('email', 'lan@example.edu')->sole();
        $this->assertSame(['Lan Pham', 'user', false], [$lan->name, $lan->role, $lan->is_locked]);
        $this->assertSame(1, $lan->fields()->count());   // dữ liệu mặc định như đăng ký (User::created)
        $this->assertGreaterThan(0, $lan->views()->count());
        $this->assertSame(5, $lan->workingHours()->count());

        $this->actingAs($admin)->post('/admin/users', ['name' => 'Dup', 'email' => 'lan@example.edu', 'password' => 'temp-pass-123'])
            ->assertSessionHasErrors('email');

        auth()->logout();
        $this->post('/login', ['email' => 'lan@example.edu', 'password' => 'temp-pass-123']);
        $this->assertAuthenticatedAs($lan);
    }

    public function test_only_administrators_create_accounts(): void
    {
        $this->actingAs(User::factory()->create())->post('/admin/users', ['name' => 'X', 'email' => 'x@kairo.test', 'password' => 'temp-pass-123'])
            ->assertForbidden();
        $this->assertDatabaseMissing('users', ['email' => 'x@kairo.test']);
    }

    public function test_invitations_only_go_to_existing_accounts(): void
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
