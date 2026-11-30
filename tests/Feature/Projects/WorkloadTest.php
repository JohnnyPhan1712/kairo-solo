<?php

namespace Tests\Feature\Projects;

use App\Models\Project;
use App\Models\ProjectMember;
use App\Models\Task;
use App\Models\User;
use App\Services\ProjectService;
use App\Support\TaskDates;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** BR113: tab Workload của dự án, như Asana Workload đo bằng Estimated time, theo tuần so với giờ làm việc của từng người. */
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

    private function task(string $title, ?User $who, ?int $mins, ?string $due, ?string $start = null, array $extra = []): Task
    {
        $t = new Task($extra + ['creator_id' => $this->owner->id, 'project_id' => $this->project->id, 'title' => $title, 'status' => 'todo',
            'position' => Task::count(), 'assignee_id' => $who?->id, 'estimate_minutes' => $mins]);
        TaskDates::setDates($t, $this->owner, ['due' => $due, 'start_date' => $start]);
        $t->save();

        return $t;
    }

    private function load(string $from = '2026-11-30')
    {
        return $this->getJson("/projects/{$this->project->id}/workload?from=$from")->assertOk();
    }

    private function row(array $json, ?User $who): array
    {
        return collect($json['people'])->firstWhere('id', $who?->id);
    }

    public function test_estimates_spread_over_working_days_and_sum_by_week(): void
    {
        $this->task('Spread', $this->owner, 600, '2026-12-08', '2026-12-04');   // T6, T2, T3: 200 phút mỗi ngày
        $this->task('On due', $this->owner, 90, '2026-12-02');                  // không ngày bắt đầu: dồn ngày hạn
        $json = $this->load()->json();

        $this->assertSame(['2026-11-30', '2026-12-07'], array_slice($json['weeks'], 0, 2));
        $me = $this->row($json, $this->owner);
        $this->assertSame([290, 400, 0], array_slice($me['load'], 0, 3));
        $this->assertSame(45 * 60, $me['capacity']); // 08:00–17:00, T2–T6 mặc định
        $this->assertSame([200, 400], array_slice(collect($me['tasks'])->firstWhere('title', 'Spread')['load'], 0, 2));
    }

    public function test_capacity_and_days_follow_each_persons_working_hours(): void
    {
        $this->lan->workingHours()->delete();
        $this->lan->workingHours()->createMany([['weekday' => 1, 'start_time' => '09:00', 'end_time' => '12:00'], ['weekday' => 3, 'start_time' => '09:00', 'end_time' => '12:00']]);
        $this->task('Two days', $this->lan, 120, '2026-12-04', '2026-11-30'); // chỉ T2, T4
        $this->lan->awayRanges()->create(['start_date' => '2026-12-09', 'end_date' => '2026-12-11']);
        $lan = $this->row($this->load()->json(), $this->lan);

        $this->assertSame(360, $lan['capacity']);
        $this->assertSame(120, $lan['load'][0]);
        $this->assertSame([0, 1], array_slice($lan['away'], 0, 2)); // chỉ đếm ngày làm (T4); Out of office chỉ hiện, không trừ sức chứa (như Asana)
        $this->lan->workingHours()->delete();
        $this->assertNull($this->row($this->load()->json(), $this->lan)['capacity']); // chưa đặt giờ làm: không tô vượt
    }

    public function test_due_dates_are_read_in_the_viewers_timezone(): void
    {
        $t = $this->task('Late Sunday', $this->owner, 60, null);
        $t->update(['due_at' => '2026-12-06 20:00:00']); // UTC: CN 6/12, giờ VN là T2 7/12
        $me = $this->row($this->load()->json(), $this->owner);
        $this->assertSame([0, 60], array_slice($me['load'], 0, 2));
    }

    public function test_subtasks_unassigned_and_missing_values_are_listed_apart(): void
    {
        $parent = $this->task('Parent', $this->owner, 60, '2026-12-01');
        $this->task('Child', $this->lan, 30, '2026-12-01', null, ['parent_id' => $parent->id]);
        $this->task('Nobody', null, 45, '2026-12-01');
        $this->task('Done', $this->owner, 60, '2026-12-01', null, ['status' => 'done', 'completed_at' => now()]);
        $this->task('Milestone', $this->owner, 60, '2026-12-01', null, ['is_milestone' => true]);
        $this->task('No due', $this->owner, 60, null);
        $this->task('No estimate', $this->lan, null, '2026-12-01');
        $json = $this->load()->json();

        $this->assertSame(60, $this->row($json, $this->owner)['load'][0]);
        $this->assertSame(30, $this->row($json, $this->lan)['load'][0]);
        $this->assertSame(45, $this->row($json, null)['load'][0]);
        $this->assertNull($this->row($json, null)['capacity']);
        $this->assertSame(['No due'], array_column($json['undated'], 'title'));
        $this->assertSame(['No estimate'], array_column($json['unestimated'], 'title'));
    }

    public function test_only_members_see_the_workload(): void
    {
        $this->actingAs(User::factory()->create());
        $this->getJson("/projects/{$this->project->id}/workload?from=2026-11-30")->assertForbidden();
        $viewer = User::factory()->create();
        $this->project->members()->create(['user_id' => $viewer->id, 'role' => ProjectMember::VIEWER]);
        $this->actingAs($viewer);
        $json = $this->load()->json();
        $this->assertArrayNotHasKey('working_hours', $this->row($json, $this->owner)); // chỉ tổng giờ, không lộ giờ làm từng ngày
        $this->getJson("/projects/{$this->project->id}/workload?from=bad")->assertUnprocessable();
    }

    public function test_five_hundred_tasks_load_in_a_few_queries(): void
    {
        Task::insert(array_map(fn ($i) => ['creator_id' => $this->owner->id, 'project_id' => $this->project->id, 'title' => "T$i", 'status' => 'todo',
            'position' => $i, 'source' => 'manual', 'assignee_id' => $i % 2 ? $this->lan->id : null, 'estimate_minutes' => 60,
            'start_date' => '2026-11-02', 'due_at' => '2027-03-01 16:59:59', 'created_at' => now(), 'updated_at' => now()], range(1, 500)));
        DB::enableQueryLog();
        $json = $this->load()->json();
        $this->assertLessThan(15, count(DB::getQueryLog()));
        $this->assertSame(250, count($this->row($json, $this->lan)['tasks']));
    }

    public function test_the_workload_tab_is_one_per_project(): void
    {
        $scope = (string) $this->project->id;
        $this->postJson('/views', ['scope' => $scope, 'tab' => ['id' => 'w1ab', 'type' => 'workload', 'name' => 'Workload']])->assertOk();
        $this->assertSame(1, $this->project->views()->where('type', 'workload')->count());
        $this->postJson('/views', ['scope' => $scope, 'tab' => ['id' => 'w2ab', 'type' => 'workload', 'name' => 'Workload']])->assertJsonValidationErrors('tabs');
        $this->postJson('/views', ['scope' => 'my', 'tab' => ['id' => 'w3ab', 'type' => 'workload', 'name' => 'Workload']])->assertJsonValidationErrors('tabs');
    }
}
