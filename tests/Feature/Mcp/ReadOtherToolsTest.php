<?php

namespace Tests\Feature\Mcp;

use App\Models\CalendarSource;
use App\Models\InboxNotification;
use App\Models\ProjectMember;
use App\Services\CommentService;
use App\Services\PlannerService;
use Illuminate\Support\Carbon;

/** Bước 4: list_comments, get_notifications, get_schedule (PlannerService::agenda). */
class ReadOtherToolsTest extends McpTestCase
{
    public function test_list_comments_follows_task_visibility(): void
    {
        $project = $this->project($this->other, 'Team', $this->me, ProjectMember::VIEWER);
        $task = $this->task('Shared', ['project_id' => $project->id, 'creator_id' => $this->other->id, 'assignee_id' => $this->other->id]);
        app(CommentService::class)->add($task, $this->other, '<p>First note</p>', []);

        $comments = $this->data($this->mcp('list_comments', ['task_id' => $task->id]), 'comments');
        $this->assertSame('Shared', $this->data($this->mcp('list_comments', ['task_id' => $task->id]), 'task.title'));
        $this->assertCount(1, $comments);
        $this->assertSame($this->other->id, $comments[0]['author']['id']);

        $private = $this->task('Private', ['creator_id' => $this->other->id, 'assignee_id' => $this->other->id]);
        $this->mcp('list_comments', ['task_id' => $private->id])->assertHasErrors(['Task not found.']);
    }

    public function test_get_notifications_skips_archived_and_filters_unread(): void
    {
        $task = $this->task('Mine');
        InboxNotification::create(['user_id' => $this->me->id, 'type' => 'comment', 'task_id' => $task->id, 'actor_id' => $this->other->id]);
        InboxNotification::create(['user_id' => $this->me->id, 'type' => 'mention', 'task_id' => $task->id, 'actor_id' => $this->other->id, 'read_at' => now()]);
        InboxNotification::create(['user_id' => $this->me->id, 'type' => 'assigned', 'task_id' => $task->id, 'actor_id' => $this->other->id, 'archived_at' => now()]);
        InboxNotification::create(['user_id' => $this->other->id, 'type' => 'comment', 'task_id' => $task->id, 'actor_id' => $this->me->id]);

        $types = fn ($args) => collect($this->data($this->mcp('get_notifications', $args), 'notifications'))->pluck('type')->sort()->values()->all();
        $this->assertSame(['comment', 'mention'], $types([]));
        $this->assertSame(['comment'], $types(['unread_only' => true]));
        $this->assertSame(['assigned', 'comment', 'mention'], $types(['include_archived' => true]));
    }

    public function test_agenda_uses_user_timezone_and_skips_hidden_events(): void
    {
        $this->me->forceFill(['timezone' => 'Asia/Ho_Chi_Minh'])->save();
        $day = Carbon::parse('2026-12-01', 'Asia/Ho_Chi_Minh');
        $task = $this->task('Write essay', ['due_at' => $day->copy()->setTime(17, 0)->utc()]);
        $this->task('Planned today', ['planned_on' => '2026-12-01']);
        // 00:30 giờ VN ngày 1 là 17:30 UTC ngày 30/11: vẫn thuộc ngày 1
        $task->timeBlocks()->create(['user_id' => $this->me->id, 'start_at' => $day->copy()->setTime(0, 30)->utc(), 'end_at' => $day->copy()->setTime(1, 30)->utc()]);
        $task->timeBlocks()->create(['user_id' => $this->me->id, 'start_at' => $day->copy()->addDay()->setTime(9, 0)->utc(), 'end_at' => $day->copy()->addDay()->setTime(10, 0)->utc()]);
        $source = CalendarSource::create(['user_id' => $this->me->id, 'name' => 'Uni', 'url' => 'https://x.test/a.ics']);
        $source->events()->create(['uid' => 'a', 'title' => 'Lecture', 'start_at' => $day->copy()->setTime(8, 0)->utc(), 'end_at' => $day->copy()->setTime(10, 0)->utc()]);
        $source->events()->create(['uid' => 'b', 'title' => 'Hidden', 'start_at' => $day->copy()->setTime(13, 0)->utc(), 'end_at' => $day->copy()->setTime(14, 0)->utc(), 'hidden_at' => now()]);

        $agenda = app(PlannerService::class)->agenda($this->me->fresh(), $day, $day->copy()->addDay());
        $this->assertCount(1, $agenda['time_blocks']);
        $this->assertSame('2026-12-01T00:30:00+07:00', $agenda['time_blocks'][0]['start']);
        $this->assertSame(['Lecture'], array_column($agenda['busy'], 'title'));
        $this->assertSame(['Write essay'], array_column($agenda['due_tasks'], 'title'));
        $this->assertSame(['Planned today'], array_column($agenda['planned_tasks'], 'title'));
    }

    public function test_agenda_shows_multi_day_events_and_hides_tasks_of_left_projects(): void
    {
        $day = Carbon::parse('2026-12-01', $this->me->timezone);
        $source = CalendarSource::create(['user_id' => $this->me->id, 'name' => 'Uni', 'url' => 'https://x.test/a.ics']);
        $source->events()->create(['uid' => 'trip', 'title' => 'Trip', 'all_day' => true, 'start_at' => $day->copy()->subDay()->utc(), 'end_at' => $day->copy()->addDays(2)->utc()]);
        $source->events()->create(['uid' => 'late', 'title' => 'Ends at midnight', 'start_at' => $day->copy()->subHour()->utc(), 'end_at' => $day->copy()->utc()]);
        $left = $this->project($this->other, 'Left');
        $old = $this->task('Old project task', ['project_id' => $left->id, 'creator_id' => $this->other->id, 'due_at' => $day->copy()->setTime(9, 0)->utc()]);
        $old->timeBlocks()->create(['user_id' => $this->me->id, 'start_at' => $day->copy()->setTime(9, 0)->utc(), 'end_at' => $day->copy()->setTime(10, 0)->utc()]);

        $agenda = app(PlannerService::class)->agenda($this->me, $day, $day->copy()->addDay());
        $this->assertSame(['Trip'], array_column($agenda['busy'], 'title'));
        $this->assertFalse($agenda['busy'][0]['deadline']);
        $this->assertTrue($agenda['busy'][0]['all_day']);
        $this->assertSame([[], []], [$agenda['time_blocks'], $agenda['due_tasks']]);
    }

    public function test_get_schedule_week_starts_on_users_week_start(): void
    {
        $this->me->forceFill(['week_start' => 1])->save(); // thứ Hai
        $res = $this->mcp('get_schedule', ['date' => '2026-12-03', 'view' => 'week'], $this->me->fresh()); // thứ Năm
        $this->assertSame('2026-11-30', $this->data($res, 'from'));
        $this->assertSame('2026-12-06', $this->data($res, 'to'));
        $this->mcp('get_schedule', ['date' => '03/12/2026'])->assertHasErrors();
    }
}
