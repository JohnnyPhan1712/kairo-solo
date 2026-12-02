<?php

namespace Tests\Feature\Projects;

use App\Models\Project;
use App\Models\ProjectBudget;
use App\Models\ProjectMember;
use App\Models\ProjectRate;
use App\Models\Task;
use App\Models\TimeEntry;
use App\Models\User;
use App\Services\ProjectService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** BR04.11: số liệu máy chủ của tab Workload; phần chia giờ theo ngày ở resources/js/tasks/view-workload.check.mjs. */
class WorkloadTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private User $lan;

    private Project $project;

    protected function setUp(): void
    {
        parent::setUp();
        [$this->owner, $this->lan] = User::factory()->count(2)->create(['timezone' => 'Asia/Ho_Chi_Minh'])->all();
        $this->project = app(ProjectService::class)->create($this->owner, 'Sprint');
        $this->project->members()->create(['user_id' => $this->lan->id, 'role' => ProjectMember::EDITOR]);
        $this->actingAs($this->owner);
    }

    private function load(string $from = '2026-11-30', string $to = '2026-12-13')
    {
        return $this->getJson("/projects/{$this->project->id}/workload?from=$from&to=$to")->assertOk();
    }

    private function row(array $json, User $who): array
    {
        return collect($json['people'])->firstWhere('id', $who->id);
    }

    private function log(User $who, int $minutes, string $on, ?Task $task = null): void
    {
        TimeEntry::forceCreate(['user_id' => $who->id, 'project_id' => $this->project->id, 'task_id' => $task?->id, 'minutes' => $minutes, 'spent_on' => $on, 'general' => ! $task]);
    }

    public function test_people_come_with_weekly_capacity_working_days_and_days_off(): void
    {
        $this->lan->workingHours()->delete();
        $this->lan->workingHours()->createMany([['weekday' => 1, 'start_time' => '09:00', 'end_time' => '12:00'], ['weekday' => 3, 'start_time' => '09:00', 'end_time' => '12:00']]);
        $this->lan->awayRanges()->create(['start_date' => '2026-12-09', 'end_date' => '2026-12-31']);
        $this->lan->awayRanges()->create(['start_date' => '2027-01-09', 'end_date' => '2027-01-10']); // ngoài khung
        $json = $this->load()->json();

        $this->assertSame(45 * 60, $this->row($json, $this->owner)['capacity']); // 08:00–17:00, T2–T6 mặc định
        $lan = $this->row($json, $this->lan);
        $this->assertSame([360, [1, 3], [['2026-12-09', '2026-12-31']]], [$lan['capacity'], $lan['days'], $lan['away']]);
        $this->assertSame(['id', 'name', 'days', 'capacity', 'away'], array_keys($lan)); // không lộ giờ làm từng ngày
        $this->lan->update(['lunch_from' => '11:30', 'lunch_to' => '13:00']); // BR01.08: chỉ trừ phần nằm trong giờ làm
        $this->assertSame(300, $this->row($this->load()->json(), $this->lan)['capacity']);
        $this->lan->workingHours()->delete();
        $this->assertNull($this->row($this->load()->json(), $this->lan)['capacity']);
    }

    public function test_actual_time_needs_time_tracking_and_keeps_people_who_left(): void
    {
        $task = Task::create(['creator_id' => $this->owner->id, 'project_id' => $this->project->id, 'title' => 'T', 'status' => 'todo', 'position' => 0]);
        $gone = User::factory()->create(['name' => 'Gone']);
        $this->log($this->lan, 30, '2026-12-01', $task);
        $this->log($this->lan, 15, '2026-12-01', $task);
        $this->log($gone, 60, '2026-12-02');
        $this->log($this->lan, 99, '2026-12-20', $task); // ngoài khung
        $this->assertSame([], $this->load()->json('actual'));

        $this->project->update(['time_tracking' => true]);
        $json = $this->load()->json();
        $this->assertEqualsCanonicalizing([[$this->lan->id, '2026-12-01', $task->id, 45], [$gone->id, '2026-12-02', null, 60]], $json['actual']);
        $this->assertSame(['Gone', null, true], [$this->row($json, $gone)['name'], $this->row($json, $gone)['capacity'], $this->row($json, $gone)['former']]);
    }

    public function test_rates_go_only_to_owners_with_a_money_budget(): void
    {
        $this->project->update(['time_tracking' => true]);
        ProjectRate::create(['project_id' => $this->project->id, 'user_id' => $this->lan->id, 'rate' => '150000.50']);
        $hidden = function () {
            $json = $this->load()->json();
            $this->assertNull($json['currency']);
            $this->assertArrayNotHasKey('rate', $json['people'][0]);
        };
        $hidden(); // chưa bật budget
        $budget = ProjectBudget::create(['project_id' => $this->project->id, 'enabled' => true, 'currency' => 'USD']);
        $json = $this->load()->json();
        $this->assertSame(['USD', '150000.50', null], [$json['currency'], $this->row($json, $this->lan)['rate'], $this->row($json, $this->owner)['rate']]);

        $budget->update(['kind' => ProjectBudget::TIME]);
        $hidden();
        $budget->update(['kind' => ProjectBudget::COST]);
        $this->actingAs($this->lan);
        $hidden(); // Biên tập không thấy đơn giá
    }

    public function test_only_members_see_the_workload(): void
    {
        $this->actingAs(User::factory()->create());
        $this->getJson("/projects/{$this->project->id}/workload?from=2026-11-30&to=2026-12-13")->assertForbidden();
        $viewer = User::factory()->create();
        $this->project->members()->create(['user_id' => $viewer->id, 'role' => ProjectMember::VIEWER]);
        $this->actingAs($viewer);
        $this->assertEqualsCanonicalizing([$this->owner->id, $this->lan->id], array_column($this->load()->json('people'), 'id')); // người chỉ xem không giao việc được
        foreach (['from=bad&to=2026-12-01', 'from=2026-12-01', 'from=2026-12-01&to=2026-11-30', 'from=2026-12-01&to=2029-12-01'] as $q) {
            $this->getJson("/projects/{$this->project->id}/workload?$q")->assertUnprocessable();
        }
    }

    public function test_the_workload_tab_is_one_per_project(): void
    {
        $scope = (string) $this->project->id;
        $this->postJson('/views', ['scope' => $scope, 'tab' => ['id' => 'w1ab', 'type' => 'workload', 'name' => 'Workload', 'config' => ['workload' => ['zoom' => 'week', 'effort' => 'count', 'cost' => true, 'evil' => 1]]]])->assertOk();
        $this->assertEquals(['zoom' => 'week', 'effort' => 'count', 'cost' => true], $this->project->views()->where('type', 'workload')->first()->config['workload']);
        $this->postJson('/views', ['scope' => $scope, 'tab' => ['id' => 'w4ab', 'type' => 'list', 'name' => 'L', 'config' => ['workload' => ['zoom' => 'year']]]])->assertJsonValidationErrors('tab.config.workload.zoom');
        $this->assertSame(1, $this->project->views()->where('type', 'workload')->count());
        $this->postJson('/views', ['scope' => $scope, 'tab' => ['id' => 'w2ab', 'type' => 'workload', 'name' => 'Workload']])->assertJsonValidationErrors('tabs');
        $this->postJson('/views', ['scope' => 'my', 'tab' => ['id' => 'w3ab', 'type' => 'workload', 'name' => 'Workload']])->assertJsonValidationErrors('tabs');
    }
}
