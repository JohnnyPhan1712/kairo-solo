<?php

namespace Tests\Feature\Mcp;

use App\Models\Comment;
use App\Models\InboxNotification;
use App\Models\ProjectMember;
use App\Models\TimeBlock;
use App\Models\User;
use Illuminate\Support\Carbon;

/** Bước 6: add_comment, update_notifications, plan_task, create_time_block, move_time_block. */
class WriteOtherToolsTest extends McpTestCase
{
    public function test_add_comment_notifies_and_drops_outsider_mentions(): void
    {
        $team = $this->project($this->me, 'Team', $this->other, ProjectMember::EDITOR);
        $outsider = User::factory()->create();
        $task = $this->task('Shared', ['project_id' => $team->id, 'assignee_id' => $this->other->id]);

        $this->mcp('add_comment', ['task_id' => $task->id, 'text' => 'Done <script>x</script>', 'mentions' => [$this->other->id, $outsider->id]])->assertOk();
        $comment = Comment::sole();
        $this->assertSame([$this->other->id], $comment->mentions);
        $this->assertStringNotContainsString('<script>', $comment->body);
        $this->assertTrue(InboxNotification::where('user_id', $this->other->id)->exists());
        $this->assertFalse(InboxNotification::where('user_id', $outsider->id)->exists());
    }

    public function test_add_comment_needs_an_editable_project_task(): void
    {
        $viewed = $this->project($this->other, 'Viewed', $this->me, ProjectMember::VIEWER);
        $task = $this->task('Read only', ['project_id' => $viewed->id, 'creator_id' => $this->other->id, 'assignee_id' => $this->other->id]);
        $this->mcp('add_comment', ['task_id' => $task->id, 'text' => 'Hi'])->assertHasErrors();
        $this->mcp('add_comment', ['task_id' => $this->task('Personal')->id, 'text' => 'Hi'])->assertHasErrors(); // BR09.01: việc cá nhân không có bình luận
        $this->assertSame(0, Comment::count());
    }

    public function test_update_notifications_only_touches_my_rows(): void
    {
        $task = $this->task('Mine');
        $mine = InboxNotification::create(['user_id' => $this->me->id, 'type' => 'comment', 'task_id' => $task->id, 'actor_id' => $this->other->id]);
        $theirs = InboxNotification::create(['user_id' => $this->other->id, 'type' => 'comment', 'task_id' => $task->id, 'actor_id' => $this->me->id]);

        $this->mcp('update_notifications', ['notification_ids' => [$mine->id, $theirs->id], 'read' => true])->assertOk()
            ->assertStructuredContentPath('updated', 1)->assertStructuredContentPath('not_found', [$theirs->id]);
        $this->assertNotNull($mine->fresh()->read_at);
        $this->assertNull($theirs->fresh()->read_at);

        $this->mcp('update_notifications', ['notification_ids' => [$mine->id], 'read' => false])->assertOk();
        $this->assertNull($mine->fresh()->read_at);
    }

    public function test_plan_task_keeps_due_date_and_blocks_separate(): void
    {
        $this->travelTo(Carbon::parse('2026-12-01 08:00', $this->me->timezone));
        $task = $this->task('Essay', ['due_at' => Carbon::parse('2026-12-05 17:00', $this->me->timezone)->utc()]);
        $this->mcp('plan_task', ['task_id' => $task->id, 'date' => '2026-12-03'])->assertOk();
        $this->assertSame('2026-12-03', $task->fresh()->planned_on->toDateString());
        $this->mcp('plan_task', ['task_id' => $task->id, 'date' => '2026-12-06'])->assertHasErrors(); // sau hạn
        $this->mcp('plan_task', ['task_id' => $task->id, 'date' => null])->assertOk();
        $this->assertNull($task->fresh()->planned_on);

        $team = $this->project($this->me, 'Team', $this->other, ProjectMember::EDITOR);
        $theirs = $this->task('Theirs', ['project_id' => $team->id, 'assignee_id' => $this->other->id]);
        $this->mcp('plan_task', ['task_id' => $theirs->id, 'date' => '2026-12-03'])->assertHasErrors(); // việc người khác
    }

    public function test_time_blocks_follow_block_rules_and_ownership(): void
    {
        $this->travelTo(Carbon::parse('2026-12-01 08:00', $this->me->timezone));
        $task = $this->task('Essay', ['due_at' => Carbon::parse('2026-12-02 12:00', $this->me->timezone)->utc()]);

        $res = $this->mcp('create_time_block', ['task_id' => $task->id, 'start' => '2026-12-01T14:00', 'end' => '2026-12-01T15:30']);
        $block = TimeBlock::sole();
        $this->assertSame('2026-12-01T14:00:00+07:00', $this->data($res, 'time_block.start'));
        $this->assertTrue($block->start_at->eq(Carbon::parse('2026-12-01 14:00', $this->me->timezone)));

        $this->mcp('create_time_block', ['task_id' => $task->id, 'start' => '2026-12-02T11:00', 'end' => '2026-12-02T13:00'])->assertHasErrors(); // BR06.04: sau hạn
        $this->mcp('move_time_block', ['block_id' => $block->id, 'start' => '2026-12-01T16:00', 'end' => '2026-12-01T17:00'])->assertOk();
        $this->assertTrue($block->fresh()->start_at->eq(Carbon::parse('2026-12-01 16:00', $this->me->timezone)));

        $team = $this->project($this->me, 'Team', $this->other, ProjectMember::EDITOR);
        $theirs = $this->task('Theirs', ['project_id' => $team->id, 'assignee_id' => $this->other->id]);
        $this->mcp('create_time_block', ['task_id' => $theirs->id, 'start' => '2026-12-01T14:00', 'end' => '2026-12-01T15:00'])->assertHasErrors(); // BR06.02
        $other = $theirs->timeBlocks()->create(['user_id' => $this->other->id, 'start_at' => now()->addHour(), 'end_at' => now()->addHours(2)]);
        $this->mcp('move_time_block', ['block_id' => $other->id, 'start' => '2026-12-01T16:00', 'end' => '2026-12-01T17:00'])->assertHasErrors(['Time block not found.']);
    }
}
