<?php

namespace Tests\Feature\Tasks;

use App\Models\Field;
use App\Models\Project;
use App\Models\ProjectMember;
use App\Models\Task;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** 2026-11-19: Convert to › Subtask, Remove as subtask (PATCH /tasks/{task}/parent). */
class SubtaskParentTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private User $editor;

    private Project $project;

    protected function setUp(): void
    {
        parent::setUp();
        [$this->owner, $this->editor] = User::factory()->count(2)->create()->all();
        $this->project = $this->courseProject($this->owner, 'Demo');
        $this->project->members()->create(['user_id' => $this->editor->id, 'role' => ProjectMember::EDITOR]);
    }

    private function section(Project|User $owner): Field
    {
        return $owner->fields()->where('system_key', Field::SECTION)->sole();
    }

    private function task(array $attrs = [], ?User $as = null): Task
    {
        $this->actingAs($as ?? $this->editor)->postJson('/tasks', $attrs + ['title' => 'T', 'project_id' => $this->project->id])->assertCreated();

        return Task::latest('id')->first();
    }

    private function setParent(Task $task, ?Task $parent, ?User $as = null)
    {
        return $this->actingAs($as ?? $this->editor)->patchJson("/tasks/$task->id/parent", ['parent_id' => $parent?->id]);
    }

    public function test_a_task_becomes_a_subtask_and_back_next_to_its_old_parent(): void
    {
        $review = $this->section($this->project)->options[1]['id'];
        $parent = $this->task(['field_values' => [$this->section($this->project)->id => $review]]);
        $after = $this->task(['field_values' => [$this->section($this->project)->id => $review]]);
        $task = $this->task(['start_date' => '2026-12-01', 'due' => '2026-12-03']);

        $this->setParent($task, $parent)->assertOk()->assertJson(['parent' => ['id' => $parent->id], 'start' => '2026-12-01']); // việc con giữ ngày (BR02.09)
        $task->refresh();
        $this->assertSame($parent->id, $task->parent_id);
        $this->assertEquals(1, $task->position); // cuối danh sách việc con của cha (2026-11-22)
        $this->assertArrayNotHasKey($this->section($this->project)->id, $task->field_values ?? []); // BR03.03: section chỉ của việc cấp trên
        $this->assertNotNull($task->due_at);
        $this->assertSame($parent->id, $task->auditLogs()->latest('id')->first()->new_values['parent_id']); // History

        $this->setParent($task, null)->assertOk()->assertJson(['parent' => null]);
        $task->refresh();
        $this->assertNull($task->parent_id);
        $this->assertSame($review, $task->field_values[$this->section($this->project)->id]); // cùng section với việc cha cũ
        $this->assertTrue($task->position > $parent->position && $task->position < $after->position);
    }

    public function test_one_level_only(): void
    {
        $parent = $this->task();
        $sub = $this->task();
        $this->setParent($sub, $parent)->assertOk();

        $this->setParent($this->task(), $sub)->assertStatus(422); // cha đang là việc con
        $this->setParent($parent, $this->task())->assertStatus(422)->assertJsonValidationErrors('parent_id'); // có việc con riêng
        $this->setParent($parent, $parent)->assertStatus(422);
    }

    public function test_a_parent_in_another_place_moves_the_task_there(): void
    {
        $other = $this->courseProject($this->editor, 'Other');
        $parent = $this->task(['project_id' => $other->id]);
        $task = $this->task();

        $this->setParent($task, $parent)->assertOk();
        $task->refresh();
        $this->assertSame([$other->id, $parent->id], [$task->project_id, $task->parent_id]);

        // Việc cá nhân thành việc con của việc cá nhân khác
        $mine = $this->task(['project_id' => null]);
        $personal = $this->task(['project_id' => null]);
        $this->setParent($personal, $mine)->assertOk();
        $this->assertSame([null, $mine->id], [$personal->fresh()->project_id, $personal->fresh()->parent_id]);
    }

    public function test_permissions_follow_moving_and_editing(): void
    {
        $theirs = $this->task(['project_id' => null], $this->owner); // việc cá nhân của người khác
        $this->setParent($this->task(), $theirs)->assertStatus(422);

        $other = $this->courseProject($this->editor, 'Other');
        $byOwner = $this->task([], $this->owner);
        // Biên tập không tạo việc này thì không đưa ra khỏi dự án (BR02.05, chốt 2026-10-31)
        $this->setParent($byOwner, $this->task(['project_id' => $other->id]))->assertStatus(422);
        $this->assertNull($byOwner->fresh()->parent_id);

        $stranger = User::factory()->create();
        $this->setParent($byOwner, $this->task(), $stranger)->assertForbidden();
    }

    // 2026-11-22: việc con có thứ tự riêng trong việc cha: mới thêm hoặc vừa đổi thành việc con thì đứng cuối, kéo đổi chỗ bằng position
    public function test_subtasks_keep_their_own_order_in_the_parent(): void
    {
        $parent = $this->task();
        $a = $this->task(['parent_id' => $parent->id, 'title' => 'A']);
        $b = $this->task(['parent_id' => $parent->id, 'title' => 'B']);
        $c = $this->task();
        $this->setParent($c, $parent)->assertOk();
        $this->assertSame(['A', 'B', 'T'], $parent->subtasks()->pluck('title')->all());

        $this->actingAs($this->editor)->patchJson("/tasks/$b->id", ['position' => $a->fresh()->position - 1])->assertOk();
        $this->actingAs($this->editor)->getJson("/tasks/$parent->id")->assertOk()->assertJsonPath('subtasks.*.title', ['B', 'A', 'T']);

        // việc cá nhân không có position của dự án, việc con của nó vẫn đổi thứ tự được
        $mine = $this->task(['project_id' => null]);
        $x = $this->task(['parent_id' => $mine->id, 'title' => 'X']);
        $y = $this->task(['parent_id' => $mine->id, 'title' => 'Y']);
        $this->actingAs($this->editor)->patchJson("/tasks/$y->id", ['position' => $x->fresh()->position - 1])->assertOk();
        $this->assertSame(['Y', 'X'], $mine->subtasks()->pluck('title')->all());
    }

    public function test_history_can_restore_the_old_parent(): void
    {
        $parent = $this->task();
        $task = $this->task();
        $this->setParent($task, $parent)->assertOk();
        $log = $task->auditLogs()->latest('id')->first();

        $this->actingAs($this->editor)->postJson("/audit-logs/$log->id/restore", ['key' => 'parent_id', 'confirm' => true])->assertOk();
        $this->assertNull($task->fresh()->parent_id);
    }

    public function test_undo_cross_project_subtask_restores_project_and_dependencies(): void
    {
        $blocker = $this->task(['title' => 'Blocker']);
        $task = $this->task(['title' => 'Waiting']);
        $this->actingAs($this->editor)->postJson("/tasks/$task->id/dependencies", ['blocked_by_id' => $blocker->id])->assertCreated();

        $other = $this->courseProject($this->editor, 'Other');
        $parent = $this->task(['project_id' => $other->id, 'title' => 'New parent']);
        $batch = $this->setParent($task, $parent)->assertOk()->json('batch_id');
        $this->assertNotEmpty($batch);
        $this->assertSame([$other->id, $parent->id, 0], [$task->fresh()->project_id, $task->fresh()->parent_id, $task->blockedBy()->count()]);

        $this->actingAs($this->editor)->postJson("/undo/$batch")->assertOk();
        $task->refresh();
        $this->assertSame([$this->project->id, null], [$task->project_id, $task->parent_id]);
        $this->assertSame([$blocker->id], $task->blockedBy()->pluck('tasks.id')->all());
    }
}
