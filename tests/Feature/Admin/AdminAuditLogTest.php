<?php

namespace Tests\Feature\Admin;

use App\Models\AuditLog;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Quản trị: nhật ký thao tác, chỉ siêu dữ liệu. UC16.02 (FR45, BR15.01). */
class AdminAuditLogTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::factory()->create(['name' => 'Ops Admin', 'role' => 'admin', 'timezone' => 'Asia/Ho_Chi_Minh']);
    }

    /** Tạo tài khoản đã ghi nhật ký field, view mặc định: xóa đi để mỗi test chỉ thấy dòng của chính nó. */
    private function clean(): void
    {
        DB::table('audit_logs')->delete();
    }

    private function log(?User $by, string $action, string $at, string $type = 'task', int $id = 1, ?string $ip = '198.51.100.7'): AuditLog
    {
        return AuditLog::forceCreate(['user_id' => $by?->id, 'action' => $action, 'auditable_type' => $type, 'auditable_id' => $id,
            'ip' => $ip, 'user_agent' => 'Mozilla', 'created_at' => $at]);
    }

    private function logs(string $query = ''): array
    {
        return $this->actingAs($this->admin)->get('/admin/audit-logs?'.$query)->assertOk()
            ->viewData('logs')->map(fn ($l) => $l->action.'@'.$l->created_at->format('md'))->all();
    }

    public function test_lists_newest_first_with_who_what_where_and_when(): void
    {
        $lan = User::factory()->create(['name' => 'Lan Pham']);
        $this->clean();
        $this->log($lan, 'created', '2026-10-18 20:30:00', 'task', 1049);
        $this->log(null, 'updated', '2026-10-19 09:12:00', 'project', 12, null);

        $this->actingAs($this->admin)->get('/admin/audit-logs')->assertOk()
            ->assertSeeInOrder(['System', 'Project', '#12', 'Not recorded', 'Lan Pham', 'Task', '#1049', '198.51.100.7'])
            ->assertSee('Oct 19, 2026 16:12'); // 09:12 UTC theo múi giờ của quản trị viên (UTC+7)
        $this->assertSame(['updated@1019', 'created@1018'], $this->logs());
    }

    /** Rà soát P6: bộ lọc lấy người đã có nhật ký (không DISTINCT cả bảng) và danh sách action cố định gồm mọi action có trong bảng. */
    public function test_filter_lists_people_with_logs_and_every_action(): void
    {
        $lan = User::factory()->create(['name' => 'Lan Pham']);
        $quiet = User::factory()->create(['name' => 'Quiet Person']);
        $this->clean();
        $this->log($lan, 'created', '2026-10-18 20:30:00');

        $view = $this->actingAs($this->admin)->get('/admin/audit-logs')->assertOk();
        $this->assertSame([$lan->id => 'Lan Pham'], $view->viewData('people')->all());
        $this->assertNotContains($quiet->id, $view->viewData('people')->keys());

        // Action ghi được ở mọi luồng khác đều phải có trong danh sách lọc
        $this->actingAs($lan);
        $task = Task::create(['creator_id' => $lan->id, 'assignee_id' => $lan->id, 'title' => 'A', 'status' => Task::TODO]);
        $task->update(['status' => Task::DONE]);
        $this->assertSame([], array_diff(AuditLog::distinct()->pluck('action')->all(), AuditLog::ACTIONS));
    }

    public function test_shows_metadata_only_never_titles_or_values(): void
    {
        $lan = User::factory()->create();
        $this->clean();
        $this->actingAs($lan);
        $task = Task::create(['creator_id' => $lan->id, 'assignee_id' => $lan->id, 'title' => 'Secret essay draft', 'status' => Task::TODO]);
        $task->update(['title' => 'Renamed private plan']);
        $this->assertTrue(AuditLog::where('auditable_type', 'task')->where('new_values', 'like', '%Secret essay%')->exists()); // có lưu, nhưng không lộ ra

        $res = $this->actingAs($this->admin)->get('/admin/audit-logs')->assertOk()
            ->assertDontSee('Secret essay draft')->assertDontSee('Renamed private plan');

        foreach ($res->viewData('logs') as $row) {
            $this->assertEqualsCanonicalizing(['id', 'user_id', 'action', 'auditable_type', 'auditable_id', 'ip', 'created_at'], array_keys($row->getAttributes()));
        }
    }

    public function test_filters_by_user_system_action_and_inclusive_date_range_in_admin_time_zone(): void
    {
        $lan = User::factory()->create();
        $huy = User::factory()->create();
        $this->clean();
        $this->log($lan, 'created', '2026-10-10 10:00:00');
        $this->log($huy, 'deleted', '2026-10-11 10:00:00');
        $this->log(null, 'created', '2026-10-12 10:00:00');
        $this->log($lan, 'completed', '2026-10-13 16:30:00');  // 23:30 ngày 13 ở UTC+7
        $this->log($lan, 'updated', '2026-10-13 17:30:00');    // 00:30 ngày 14 ở UTC+7

        $this->assertSame(['created@1010', 'completed@1013', 'updated@1013'], array_reverse($this->logs("user={$lan->id}")));
        $this->assertSame(['created@1012'], $this->logs('user=system'));
        $this->assertSame(['created@1012', 'created@1010'], $this->logs('action=created'));
        $this->assertSame(['created@1010'], $this->logs("user={$lan->id}&action=created"));
        $this->assertSame(['completed@1013', 'created@1012', 'deleted@1011'], $this->logs('from=2026-10-11&to=2026-10-13'));
        $this->assertSame(['updated@1013'], $this->logs('from=2026-10-14'));
        $this->assertSame(['deleted@1011', 'created@1010'], $this->logs('to=2026-10-11'));
        $this->assertSame([], $this->logs('from=2026-12-01'));
    }

    public function test_rejects_bad_filters(): void
    {
        foreach (['user=abc', 'from=yesterday', 'to=2026-13-40', 'from=2026-10-12&to=2026-10-11', 'action='.str_repeat('a', 51)] as $query) {
            $this->actingAs($this->admin)->get('/admin/audit-logs?'.$query)->assertSessionHasErrors();
        }
    }

    public function test_is_paginated_and_keeps_filters_in_page_links(): void
    {
        $this->clean();
        foreach (range(1, 30) as $i) {
            $this->log(null, 'created', now()->subMinutes($i)->toDateTimeString(), 'task', $i);
        }

        $page1 = $this->actingAs($this->admin)->get('/admin/audit-logs?action=created')->viewData('logs');
        $this->assertSame([25, 30], [$page1->count(), $page1->total()]);
        $this->assertStringContainsString('action=created', $page1->nextPageUrl());
        $this->assertCount(5, $this->actingAs($this->admin)->get('/admin/audit-logs?action=created&page=2')->viewData('logs'));
    }

    public function test_empty_states(): void
    {
        $this->clean();
        $this->actingAs($this->admin)->get('/admin/audit-logs')->assertOk()->assertSee('Nothing has been logged yet');

        $this->log(null, 'created', '2026-10-10 10:00:00');
        $this->actingAs($this->admin)->get('/admin/audit-logs?action=deleted')->assertOk()->assertSee('No entries match these filters');
    }

    public function test_lock_and_unlock_show_up_in_the_log(): void
    {
        $user = User::factory()->create();
        $this->clean();
        $this->actingAs($this->admin)->patch("/admin/users/{$user->id}", ['is_locked' => true]);
        $this->actingAs($this->admin)->patch("/admin/users/{$user->id}", ['is_locked' => false]);

        $res = $this->actingAs($this->admin)->get('/admin/audit-logs?user='.$this->admin->id)->assertOk()
            ->assertSeeInOrder(['unlocked', 'Account', "#{$user->id}", 'locked']);
        $this->assertSame(['unlocked', 'locked'], $res->viewData('logs')->pluck('action')->all());
    }

    public function test_log_is_read_only(): void
    {
        $this->clean();
        $log = $this->log(null, 'created', '2026-10-10 10:00:00');

        foreach (['post', 'put', 'patch', 'delete'] as $verb) {
            $this->actingAs($this->admin)->$verb('/admin/audit-logs')->assertStatus(405);
        }
        $this->actingAs($this->admin)->delete("/admin/audit-logs/{$log->id}")->assertNotFound();
        $this->assertSame(1, AuditLog::count());
    }
}
