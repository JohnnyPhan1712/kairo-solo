<?php

namespace Tests\Feature\Admin;

use App\Models\AuditLog;
use App\Models\User;
use App\Services\AdminUserService;
use App\Services\ProjectService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

/** Quản trị: danh sách, khóa, mở khóa tài khoản. UC16.01 (BR16.01, BR15.01). */
class AdminUsersTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->create(['name' => 'Ops Admin', 'email' => 'ops@example.org', 'role' => 'admin']); // email cố định: email ngẫu nhiên có "lan" làm phép tìm q=Lan lẫn admin
    }

    private function lock(User $target, bool $locked = true)
    {
        return $this->actingAs($this->admin)->patch("/admin/users/{$target->id}", ['is_locked' => $locked]);
    }

    /** UC03.06: quản trị viên chỉ chuyển được dự án của tài khoản đang bị khóa, cho Biên tập còn hoạt động. */
    public function test_admin_hands_over_projects_of_a_locked_owner_only(): void
    {
        [$owner, $editor, $viewer] = User::factory()->count(3)->create()->all();
        $project = app(ProjectService::class)->create($owner, 'Orphan project');
        $project->members()->createMany([['user_id' => $editor->id, 'role' => 'editor'], ['user_id' => $viewer->id, 'role' => 'viewer']]);
        $put = fn (User $to) => $this->actingAs($this->admin)->put("/admin/projects/{$project->id}/owner", ['user_id' => $to->id]);

        $put($editor)->assertForbidden(); // chủ chưa bị khóa
        $this->get('/admin/users')->assertDontSee('Orphan project');
        $this->lock($owner);
        $this->get('/admin/users')->assertSee('Orphan project')->assertSee('New owner of Orphan project');
        $this->actingAs($editor)->put("/admin/projects/{$project->id}/owner", ['user_id' => $editor->id])->assertForbidden();
        $put($viewer)->assertSessionHasErrors('user_id');
        $put($editor)->assertRedirect()->assertSessionHas('status');

        $this->assertSame(['editor', 'owner'], [$project->roleOf($owner), $project->roleOf($editor)]);
        $this->assertDatabaseHas('audit_logs', ['user_id' => $this->admin->id, 'auditable_type' => 'project_member', 'action' => 'updated', 'project_id' => $project->id]);
        $put($viewer)->assertForbidden();
    }

    public function test_only_administrators_open_the_admin_pages(): void
    {
        $this->get('/admin/users')->assertRedirect('/login');
        $this->get('/admin/audit-logs')->assertRedirect('/login');

        $user = User::factory()->create();
        $this->actingAs($user)->get('/admin/users')->assertForbidden();
        $this->actingAs($user)->get('/admin/audit-logs')->assertForbidden();
        $this->actingAs($user)->patch("/admin/users/{$this->admin->id}", ['is_locked' => true])->assertForbidden();
        $this->assertFalse($this->admin->fresh()->is_locked);
    }

    public function test_list_shows_account_details_and_filters_by_search_role_and_status(): void
    {
        $lan = User::factory()->create(['name' => 'Lan Pham', 'email' => 'lan@example.edu']);
        $huy = User::factory()->create(['name' => 'Huy Le', 'email' => 'huy.le@example.edu', 'is_locked' => true]);
        $lan->projects()->attach(DB::table('projects')->insertGetId(['name' => 'P', 'created_at' => now(), 'updated_at' => now()]), ['role' => 'editor']);

        $names = fn ($query) => $this->actingAs($this->admin)->get('/admin/users?'.$query)->assertOk()
            ->viewData('users')->pluck('name')->sort()->values()->all();

        $this->actingAs($this->admin)->get('/admin/users')->assertOk()->assertSee('Lan Pham')->assertSee('lan@example.edu')->assertSee('Locked');
        $this->assertSame(['Huy Le', 'Lan Pham', 'Ops Admin'], $names(''));
        $this->assertSame(['Huy Le'], $names('q=huy.le'));          // theo email
        $this->assertSame(['Lan Pham'], $names('q=Lan'));           // theo tên
        $this->assertSame([], $names('q=%25'));                     // % là ký tự thường, không phải ký tự đại diện
        $this->assertSame(['Ops Admin'], $names('role=admin'));
        $this->assertSame(['Huy Le'], $names('status=locked'));
        $this->assertSame(['Lan Pham', 'Ops Admin'], $names('status=active'));
        $this->assertSame(['Lan Pham'], $names('status=active&role=user'));
        $this->assertSame(1, $this->actingAs($this->admin)->get('/admin/users?q=Lan')->viewData('users')->first()->memberships_count);
        $this->actingAs($this->admin)->get('/admin/users?role=root')->assertSessionHasErrors('role');
    }

    public function test_list_is_paginated_and_keeps_filters_in_page_links(): void
    {
        User::factory()->count(30)->create(['name' => 'Bulk User']);

        $page1 = $this->actingAs($this->admin)->get('/admin/users?q=Bulk')->viewData('users');
        $this->assertSame([25, 30], [$page1->count(), $page1->total()]);
        $this->assertStringContainsString('q=Bulk', $page1->nextPageUrl());
        $this->assertCount(5, $this->actingAs($this->admin)->get('/admin/users?q=Bulk&page=2')->viewData('users'));
    }

    public function test_lock_sets_flag_ends_sessions_and_writes_the_log(): void
    {
        $user = User::factory()->create();
        DB::table('sessions')->insert(['id' => 's1', 'user_id' => $user->id, 'payload' => 'x', 'last_activity' => time()]);
        DB::table('sessions')->insert(['id' => 's2', 'user_id' => $this->admin->id, 'payload' => 'x', 'last_activity' => time()]);

        $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.9'])->lock($user)
            ->assertRedirect()->assertSessionHasNoErrors()->assertSessionHas('status');

        $this->assertTrue($user->fresh()->is_locked);
        $this->assertSame(['s2'], DB::table('sessions')->pluck('id')->all()); // chỉ session của người bị khóa
        $log = AuditLog::where('auditable_type', 'user')->sole();
        $this->assertSame(['locked', $this->admin->id, $user->id, '203.0.113.9'], [$log->action, $log->user_id, $log->auditable_id, $log->ip]);
        $this->assertTrue((bool) $log->new_values['is_locked']);
    }

    public function test_locked_user_is_signed_out_on_the_next_request_and_cannot_sign_in(): void
    {
        $user = User::factory()->create();
        $this->lock($user);

        $this->actingAs($user->fresh())->get('/profile')->assertRedirect('/login');
        $this->assertGuest();
        $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_unlock_lets_the_account_sign_in_again_and_is_logged(): void
    {
        $user = User::factory()->create(['is_locked' => true]);

        $this->lock($user, false)->assertSessionHasNoErrors();

        $this->assertFalse($user->fresh()->is_locked);
        $this->assertSame('unlocked', AuditLog::where('auditable_type', 'user')->sole()->action);
        $this->post('/logout');
        $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertRedirect();
        $this->assertAuthenticatedAs($user);
    }

    public function test_locking_a_locked_account_again_changes_and_logs_nothing(): void
    {
        $user = User::factory()->create(['is_locked' => true]);

        $this->lock($user)->assertSessionHasNoErrors();

        $this->assertSame(0, AuditLog::where('auditable_type', 'user')->count());
    }

    public function test_administrator_cannot_lock_themselves(): void
    {
        $this->lock($this->admin)->assertSessionHasErrors(['is_locked' => "You can't lock your own account."]);

        $this->assertFalse($this->admin->fresh()->is_locked);
        $this->assertSame(0, AuditLog::where('auditable_type', 'user')->count());
    }

    public function test_administrator_can_lock_another_administrator_while_one_stays_active(): void
    {
        $other = User::factory()->create(['role' => 'admin']);

        $this->lock($other)->assertSessionHasNoErrors();

        $this->assertTrue($other->fresh()->is_locked);
    }

    public function test_last_active_administrator_cannot_be_locked(): void
    {
        // Chỉ xảy ra khi hai quản trị viên khóa nhau cùng lúc: người ra lệnh vừa bị khóa. Gọi thẳng service.
        $gone = User::factory()->create(['role' => 'admin', 'is_locked' => true]);

        try {
            app(AdminUserService::class)->setLocked($this->admin, $gone, true);
            $this->fail('Phải từ chối khóa quản trị viên cuối cùng.');
        } catch (ValidationException $e) {
            $this->assertSame('At least one administrator must stay active.', $e->errors()['is_locked'][0]);
        }

        $this->assertFalse($this->admin->fresh()->is_locked);
        $this->assertSame(0, AuditLog::where('auditable_type', 'user')->count());
    }

    public function test_patch_only_changes_the_lock_flag(): void
    {
        $user = User::factory()->create(['name' => 'Lan']);

        $this->actingAs($this->admin)->patch("/admin/users/{$user->id}", ['is_locked' => true, 'role' => 'admin', 'name' => 'Hacked', 'email' => 'x@y.z']);

        $user->refresh();
        $this->assertSame(['user', 'Lan', true], [$user->role, $user->name, $user->is_locked]);
        $this->actingAs($this->admin)->patch("/admin/users/{$user->id}", [])->assertSessionHasErrors('is_locked');
        $this->actingAs($this->admin)->patch("/admin/users/{$user->id}", ['is_locked' => 'maybe'])->assertSessionHasErrors('is_locked');
    }

    public function test_page_renders_lock_and_unlock_buttons_but_none_for_yourself(): void
    {
        User::factory()->create(['name' => 'Open One']);
        User::factory()->create(['name' => 'Shut One', 'is_locked' => true]);

        $html = $this->actingAs($this->admin)->get('/admin/users')->assertOk()->getContent();

        $this->assertSame(1, preg_match_all('#>\s*Lock</button>#', $html));
        $this->assertSame(1, preg_match_all('#>\s*Unlock</button>#', $html));
        $this->assertSame(2, substr_count($html, 'name="is_locked"')); // không có nút ở dòng của chính mình
        $this->assertStringNotContainsString('Create user', $html);
        $this->actingAs($this->admin)->post('/admin/users', ['name' => 'No', 'email' => 'no@example.org'])->assertMethodNotAllowed();
    }
}
