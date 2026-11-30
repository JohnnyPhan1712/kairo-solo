<?php

namespace Tests\Feature\Mcp;

use App\Models\AuditLog;
use App\Models\ProjectMember;
use App\Models\Task;
use App\Models\User;

/** Bước 5: create_tasks, update_tasks theo lô; việc lỗi báo riêng, việc khác vẫn chạy. */
class WriteTaskToolsTest extends McpTestCase
{
    public function test_create_tasks_reports_each_item_and_keeps_good_ones(): void
    {
        $team = $this->project($this->me, 'Team', $this->other, ProjectMember::EDITOR);
        $viewer = User::factory()->create();
        $team->members()->create(['user_id' => $viewer->id, 'role' => ProjectMember::VIEWER]);
        $foreign = $this->project($this->other, 'Not mine');

        $results = $this->data($this->mcp('create_tasks', ['tasks' => [
            ['title' => 'Personal', 'due' => '2026-12-10', 'description' => '<p>Notes</p>'],
            ['title' => 'Team job', 'project_id' => $team->id, 'assignee_id' => $this->other->id],
            ['title' => 'To a viewer', 'project_id' => $team->id, 'assignee_id' => $viewer->id],
            ['title' => 'Elsewhere', 'project_id' => $foreign->id],
            ['title' => ''],
            ['title' => 'Bad date', 'due' => '10/12/2026'],
        ]]), 'results');

        $this->assertSame([true, true, false, false, false, false], array_column($results, 'ok'));
        $this->assertStringContainsString('viewers', $results[2]['error']);
        $this->assertSame('Project not found.', $results[3]['error']);
        $this->assertSame(['Personal', 'Team job'], Task::orderBy('id')->pluck('title')->all()); // việc lỗi không để lại gì

        $job = Task::where('title', 'Team job')->first();
        $this->assertSame($this->other->id, $job->assignee_id);
        $this->assertSame('2026-12-10', $results[0]['task']['due']);
        // Cả lô chung một batch nhật ký (Undo được), người thực hiện là người của token
        $logs = AuditLog::where('auditable_type', 'task')->where('auditable_id', $job->id)->get();
        $this->assertCount(1, $logs->pluck('batch_id')->unique());
        $this->assertSame([$this->me->id], $logs->pluck('user_id')->unique()->values()->all());
    }

    public function test_create_tasks_limits_batch_size(): void
    {
        $this->mcp('create_tasks', ['tasks' => []])->assertHasErrors();
        $this->mcp('create_tasks', ['tasks' => array_fill(0, 51, ['title' => 'x'])])->assertHasErrors();
        $this->assertSame(0, Task::count());
    }

    public function test_viewer_and_archived_project_cannot_create(): void
    {
        $viewed = $this->project($this->other, 'Viewed', $this->me, ProjectMember::VIEWER);
        $archived = $this->project($this->me, 'Old');
        $archived->update(['archived_at' => now()]);

        $results = $this->data($this->mcp('create_tasks', ['tasks' => [['title' => 'A', 'project_id' => $viewed->id], ['title' => 'B', 'project_id' => $archived->id]]]), 'results');
        $this->assertSame([false, false], array_column($results, 'ok'));
        $this->assertSame(0, Task::count());
    }

    public function test_update_tasks_edits_completes_and_respects_permissions(): void
    {
        $mine = $this->task('Draft', ['due_at' => now()->addDays(3), 'repeat' => 'daily']);
        $viewed = $this->project($this->other, 'Viewed', $this->me, ProjectMember::VIEWER);
        $readOnly = $this->task('Read only', ['project_id' => $viewed->id, 'creator_id' => $this->other->id, 'assignee_id' => $this->other->id]);
        $private = $this->task('Private', ['creator_id' => $this->other->id, 'assignee_id' => $this->other->id]);

        $results = $this->data($this->mcp('update_tasks', ['tasks' => [
            ['task_id' => $mine->id, 'title' => 'Final', 'completed' => true],
            ['task_id' => $readOnly->id, 'title' => 'Hacked'],
            ['task_id' => $private->id, 'title' => 'Hacked'],
            ['task_id' => $mine->id, 'title' => ''],
            ['task_id' => $mine->id, 'assignee_id' => ''], // "" là bỏ giao: việc cá nhân không bỏ giao được, lỗi riêng việc này
        ]]), 'results');

        $this->assertSame([true, false, false, false, false], array_column($results, 'ok'));
        $this->assertSame('You cannot edit this task.', $results[1]['error']);
        $this->assertSame('Task not found.', $results[2]['error']);
        $this->assertSame(['Final', Task::DONE], [$mine->fresh()->title, $mine->fresh()->status]);
        $this->assertNotNull($results[0]['next_task_id']); // việc lặp: hoàn thành sinh lần kế
        $this->assertSame(['Read only', 'Private'], [$readOnly->fresh()->title, $private->fresh()->title]);
    }

    public function test_update_tasks_respects_locked_columns_and_reopens(): void
    {
        $team = $this->project($this->other, 'Team', $this->me, ProjectMember::EDITOR);
        $team->update(['column_access' => ['assignee' => ['access' => 'owner']]]);
        $task = $this->task('Shared', ['project_id' => $team->id, 'creator_id' => $this->other->id, 'assignee_id' => null, 'status' => Task::DONE, 'completed_at' => now()]);

        $results = $this->data($this->mcp('update_tasks', ['tasks' => [
            ['task_id' => $task->id, 'assignee_id' => $this->me->id],
            ['task_id' => $task->id, 'completed' => false, 'due' => null],
        ]]), 'results');
        $this->assertSame([false, true], array_column($results, 'ok'));
        $this->assertNull($task->fresh()->assignee_id);
        $this->assertSame(Task::TODO, $task->fresh()->status);
    }

    public function test_update_tasks_adds_and_removes_collaborators_like_the_members_box(): void
    {
        $team = $this->project($this->me, 'Team', $this->other, ProjectMember::VIEWER);
        $task = $this->task('Report', ['project_id' => $team->id]);
        $outsider = User::factory()->create();

        $results = $this->data($this->mcp('update_tasks', ['tasks' => [
            ['task_id' => $task->id, 'add_collaborators' => [$this->other->id]],
            ['task_id' => $task->id, 'add_collaborators' => [$outsider->id]],
        ]]), 'results');
        $this->assertSame([true, false], array_column($results, 'ok'));
        $this->assertTrue($task->collaborators()->whereKey($this->other->id)->exists());

        // Viewer: tự rời được, không bỏ được người khác
        $results = $this->data($this->mcp('update_tasks', ['tasks' => [
            ['task_id' => $task->id, 'remove_collaborators' => [$this->me->id]],
            ['task_id' => $task->id, 'remove_collaborators' => [$this->other->id]],
        ]], $this->other), 'results');
        $this->assertSame([false, true], array_column($results, 'ok'));
        $this->assertSame([$this->me->id], $task->collaborators()->pluck('users.id')->all());
    }
}
