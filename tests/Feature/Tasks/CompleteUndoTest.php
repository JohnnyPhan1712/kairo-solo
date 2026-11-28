<?php

namespace Tests\Feature\Tasks;

use App\Models\Comment;
use App\Models\InboxNotification;
use App\Models\ProjectMember;
use App\Models\Task;
use App\Models\TimeBlock;
use App\Models\User;
use App\Services\ProjectService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Kế hoạch Undo bước 5 (Q1, Q3, Q4): toast "Task completed · Undo" trả lại đúng như trước khi hoàn thành. */
class CompleteUndoTest extends TestCase
{
    use RefreshDatabase;

    private User $me;

    protected function setUp(): void
    {
        parent::setUp();
        Carbon::setTestNow(Carbon::parse('2030-03-12 10:20:00', 'UTC'));
        $this->me = User::factory()->create(['timezone' => 'UTC']);
        $this->actingAs($this->me);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_undo_brings_back_status_repeat_blocks_and_drops_the_next_repeat(): void
    {
        $t = $this->postJson('/tasks', ['title' => 'Report', 'due' => '2030-03-15', 'repeat' => 'daily'])->assertCreated()->json();
        $this->postJson('/tasks', ['title' => 'Step', 'parent_id' => $t['id']])->assertCreated();
        $later = TimeBlock::create(['task_id' => $t['id'], 'user_id' => $this->me->id, 'start_at' => '2030-03-13 09:00:00', 'end_at' => '2030-03-13 10:00:00']);
        $running = TimeBlock::create(['task_id' => $t['id'], 'user_id' => $this->me->id, 'start_at' => '2030-03-12 10:00:00', 'end_at' => '2030-03-12 12:00:00']);

        $r = $this->patchJson("/tasks/{$t['id']}/status", ['action' => 'complete'])->assertOk()->json();
        $next = $r['next']['id'];
        $this->assertNull(TimeBlock::find($later->id));
        $this->assertSame('2030-03-12 10:30:00', $running->fresh()->end_at->format('Y-m-d H:i:s'));
        $nextStep = Task::where('parent_id', $next)->value('id');
        $this->assertNotNull($nextStep);

        $this->postJson("/undo/{$r['batch_id']}")->assertOk();

        $task = Task::find($t['id']);
        $this->assertSame([Task::TODO, 'daily', null], [$task->status, $task->repeat, $task->completed_at]);
        $this->assertSame('2030-03-13 09:00:00', TimeBlock::find($later->id)?->start_at->format('Y-m-d H:i:s'));
        $this->assertSame('2030-03-12 12:00:00', $running->fresh()->end_at->format('Y-m-d H:i:s'));
        // Q3: lần kế tiếp và việc con của nó xóa hẳn, không nằm trong Trash
        $this->assertNull(Task::withTrashed()->find($next));
        $this->assertNull(Task::withTrashed()->find($nextStep));
        $this->getJson('/trash')->assertOk()->assertJsonMissing(['id' => $next]);
    }

    public function test_a_next_repeat_used_in_the_meantime_goes_to_trash_instead(): void
    {
        $project = app(ProjectService::class)->create($this->me, 'Demo'); // bình luận chỉ có ở việc dự án
        $t = $this->postJson('/tasks', ['title' => 'Report', 'project_id' => $project->id])->assertCreated()->json();
        $this->patchJson("/tasks/{$t['id']}", ['assignee_id' => $this->me->id, 'due' => '2030-03-15', 'repeat' => 'daily'])->assertOk();
        $r = $this->patchJson("/tasks/{$t['id']}/status", ['action' => 'complete'])->assertOk()->json();
        $next = $r['next']['id'];
        $this->postJson("/tasks/$next/comments", ['body' => 'Started early'])->assertSuccessful();

        $this->postJson("/undo/{$r['batch_id']}")->assertOk();

        $this->assertSame(['todo', 'daily'], [Task::find($t['id'])->status, Task::find($t['id'])->repeat]);
        $this->assertTrue(Task::withTrashed()->find($next)?->trashed()); // không mất hẳn: còn lấy lại được từ Trash
        $this->assertSame(1, Comment::withTrashed()->where('task_id', $next)->count());
    }

    public function test_undo_removes_the_unblocked_notice_and_the_delayed_email_checks_again(): void
    {
        config(['queue.default' => 'database']);
        $other = User::factory()->create(['timezone' => 'UTC']);
        $project = app(ProjectService::class)->create($this->me, 'Demo');
        $project->members()->create(['user_id' => $other->id, 'role' => ProjectMember::EDITOR]);
        $a = $this->postJson('/tasks', ['title' => 'A', 'project_id' => $project->id])->json('id');
        $b = $this->postJson('/tasks', ['title' => 'B', 'project_id' => $project->id])->json('id');
        $this->patchJson("/tasks/$b", ['assignee_id' => $other->id])->assertOk();
        $this->postJson("/tasks/$b/dependencies", ['blocked_by_id' => $a])->assertCreated();
        $unblocked = fn () => InboxNotification::where(['user_id' => $other->id, 'type' => 'unblocked', 'task_id' => $b])->count();
        $sent = fn () => count(app('mailer')->getSymfonyTransport()->messages());

        // Undo trong 60 giây: dòng Inbox mất, thư hoãn tới lúc gửi thấy A không còn xong nên thôi
        $batch = $this->patchJson("/tasks/$a/status", ['action' => 'complete'])->assertOk()->json('batch_id');
        $this->assertSame(1, $unblocked());
        $this->postJson("/undo/$batch")->assertOk();
        $this->assertSame(0, $unblocked());
        $this->travel(61)->seconds();
        $this->artisan('queue:work', ['--once' => true])->assertSuccessful();
        $this->assertSame(0, $sent());

        // Không Undo: thư đi sau 60 giây
        $this->patchJson("/tasks/$a/status", ['action' => 'complete'])->assertOk();
        $this->artisan('queue:work', ['--once' => true, '--sleep' => 0])->assertSuccessful();
        $this->assertSame(0, $sent()); // chưa tới giờ
        $this->travel(61)->seconds();
        $this->artisan('queue:work', ['--once' => true])->assertSuccessful();
        $this->assertSame(1, $sent());
        $this->assertSame(1, $unblocked());
    }

    public function test_cannot_undo_someone_elses_completion(): void
    {
        $other = User::factory()->create(['timezone' => 'UTC']);
        $project = app(ProjectService::class)->create($this->me, 'Demo');
        $project->members()->create(['user_id' => $other->id, 'role' => ProjectMember::EDITOR]);
        $a = $this->postJson('/tasks', ['title' => 'A', 'project_id' => $project->id])->json('id');

        $batch = $this->actingAs($other)->patchJson("/tasks/$a/status", ['action' => 'complete'])->assertOk()->json('batch_id');
        $this->actingAs($this->me)->postJson("/undo/$batch")->assertForbidden();
        $this->assertSame(Task::DONE, Task::find($a)->status);
    }
}
