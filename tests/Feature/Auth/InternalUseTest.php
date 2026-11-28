<?php

namespace Tests\Feature\Auth;

use App\Mail\NotificationMail;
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

        // 2026-11-21: chỉ tên + email; mật khẩu tự sinh, luôn gửi email
        Mail::fake();
        $this->actingAs($admin)->post('/admin/users', ['name' => 'Lan Pham', 'email' => 'Lan@Example.edu'])
            ->assertRedirect()->assertSessionHasNoErrors();
        $lan = User::where('email', 'lan@example.edu')->sole();
        $this->assertSame(['Lan Pham', 'user', false, true], [$lan->name, $lan->role, $lan->is_locked, $lan->must_change_password]);
        $this->assertTrue($lan->hasVerifiedEmail()); // Q13: quản trị viên cấp cho đúng email, địa chỉ chung nhận ra ngay
        $this->assertSame(1, $lan->fields()->count());   // dữ liệu mặc định như đăng ký (User::created)
        $this->assertGreaterThan(0, $lan->views()->count());
        $this->assertSame(5, $lan->workingHours()->count());
        $password = null;
        Mail::assertNothingQueued(); // mật khẩu không vào hàng đợi (bảng jobs, failed_jobs)
        Mail::assertSent(NotificationMail::class, function ($m) use (&$password) {
            $password = $m->data['password'] ?? null;

            return $m->hasTo('lan@example.edu') && $m->kind === 'account' && $m->data['email'] === 'lan@example.edu';
        });
        $this->assertSame(12, strlen($password));

        $this->actingAs($admin)->post('/admin/users', ['name' => 'Dup', 'email' => 'lan@example.edu'])->assertSessionHasErrors('email');

        // Lần đăng nhập đầu: mọi trang đưa về đặt mật khẩu mới; mật khẩu trong email hết tác dụng sau đó
        auth()->logout();
        $this->post('/login', ['email' => 'lan@example.edu', 'password' => $password]);
        $this->assertAuthenticatedAs($lan);
        $this->get('/my-tasks')->assertRedirect(route('password.first'));
        $this->getJson('/inbox')->assertForbidden();
        $this->get(route('password.first'))->assertOk()->assertSee('Choose your password');
        $this->post(route('password.first.store'), ['password' => $password, 'password_confirmation' => $password])->assertSessionHasErrors('password');
        $this->post(route('password.first.store'), ['password' => 'my-own-pass-42', 'password_confirmation' => 'my-own-pass-42'])->assertRedirect('/');
        $this->assertFalse($lan->fresh()->must_change_password);
        $this->get('/my-tasks')->assertOk();

        auth()->logout();
        $this->post('/login', ['email' => 'lan@example.edu', 'password' => $password]);
        $this->assertGuest();
    }

    /** Thư cấp tài khoản gửi thẳng (không queue) nên lỗi gửi thật báo được cho quản trị viên; tài khoản vẫn được tạo. */
    public function test_admin_is_told_when_the_account_email_cannot_be_sent(): void
    {
        config(['mail.default' => 'missing-mailer']);
        $admin = User::factory()->create(['role' => 'admin']);
        $this->actingAs($admin)->post('/admin/users', ['name' => 'Bao', 'email' => 'bao@example.edu'])
            ->assertSessionHas('status', fn ($s) => str_contains($s, 'could not be sent'));
        $this->assertTrue(User::where('email', 'bao@example.edu')->sole()->must_change_password);
    }

    public function test_only_administrators_create_accounts(): void
    {
        $this->actingAs(User::factory()->create())->post('/admin/users', ['name' => 'X', 'email' => 'x@kairo.test'])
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
