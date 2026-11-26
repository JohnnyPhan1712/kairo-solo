<?php

namespace Tests\Feature\Mcp;

use App\Models\AuditLog;
use App\Models\ProjectMember;
use App\Models\Task;
use App\Models\TimeBlock;
use App\Services\CommentService;
use App\Services\TaskService;
use Illuminate\Support\Str;

/** Giai đoạn 2a bước 5–6: duplicate_task, delete_task (vào Trash), bỏ khối giờ, undo 10 phút. */
class DeleteUndoToolsTest extends McpTestCase
{
    public function test_delete_task_moves_to_trash_and_undo_brings_it_back_with_subtasks(): void
    {
        $team = $this->project($this->me, 'Team');
        [$a, $b] = collect(['A', 'B'])->map(fn ($n) => $this->task($n, ['project_id' => $team->id, 'position' => 1]))->all();
        $sub = $this->task('Sub', ['project_id' => $team->id, 'parent_id' => $a->id]);
        $this->data($this->mcp('update_tasks', ['tasks' => [['task_id' => $b->id, 'blocked_by' => [$a->id]]]]));

        $batch = $this->data($this->mcp('delete_task', ['task_id' => $a->id]), 'batch_id');
        $this->assertSoftDeleted($a);
        $this->assertSoftDeleted($sub);

        $this->travel(5)->minutes(); // quá 60 giây của web nhưng trong 10 phút của MCP
        $this->data($this->mcp('undo', ['batch_id' => $batch]));
        $this->assertNotSoftDeleted($a);
        $this->assertNotSoftDeleted($sub);
        $this->assertSame([$a->id], $b->blockedBy()->pluck('tasks.id')->all()); // phụ thuộc về nguyên trạng

        $this->mcp('undo', ['batch_id' => $batch])->assertHasErrors(); // đã gỡ rồi: mục có thay đổi sau lô
    }

    public function test_delete_needs_edit_rights_and_hides_others_tasks(): void
    {
        $viewed = $this->project($this->other, 'Viewed', $this->me, ProjectMember::VIEWER);
        $readOnly = $this->task('Read only', ['project_id' => $viewed->id, 'creator_id' => $this->other->id, 'assignee_id' => null]);
        $private = $this->task('Private', ['creator_id' => $this->other->id, 'assignee_id' => $this->other->id]);

        $this->mcp('delete_task', ['task_id' => $readOnly->id])->assertHasErrors(['You cannot delete this task.']);
        $this->mcp('delete_task', ['task_id' => $private->id])->assertHasErrors(['Task not found.']);
        $this->assertNotSoftDeleted($readOnly);
        $this->assertNotSoftDeleted($private);
    }

    public function test_undo_refuses_others_batches_late_batches_and_later_changes(): void
    {
        $mine = $this->task('Mine');
        $theirs = $this->task('Theirs', ['creator_id' => $this->other->id, 'assignee_id' => $this->other->id]);

        $batch = $this->data($this->mcp('update_tasks', ['tasks' => [['task_id' => $mine->id, 'title' => 'Renamed']]]), 'batch_id');
        $otherBatch = $this->data($this->mcp('update_tasks', ['tasks' => [['task_id' => $theirs->id, 'title' => 'X']]], $this->other), 'batch_id');
        $this->mcp('undo', ['batch_id' => $otherBatch])->assertHasErrors();

        app(TaskService::class)->update($mine->fresh(), $this->me, ['description' => 'edited later in the web']);
        $this->mcp('undo', ['batch_id' => $batch])->assertHasErrors();
        $this->assertSame('Renamed', $mine->fresh()->title);

        $late = $this->data($this->mcp('update_tasks', ['tasks' => [['task_id' => $theirs->id, 'title' => 'Y']]], $this->other), 'batch_id');
        $this->travel(11)->minutes();
        $this->mcp('undo', ['batch_id' => $late], $this->other)->assertHasErrors();
        $this->mcp('undo', ['batch_id' => 'not-a-uuid'])->assertHasErrors();
    }

    public function test_undo_refuses_imports_lost_access_and_new_comments(): void
    {
        // Lô Import (nhận ra bằng dòng "imported"): chỉ gỡ trên web
        $team = $this->project($this->me, 'Team');
        $import = (string) Str::uuid();
        AuditLog::create(['user_id' => $this->me->id, 'project_id' => $team->id, 'action' => 'imported', 'auditable_type' => 'project', 'auditable_id' => $team->id, 'batch_id' => $import]);
        $this->mcp('undo', ['batch_id' => $import])->assertHasErrors(['Imports can only be undone in Kairo.']);

        // Lô trải hai dự án: mất quyền Biên tập ở dự án thứ hai thì không gỡ
        $mine = $this->task('Mine', ['project_id' => $team->id]);
        $shared = $this->project($this->other, 'Shared', $this->me);
        $theirs = $this->task('Theirs', ['project_id' => $shared->id, 'creator_id' => $this->other->id, 'assignee_id' => null]);
        $batch = $this->data($this->mcp('update_tasks', ['tasks' => [['task_id' => $mine->id, 'title' => 'M2'], ['task_id' => $theirs->id, 'title' => 'T2']]]), 'batch_id');
        $shared->members()->where('user_id', $this->me->id)->first()->update(['role' => ProjectMember::VIEWER]); // qua model để quên vai trò đã nhớ
        $this->mcp('undo', ['batch_id' => $batch])->assertHasErrors(['You no longer have edit access to this project.']);
        $this->assertSame('T2', $theirs->fresh()->title);

        // Việc vừa tạo đã có người bình luận: undo (xóa việc) bị từ chối
        $created = $this->data($this->mcp('create_tasks', ['tasks' => [['title' => 'New']]]), 'batch_id');
        $this->travel(2)->seconds();
        app(CommentService::class)->add(Task::where('title', 'New')->first(), $this->me, '<p>note</p>', []);
        $this->mcp('undo', ['batch_id' => $created])->assertHasErrors();
        $this->assertNotNull(Task::where('title', 'New')->first());
    }

    public function test_duplicate_and_remove_time_block(): void
    {
        $viewed = $this->project($this->other, 'Viewed', $this->me, ProjectMember::VIEWER);
        $readOnly = $this->task('Read only', ['project_id' => $viewed->id, 'creator_id' => $this->other->id, 'assignee_id' => null]);
        $mine = $this->task('Plan', ['due_at' => now()->addDays(3)]);
        $block = TimeBlock::create(['user_id' => $this->me->id, 'task_id' => $mine->id, 'start_at' => now()->addDay(), 'end_at' => now()->addDay()->addHour()]);

        $copy = $this->data($this->mcp('duplicate_task', ['task_id' => $mine->id]));
        $this->assertSame('Plan (copy)', $copy['task']['title']);
        $this->mcp('duplicate_task', ['task_id' => $readOnly->id])->assertHasErrors();

        $this->mcp('move_time_block', ['block_id' => $block->id, 'remove' => true], $this->other)->assertHasErrors(['Time block not found.']);
        $removed = $this->data($this->mcp('move_time_block', ['block_id' => $block->id, 'remove' => true]));
        $this->assertNull(TimeBlock::find($block->id));
        $this->assertNotNull(Task::find($mine->id));

        $this->data($this->mcp('undo', ['batch_id' => $removed['batch_id']]));
        $this->assertNotNull(TimeBlock::find($block->id)); // khối xóa hẳn được tạo lại từ nhật ký
    }
}
