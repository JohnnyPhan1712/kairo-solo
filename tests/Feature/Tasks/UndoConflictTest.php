<?php

namespace Tests\Feature\Tasks;

use App\Models\Project;
use App\Models\ProjectMember;
use App\Models\Task;
use App\Models\User;
use App\Services\ProjectService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Kế hoạch Undo bước 7 (Q5, Q7): Undo trên web từ chối (409) khi người khác sửa mục của lô trong lúc toast còn; sửa của chính mình thì không. */
class UndoConflictTest extends TestCase
{
    use RefreshDatabase;

    private const CONFLICT = "Someone changed this, so it can't be undone.";

    private User $me;

    private User $mate;

    private Project $project;

    protected function setUp(): void
    {
        parent::setUp();
        [$this->me, $this->mate] = User::factory()->count(2)->create()->all();
        $this->project = $this->courseProject($this->me, 'Course');
        $this->project->members()->create(['user_id' => $this->mate->id, 'role' => ProjectMember::EDITOR]);
    }

    private function task(): Task
    {
        return Task::create(['creator_id' => $this->me->id, 'project_id' => $this->project->id, 'title' => 'Report', 'status' => Task::TODO]);
    }

    private function rename(User $by, Task $task): void
    {
        $this->actingAs($by)->patchJson("/tasks/$task->id", ['title' => 'Renamed by '.$by->id])->assertOk();
    }

    public function test_undo_delete_is_refused_when_someone_else_changed_it(): void
    {
        // Chủ dự án lấy lại từ Trash được: trao quyền Chủ cho bạn cùng nhóm (mỗi dự án một Chủ)
        $this->project->members()->where('user_id', $this->me->id)->update(['role' => ProjectMember::EDITOR]);
        $this->project->members()->where('user_id', $this->mate->id)->update(['role' => ProjectMember::OWNER]);
        foreach ([$this->mate, $this->me] as $by) {
            $task = $this->task();
            $batch = $this->actingAs($this->me)->deleteJson("/tasks/$task->id")->assertOk()->json('batch_id');
            $this->actingAs($by)->postJson("/trash/task/$task->id/restore")->assertOk();
            $this->rename($by, $task);

            $undo = $this->actingAs($this->me)->postJson("/undo/$batch");
            $by === $this->mate ? $undo->assertStatus(409)->assertJson(['message' => self::CONFLICT]) : $undo->assertOk();
        }
    }

    public function test_undo_completion_is_refused_when_someone_else_edited_commented_or_added_a_subtask(): void
    {
        $edits = [
            'edit' => fn (Task $t) => $this->rename($this->mate, $t),
            'comment' => fn (Task $t) => $this->actingAs($this->mate)->postJson("/tasks/$t->id/comments", ['body' => 'Wait'])->assertCreated(),
            'subtask' => fn (Task $t) => $this->actingAs($this->mate)->postJson('/tasks', ['title' => 'Step', 'parent_id' => $t->id])->assertCreated(),
        ];
        foreach ($edits as $case => $edit) {
            $task = $this->task();
            $batch = $this->actingAs($this->me)->patchJson("/tasks/$task->id/status", ['action' => 'complete'])->assertOk()->json('batch_id');
            $edit($task);

            $this->actingAs($this->me)->postJson("/undo/$batch")->assertStatus(409);
            $this->assertSame(Task::DONE, $task->fresh()->status, $case);
        }
    }

    public function test_undo_completion_still_works_after_my_own_edit(): void
    {
        $task = $this->task();
        $batch = $this->actingAs($this->me)->patchJson("/tasks/$task->id/status", ['action' => 'complete'])->assertOk()->json('batch_id');
        $this->rename($this->me, $task);
        $this->postJson("/tasks/$task->id/comments", ['body' => 'Done'])->assertCreated();

        $this->postJson("/undo/$batch")->assertOk();
        $this->assertSame(Task::TODO, $task->fresh()->status);
    }

    public function test_undo_project_move_is_refused_when_someone_else_edited_it(): void
    {
        $to = app(ProjectService::class)->create($this->me, 'To');
        $to->members()->create(['user_id' => $this->mate->id, 'role' => ProjectMember::EDITOR]);
        foreach ([$this->mate, $this->me] as $by) {
            $task = $this->task();
            $batch = $this->actingAs($this->me)->patchJson("/tasks/$task->id", ['project_id' => $to->id])->assertOk()->json('batch_id');
            $this->rename($by, $task);

            $undo = $this->actingAs($this->me)->postJson("/undo/$batch");
            $by === $this->mate ? $undo->assertStatus(409) : $undo->assertOk();
            $this->assertSame($by === $this->mate ? $to->id : $this->project->id, $task->fresh()->project_id);
        }
    }
}
