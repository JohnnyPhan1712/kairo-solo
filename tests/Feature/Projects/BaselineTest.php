<?php

namespace Tests\Feature\Projects;

use App\Models\Project;
use App\Models\ProjectMember;
use App\Models\User;
use App\Services\ProjectService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** G4: Baseline của Gantt dựng lại kế hoạch lúc hết một ngày từ nhật ký (GET /projects/{project}/baseline?date=). */
class BaselineTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private Project $project;

    protected function setUp(): void
    {
        parent::setUp();
        $this->owner = User::factory()->create(['timezone' => 'Asia/Ho_Chi_Minh']);
        $this->project = app(ProjectService::class)->create($this->owner, 'Demo');
    }

    private function task(string $title, string $due, ?string $start = null): int
    {
        $id = $this->actingAs($this->owner)->postJson('/tasks', ['title' => $title, 'project_id' => $this->project->id])->json('id');
        $this->patchJson("/tasks/$id", ['due' => $due, 'start_date' => $start])->assertOk();

        return $id;
    }

    private function baseline(string $date): array
    {
        return $this->getJson("/projects/{$this->project->id}/baseline?date=$date")->assertOk()->json('tasks');
    }

    public function test_the_plan_as_it_was_at_the_end_of_that_day(): void
    {
        $this->travelTo('2030-03-01 03:00:00'); // 10:00 ở Việt Nam
        $a = $this->task('A', '2030-03-10', '2030-03-08');
        $b = $this->task('B', '2030-03-12T14:30');

        // 01:00 ngày 2/3 ở Việt Nam (còn là 1/3 theo UTC): đã sau mốc của ngày 1/3
        $this->travelTo('2030-03-01 18:00:00');
        $this->patchJson("/tasks/$a", ['due' => '2030-03-15', 'start_date' => '2030-03-13'])->assertOk();
        $c = $this->task('C', '2030-03-20');
        $this->travel(10)->minutes(); // không gộp với lần sửa trước (BR12.01)
        $this->patchJson("/tasks/$a", ['due' => '2030-03-18', 'start_date' => null])->assertOk();

        $this->travelTo('2030-03-03 03:00:00');
        $this->deleteJson("/tasks/$b")->assertOk(); // vào Trash

        $this->assertEquals([$a => ['start' => '2030-03-08', 'due' => '2030-03-10']], $this->baseline('2030-03-01'));
        $this->assertEquals([
            $a => ['start' => '', 'due' => '2030-03-18'],
            $c => ['start' => '', 'due' => '2030-03-20'],
        ], $this->baseline('2030-03-02'));
        $this->assertSame([], $this->baseline('2030-02-28'));
    }

    public function test_hours_are_kept_and_a_cleared_due_date_comes_back(): void
    {
        $this->travelTo('2030-03-01 03:00:00');
        $a = $this->task('A', '2030-03-12T14:30');
        $this->travelTo('2030-03-02 03:00:00');
        $this->patchJson("/tasks/$a", ['due' => null])->assertOk();

        $this->assertEquals([$a => ['start' => '', 'due' => '2030-03-12T14:30']], $this->baseline('2030-03-01'));
        $this->assertEquals([$a => ['start' => '', 'due' => '']], $this->baseline('2030-03-02'));
    }

    public function test_a_task_restored_from_trash_keeps_its_dates_of_that_day(): void
    {
        $this->travelTo('2030-03-01 03:00:00');
        $a = $this->task('A', '2030-03-10', '2030-03-08');
        $this->travelTo('2030-03-02 03:00:00');
        $this->patchJson("/tasks/$a", ['due' => '2030-03-20', 'start_date' => '2030-03-18'])->assertOk();
        $this->travel(10)->minutes();
        $this->deleteJson("/tasks/$a")->assertOk();
        $this->postJson("/trash/task/$a/restore")->assertOk();

        $this->assertEquals([$a => ['start' => '2030-03-08', 'due' => '2030-03-10']], $this->baseline('2030-03-01'));
        $this->assertEquals([$a => ['start' => '2030-03-18', 'due' => '2030-03-20']], $this->baseline('2030-03-02'));
    }

    public function test_who_can_ask_and_which_dates(): void
    {
        $this->travelTo('2030-03-05 03:00:00');
        $viewer = User::factory()->create();
        $this->project->members()->create(['user_id' => $viewer->id, 'role' => ProjectMember::VIEWER]);
        $url = "/projects/{$this->project->id}/baseline?date=";

        $this->actingAs($viewer)->getJson($url.'2030-03-04')->assertOk();
        $this->actingAs(User::factory()->create())->getJson($url.'2030-03-04')->assertForbidden();
        $this->actingAs($this->owner)->getJson($url.'2030-03-06')->assertJsonValidationErrors('date'); // chưa tới
        $this->getJson($url.'04/03/2030')->assertJsonValidationErrors('date');
        $this->getJson($url.'2030-03-05')->assertOk(); // hôm nay theo múi giờ người xem
    }
}
