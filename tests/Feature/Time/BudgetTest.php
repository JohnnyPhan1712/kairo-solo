<?php

namespace Tests\Feature\Time;

use App\Mcp\Servers\KairoServer;
use App\Models\AuditLog;
use App\Models\Project;
use App\Models\ProjectMember;
use App\Models\ProjectRate;
use App\Models\Task;
use App\Models\TimeEntry;
use App\Models\User;
use App\Services\AuditService;
use App\Services\ProjectService;
use App\Services\TemplateService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Budget, đơn giá của dự án: UC07.03 (BR07.03). */
class BudgetTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private User $editor;

    private User $viewer;

    private Project $project;

    private string $url;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-11-18 05:00:00'); // thứ Tư 12:00 ở Việt Nam
        [$this->owner, $this->editor, $this->viewer] = User::factory()->count(3)->create(['timezone' => 'Asia/Ho_Chi_Minh'])->all();
        $this->project = app(ProjectService::class)->create($this->owner, 'Team');
        $this->project->members()->create(['user_id' => $this->editor->id, 'role' => ProjectMember::EDITOR]);
        $this->project->members()->create(['user_id' => $this->viewer->id, 'role' => ProjectMember::VIEWER]);
        $this->project->update(['time_tracking' => true]);
        $this->url = "/projects/{$this->project->id}/budget";
    }

    private function task(array $a = []): Task
    {
        return Task::create($a + ['creator_id' => $this->owner->id, 'project_id' => $this->project->id, 'title' => 'T', 'status' => Task::TODO]);
    }

    private function log(?Task $task, User $user, int $minutes, string $day = '2026-11-18', ?bool $billable = null): void
    {
        TimeEntry::create(['billable' => $billable, 'task_id' => $task?->id, 'project_id' => $this->project->id, 'user_id' => $user->id, 'minutes' => $minutes, 'spent_on' => $day]);
    }

    private function save(array $data)
    {
        return $this->actingAs($this->owner)->putJson($this->url, $data);
    }

    /** Ví dụ của kế hoạch: Budget 10.000.000, Estimated 9.000.000, Actual 8.500.000. */
    public function test_budget_estimated_actual_and_a_rate_change_recalculates_all_of_it(): void
    {
        $a = $this->task(['assignee_id' => $this->owner->id, 'estimate_minutes' => 1200]);
        $this->task(['assignee_id' => $this->editor->id, 'estimate_minutes' => 1140, 'parent_id' => $a->id, 'status' => Task::DONE]);
        $this->task(['assignee_id' => $this->editor->id, 'estimate_minutes' => 60, 'is_milestone' => true]);
        foreach (['2026-11-02', '2026-11-03'] as $day) {
            $this->log($a, $this->owner, 600, $day);
        }
        $this->log($a, $this->editor, 1020, '2026-11-18');

        $j = $this->save(['enabled' => true, 'amount' => 10000000, 'rates' => [$this->owner->id => 300000, $this->editor->id => 150000]])->assertOk()->json();
        $this->assertSame(['10000000.00', 'VND', 80, true], [$j['amount'], $j['currency'], $j['alert_percent'], $j['enabled']]);
        $this->assertSame(['9000000.00', '8550000.00'], [$j['estimated'], $j['actual']]);
        $this->assertSame([['day' => '2026-11-02', 'cost' => '3000000.00'], ['day' => '2026-11-03', 'cost' => '3000000.00'], ['day' => '2026-11-18', 'cost' => '2550000.00']], $j['days']);

        $j = $this->save(['rates' => [$this->owner->id => 297500]])->assertOk()->json(); // dòng không gửi giữ nguyên
        $this->assertSame(['8950000.00', '8500000.00'], [$j['estimated'], $j['actual']]);
        $this->assertSame('150000.00', collect($j['people'])->firstWhere('id', $this->editor->id)['rate']);

        $week = $this->actingAs($this->owner)->getJson($this->url.'?period=week')->assertOk()->json();
        $this->assertSame(['0.00', '2550000.00'], [$this->cost($week, $this->owner), $this->cost($week, $this->editor)]);
        $this->assertSame('8500000.00', $week['actual']); // thanh luôn cả dự án (C8)
        $month = $this->getJson($this->url.'?period=month')->json();
        $this->assertSame('5950000.00', $this->cost($month, $this->owner));
    }

    private function cost(array $json, User $user): string
    {
        return collect($json['people'])->firstWhere('id', $user->id)['cost'];
    }

    public function test_money_is_exact_for_odd_minutes_and_decimal_rates(): void
    {
        $t = $this->task();
        foreach (range(1, 3) as $i) {
            $this->log($t, $this->editor, 20, "2026-11-0$i");
        }
        $j = $this->save(['currency' => 'USD', 'amount' => '99.99', 'rates' => [$this->editor->id => '10.01']])->assertOk()->json();
        $this->assertSame(['10.01', '99.99', 'USD'], [$j['actual'], $j['amount'], $j['currency']]); // 3 × 3,3366… không làm tròn từng lần
    }

    public function test_missing_numbers_are_named(): void
    {
        $parent = $this->task(); // việc cha có việc con đã ước tính: bỏ qua
        $this->task(['parent_id' => $parent->id, 'estimate_minutes' => 60, 'assignee_id' => $this->editor->id]);
        $none = $this->task();
        $this->task(['status' => Task::DONE]);
        $this->task(['is_milestone' => true]);
        app(AuditService::class)->batch(fn () => $this->task()->delete());
        $nobody = $this->task(['estimate_minutes' => 30]);
        $this->log($parent, $this->owner, 60);

        $j = $this->save(['rates' => [$this->owner->id => 0]])->assertOk()->json();
        $this->assertSame([$none->id], $j['no_estimate']);
        $this->assertSame([$nobody->id], $j['unassigned']);
        $this->assertSame([$this->editor->id], $j['no_rate']); // đơn giá 0 là đã nhập
        $this->assertSame(['0.00', '0.00'], [$j['estimated'], $j['actual']]);
    }

    public function test_time_of_moved_deleted_tasks_and_people_who_left_still_costs(): void
    {
        $other = app(ProjectService::class)->create($this->owner, 'Other');
        [$moved, $deleted] = [$this->task(), $this->task()];
        $this->log($moved, $this->editor, 60);
        $this->log($deleted, $this->editor, 60);
        $this->log(null, $this->editor, 60);
        $this->log($this->task(), $this->editor, 60);
        $moved->update(['project_id' => $other->id]);
        app(AuditService::class)->batch(fn () => $deleted->delete());
        $this->project->members()->where('user_id', $this->editor->id)->delete();

        $j = $this->save(['rates' => [$this->editor->id => 100]])->assertOk()->json();
        $this->assertSame(['400.00', '300.00', 180], [$j['actual'], $j['elsewhere'], $j['elsewhere_minutes']]);
        $this->assertTrue(collect($j['people'])->firstWhere('id', $this->editor->id)['former']);
        $this->assertNull(collect($j['people'])->firstWhere('id', $this->viewer->id));
        $this->assertSame('0.00', $this->actingAs($this->owner)->getJson("/projects/{$other->id}/budget")->json('actual'));
    }

    public function test_budget_needs_time_tracking_and_clean_values(): void
    {
        $this->project->update(['time_tracking' => false]);
        $this->save(['enabled' => true])->assertJsonValidationErrorFor('enabled');
        $this->project->update(['time_tracking' => true]);
        foreach ([['enabled' => null], ['currency' => null], ['alert_percent' => null], ['rates' => null], ['amount' => 0], ['amount' => -1], ['amount' => '1.234'], ['amount' => 'abc'], ['amount' => 1e15], ['currency' => 'JPY'], ['alert_percent' => 0], ['alert_percent' => 100],
            ['rates' => 'x'], ['rates' => [$this->editor->id => -1]], ['rates' => [$this->editor->id => '1.234']], ['rates' => [$this->editor->id => 1e11]], ['rates' => [$this->viewer->id => 5]],
            ['rates' => [User::factory()->create()->id => 5]], ['rates' => ['abc' => 5]]] as $bad) {
            $this->save($bad)->assertUnprocessable();
        }
        $this->assertSame(0, ProjectRate::count());

        $this->save(['amount' => 500, 'rates' => [$this->editor->id => 5]])->assertOk();
        $j = $this->save(['amount' => null, 'rates' => [$this->editor->id => null]])->assertOk()->json(); // bỏ trống
        $this->assertNull($j['amount']);
        $this->assertSame(0, ProjectRate::count());

        $this->project->update(['archived_at' => now()]);
        $this->save(['amount' => 5])->assertForbidden();
        $this->getJson($this->url)->assertOk();
    }

    public function test_a_time_budget_counts_minutes_and_each_type_keeps_its_own_number(): void
    {
        $t = $this->task(['assignee_id' => $this->editor->id, 'estimate_minutes' => 90]);
        $this->task(['estimate_minutes' => 30]); // chưa giao: giờ vẫn tính
        $this->log($t, $this->editor, 65, '2026-11-02');
        $this->log($t, $this->owner, 25);
        $cost = $this->save(['enabled' => true, 'amount' => 500, 'rates' => [$this->editor->id => 60]])->assertOk()->json();
        $this->assertSame(['cost', '500.00', null, '500.00'], [$cost['kind'], $cost['amount'], $cost['minutes'], $cost['total']]);

        $time = $this->save(['kind' => 'time', 'minutes' => 120])->assertOk()->json();
        $this->assertSame([120, 120, 90], [$time['total'], $time['estimated'], $time['actual']]);
        $this->assertSame([['day' => '2026-11-02', 'cost' => 65], ['day' => '2026-11-18', 'cost' => 25]], $time['days']);
        $this->assertSame([[], []], [$time['no_rate'], $time['unassigned']]);

        $back = $this->save(['kind' => 'cost'])->assertOk()->json();
        $this->assertSame(['500.00', 120, '65.00'], [$back['total'], $back['minutes'], $back['actual']]);
        foreach ([['kind' => 'x'], ['kind' => null], ['minutes' => 0], ['minutes' => 1.5], ['minutes' => 60000001]] as $bad) {
            $this->save($bad)->assertUnprocessable();
        }
        $this->actingAs($this->editor)->putJson($this->url, ['kind' => 'time'])->assertForbidden();
    }

    public function test_actual_counts_only_the_included_time_everywhere(): void
    {
        $t = $this->task();
        $this->log($t, $this->editor, 60, '2026-11-16', true);
        $this->log(null, $this->editor, 30, '2026-11-17', true);
        $this->log($t, $this->owner, 20, '2026-11-18', false);
        $this->log($t, $this->owner, 10);
        $j = $this->save(['enabled' => true, 'rates' => [$this->editor->id => 60, $this->owner->id => 60]])->assertOk()->json();
        $this->assertSame(['all', '120.00', 0], [$j['entries'], $j['actual'], $j['unset_minutes']]);

        foreach (['billable' => ['90.00', '30.00', '90.00', '0.00', 2], 'non_billable' => ['20.00', '0.00', '0.00', '20.00', 1]] as $entries => $want) {
            $j = $this->save(['entries' => $entries])->assertOk()->json();
            $this->assertSame($want, [$j['actual'], $j['elsewhere'], $this->cost($j, $this->editor), $this->cost($j, $this->owner), count($j['days'])], $entries);
            $this->assertSame(10, $j['unset_minutes']);
        }
        $j = $this->save(['kind' => 'time', 'rates' => [$this->owner->id => null]])->json();
        $this->assertSame([20, []], [$j['actual'], $j['no_rate']]);
        $this->assertSame([$this->owner->id], $this->save(['kind' => 'cost'])->json('no_rate'));
        $this->assertSame([], $this->save(['entries' => 'billable'])->json('no_rate')); // giờ không tính thì không đòi đơn giá
        $this->save(['entries' => 'x'])->assertUnprocessable();
    }

    /** G2, C1: mọi lối của người không phải Chủ dự án không thấy số tiền nào; Activity cũng không có. */
    public function test_nobody_but_the_owner_sees_money(): void
    {
        $t = $this->task(['assignee_id' => $this->editor->id, 'estimate_minutes' => 60, 'title' => 'Costed']);
        $this->log($t, $this->editor, 60);
        $this->save(['enabled' => true, 'amount' => 87654321, 'rates' => [$this->owner->id => 76543, $this->editor->id => 65432]])->assertOk();

        $id = $this->project->id;
        foreach ([$this->editor, $this->viewer, User::factory()->create(), User::factory()->create(['role' => 'admin'])] as $user) {
            $this->actingAs($user)->getJson($this->url)->assertForbidden();
            $this->putJson($this->url, ['amount' => 1])->assertForbidden();
        }
        foreach (['editor', 'viewer', 'owner'] as $who) { // trang dùng chung cũng không nhét tiền cho owner: chỉ GET /budget trả
            foreach (["/projects/$id", "/projects/$id?view=dashboard", "/projects/$id/activity", "/projects/$id/time", "/projects/$id/contribution/export?format=csv",
                "/tasks/{$t->id}", "/tasks/{$t->id}/time", "/tasks/{$t->id}/history", '/projects', '/my-tasks', '/inbox', '/inbox/peek', '/search?q=Costed', '/time/daily'] as $path) {
                foreach (['get', 'getJson'] as $call) {
                    $res = $this->actingAs($this->$who, 'web')->$call($path);
                    $this->assertLessThan(400, $res->status(), "$who $call $path");
                    $this->assertNoMoney((string) $res->getContent(), "$who $call $path");
                }
            }
            foreach (['GetProject' => ['project_id' => $id], 'GetProjectReport' => ['project_id' => $id], 'GetProjectTasks' => ['project_id' => $id], 'GetTask' => ['task_id' => $t->id], 'GetTaskStories' => ['task_id' => $t->id], 'GetMe' => []] as $tool => $args) {
                $res = KairoServer::actingAs($this->$who, 'api')->tool('App\\Mcp\\Tools\\'.$tool.'Tool', $args);
                $res->assertOk();
                $this->assertNoMoney(json_encode((fn () => $this->structuredContent())->call($res)) ?: '', "$who $tool");
            }
        }
        $template = app(TemplateService::class)->saveProject($this->owner, $this->project, 'Saved');
        $this->assertNoMoney(json_encode($template) ?: '', 'template');
        $this->assertNoMoney(AuditLog::all()->toJson(), 'audit');
        $this->actingAs($this->owner, 'web')->getJson($this->url)->assertOk()->assertJsonPath('amount', '87654321.00');
    }

    private function assertNoMoney(string $body, string $where): void
    {
        foreach (['87654321', '76543', '65432'] as $money) {
            $this->assertStringNotContainsString($money, $body, $where);
        }
    }
}
