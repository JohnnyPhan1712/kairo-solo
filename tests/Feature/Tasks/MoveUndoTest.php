<?php

namespace Tests\Feature\Tasks;

use App\Models\Field;
use App\Models\Project;
use App\Models\ProjectMember;
use App\Models\Task;
use App\Models\TimeBlock;
use App\Models\User;
use App\Services\ProjectService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Kế hoạch Undo bước 6: toast "Moved to … · Undo" trả việc về đúng như trước khi chuyển dự án. */
class MoveUndoTest extends TestCase
{
    use RefreshDatabase;

    private User $me;

    private User $mate;

    private Project $from;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow(Carbon::parse('2030-03-12 10:20:00', 'UTC'));
        [$this->me, $this->mate] = User::factory()->count(2)->create(['timezone' => 'UTC'])->all();
        $this->from = $this->courseProject($this->me, 'From');
        $this->from->members()->create(['user_id' => $this->mate->id, 'role' => ProjectMember::EDITOR]);
        $this->actingAs($this->me);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function task(string $title, array $attrs = []): Task
    {
        return Task::create($attrs + ['creator_id' => $this->me->id, 'project_id' => $this->from->id, 'title' => $title, 'status' => Task::TODO]);
    }

    /** Việc của bạn cùng nhóm ở section thứ hai, có điểm, vị trí, kế hoạch, khối giờ, phụ thuộc hai chiều và việc con. */
    private function busyTask(): Task
    {
        $section = Field::sectionOf($this->from);
        $points = $this->from->fields()->where('system_key', Field::POINTS)->sole();
        $task = $this->task('Report', ['assignee_id' => $this->mate->id, 'position' => 40, 'my_position' => 7, 'planned_on' => '2030-03-14',
            'estimate_minutes' => 30, 'field_values' => [$section->id => $section->options[1]['id'], $points->id => 3]]);
        $task->blockedBy()->attach($this->task('Blocker')->id);
        $this->task('Waiting')->blockedBy()->attach($task->id);
        $this->task('Step', ['parent_id' => $task->id, 'assignee_id' => $this->mate->id, 'position' => 1, 'my_position' => 4]);
        TimeBlock::create(['task_id' => $task->id, 'user_id' => $this->mate->id, 'start_at' => '2030-03-13 09:00:00', 'end_at' => '2030-03-13 10:00:00']);

        return $task;
    }

    private function state(Task $task): array
    {
        $task->refresh();

        return [
            $task->only(['project_id', 'assignee_id', 'position', 'my_position', 'estimate_minutes', 'field_values']) + ['planned_on' => $task->planned_on?->toDateString()],
            $task->subtasks()->get()->map->only(['project_id', 'assignee_id', 'position', 'my_position', 'field_values'])->all(),
            $task->blockedBy()->pluck('tasks.id')->all(),
            $task->blocking()->pluck('tasks.id')->all(),
            TimeBlock::where('task_id', $task->id)->get()->map(fn ($b) => [$b->user_id, $b->start_at->format('Y-m-d H:i')])->all(),
        ];
    }

    public function test_undo_brings_back_project_fields_links_people_place_and_blocks(): void
    {
        $task = $this->busyTask();
        $before = $this->state($task);
        $to = app(ProjectService::class)->create($this->me, 'To'); // bạn cùng nhóm không ở dự án này

        $r = $this->patchJson("/tasks/$task->id", ['project_id' => $to->id])->assertOk()->json();
        $this->assertNotNull($r['batch_id']);
        [$now, $subs, $blockedBy, $blocking, $blocks] = $this->state($task);
        $this->assertSame([$to->id, $this->me->id], [$now['project_id'], $now['assignee_id']]);
        $this->assertSame([[], [], []], [$blockedBy, $blocking, $blocks]);
        $this->assertNull($subs[0]['assignee_id']);

        $this->postJson("/undo/{$r['batch_id']}")->assertOk();

        $after = $this->state($task);
        // field cá nhân (section My tasks) của tôi gắn lúc tôi phụ trách: không thuộc bản cũ
        $after[0]['field_values'] = array_intersect_key($after[0]['field_values'], $before[0]['field_values']);
        $this->assertEquals($before, $after);
    }

    public function test_undo_of_a_bulk_move_to_only_me_brings_back_all_three(): void
    {
        $tasks = collect([$this->busyTask(), $this->task('Two', ['position' => 41]), $this->task('Three', ['position' => 42, 'assignee_id' => $this->mate->id, 'my_position' => 2])]);
        $before = $tasks->map(fn ($t) => $this->state($t))->all();

        $batches = $tasks->map(fn ($t) => $this->patchJson("/tasks/$t->id", ['project_id' => null])->assertOk()->json('batch_id'));
        $this->assertTrue($tasks->every(fn ($t) => $t->fresh()->project_id === null && $t->fresh()->assignee_id === $this->me->id));

        $batches->reverse()->each(fn ($b) => $this->postJson("/undo/$b")->assertOk());

        $this->assertEquals($before, $tasks->map(fn ($t) => $this->state($t))->all());
    }

    public function test_a_link_to_a_task_now_in_trash_is_not_put_back(): void
    {
        $task = $this->busyTask();
        $blocker = $task->blockedBy()->sole();
        $to = app(ProjectService::class)->create($this->me, 'To');
        $batch = $this->patchJson("/tasks/$task->id", ['project_id' => $to->id])->assertOk()->json('batch_id');
        $this->deleteJson("/tasks/$blocker->id")->assertOk();

        $this->postJson("/undo/$batch")->assertOk();

        $this->assertSame($this->from->id, $task->fresh()->project_id);
        $this->assertSame([], $task->blockedBy()->pluck('tasks.id')->all());
        $this->assertCount(1, $task->blocking()->get());
    }

    /** Undo đưa việc về dự án cũ: phải còn Biên tập ở đó (bị hạ xuống Xem, dự án bị lưu trữ thì 403, việc vẫn ở dự án mới). */
    public function test_undo_needs_edit_access_to_the_old_project(): void
    {
        foreach (['demoted', 'archived'] as $case) {
            $this->from->members()->where('user_id', $this->mate->id)->update(['role' => ProjectMember::EDITOR]); // vòng trước đã hạ
            $task = $this->task("Mine $case", ['creator_id' => $this->mate->id]);
            $to = app(ProjectService::class)->create($this->mate, "To $case");
            $batch = $this->actingAs($this->mate)->patchJson("/tasks/$task->id", ['project_id' => $to->id])->assertOk()->json('batch_id');
            $case === 'demoted'
                ? $this->from->members()->where('user_id', $this->mate->id)->update(['role' => ProjectMember::VIEWER])
                : $this->from->update(['archived_at' => now()]);

            $this->postJson("/undo/$batch")->assertForbidden();
            $this->assertSame($to->id, $task->fresh()->project_id);
        }
    }

    public function test_other_edits_have_no_batch_and_still_merge_in_history(): void
    {
        $task = $this->task('Draft');
        $this->patchJson("/tasks/$task->id", ['title' => 'Draft 2'])->assertOk()->assertJsonPath('batch_id', null);
        $this->patchJson("/tasks/$task->id", ['title' => 'Draft 3'])->assertOk();

        $this->assertSame(1, $task->auditLogs()->where('action', 'updated')->count()); // BR15.01: gộp 5 phút
    }
}
