<?php

namespace Tests\Feature\Tasks;

use App\Models\Project;
use App\Models\ProjectMember;
use App\Models\Task;
use App\Models\User;
use App\Services\ProjectService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Đợt 12: kéo nhóm việc đã chọn trên Timeline, PATCH /tasks/dates một giao dịch: một việc lỗi thì không việc nào dời. */
class GroupDatesTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private User $viewer;

    private Project $project;

    protected function setUp(): void
    {
        parent::setUp();
        [$this->owner, $this->viewer] = User::factory()->count(2)->create()->all();
        $this->project = app(ProjectService::class)->create($this->owner, 'Demo');
        $this->project->members()->create(['user_id' => $this->viewer->id, 'role' => ProjectMember::VIEWER]);
    }

    private function task(string $title, string $due, ?string $start = null): Task
    {
        $t = $this->actingAs($this->owner)->postJson('/tasks', ['title' => $title, 'project_id' => $this->project->id])->json('id');
        $this->patchJson("/tasks/$t", ['due' => $due, 'start_date' => $start])->assertOk();

        return Task::find($t);
    }

    private function due(Task $t): string
    {
        return $this->getJson("/tasks/{$t->id}")->json('due');
    }

    public function test_the_whole_group_moves_or_none_does(): void
    {
        $a = $this->task('A', '2030-03-10', '2030-03-08');
        $b = $this->task('B', '2030-03-12');

        $this->patchJson('/tasks/dates', ['tasks' => [
            ['id' => $a->id, 'start_date' => '2030-03-10', 'due' => '2030-03-12'],
            ['id' => $b->id, 'start_date' => null, 'due' => '2030-03-14'],
        ]])->assertOk()->assertJsonPath('tasks.0.start', '2030-03-10')->assertJsonPath('tasks.1.due', '2030-03-14')->assertJsonPath('shifted', []);

        // B có khối giờ sau hạn mới (BR06.04): cả nhóm không dời
        $b->timeBlocks()->create(['user_id' => $this->owner->id, 'start_at' => '2030-03-13 09:00:00', 'end_at' => '2030-03-13 10:00:00']);
        $this->patchJson('/tasks/dates', ['tasks' => [
            ['id' => $a->id, 'start_date' => null, 'due' => '2030-03-11'],
            ['id' => $b->id, 'start_date' => null, 'due' => '2030-03-12'],
        ]])->assertUnprocessable()->assertJsonValidationErrors('due');
        $this->assertSame('2030-03-12', $this->due($a));
        $this->assertSame('2030-03-14', $this->due($b));

        // Rà soát S5: ngày phải đúng dạng YYYY-MM-DD hoặc YYYY-MM-DDTHH:MM; chuỗi rác và "tomorrow" bị từ chối, không gây lỗi 500
        foreach (['garbage', 'tomorrow', '2030-13-45'] as $bad) {
            $this->patchJson('/tasks/dates', ['tasks' => [['id' => $a->id, 'start_date' => null, 'due' => $bad]]])->assertJsonValidationErrors('tasks.0.due');
            $this->patchJson('/tasks/dates', ['tasks' => [['id' => $a->id, 'start_date' => $bad, 'due' => '2030-03-12']]])->assertJsonValidationErrors('tasks.0.start_date');
        }
        $this->assertSame('2030-03-12', $this->due($a));

        // Không có quyền sửa (Viewer): 403, không việc nào dời
        $this->actingAs($this->viewer)->patchJson('/tasks/dates', ['tasks' => [['id' => $a->id, 'start_date' => null, 'due' => '2030-04-01']]])->assertForbidden();
        $this->actingAs($this->owner);
        $this->assertSame('2030-03-12', $this->due($a));
    }
}
