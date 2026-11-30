<?php

namespace Tests\Feature\Tasks;

use App\Models\InboxNotification;
use App\Models\Project;
use App\Models\ProjectMember;
use App\Models\Task;
use App\Models\User;
use App\Services\DigestService;
use App\Services\ProjectService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/** Collaborator của việc (2026-12-01, như Asana; BR02.05, `02-viec.md`). */
class CollaboratorTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private User $editor;

    private User $commenter;

    private User $viewer;

    private Project $project;

    private Task $task;

    protected function setUp(): void
    {
        parent::setUp();
        [$this->owner, $this->editor, $this->commenter, $this->viewer] = User::factory()->count(4)->create()->all();
        $this->project = app(ProjectService::class)->create($this->owner, 'Team');
        foreach ([[$this->editor, ProjectMember::EDITOR], [$this->commenter, ProjectMember::COMMENTER], [$this->viewer, ProjectMember::VIEWER]] as [$u, $role]) {
            $this->project->members()->create(['user_id' => $u->id, 'role' => $role]);
        }
        $this->actingAs($this->owner);
        $this->task = Task::create(['creator_id' => $this->owner->id, 'project_id' => $this->project->id, 'title' => 'Report day', 'status' => Task::TODO]);
    }

    private function ids(?Task $task = null): array
    {
        return ($task ?? $this->task)->collaborators()->orderBy('users.id')->pluck('users.id')->all();
    }

    private function url(string $more = ''): string
    {
        return "/tasks/{$this->task->id}/collaborators$more";
    }

    public function test_creator_assignee_commenters_and_mentions_follow_automatically(): void
    {
        $this->assertSame([$this->owner->id], $this->ids());
        $this->patchJson("/tasks/{$this->task->id}", ['assignee_id' => $this->editor->id])->assertOk();
        $this->actingAs($this->commenter)->postJson("/tasks/{$this->task->id}/comments", ['body' => 'hi', 'mentions' => [$this->viewer->id]])->assertCreated();

        $this->assertSame([$this->owner->id, $this->editor->id, $this->commenter->id, $this->viewer->id], $this->ids());
        $this->actingAs($this->owner)->getJson("/tasks/{$this->task->id}")->assertJsonCount(4, 'collaborators')->assertJsonPath('can.collaborate', true);
        // giao lại: người cũ vẫn theo dõi
        $this->patchJson("/tasks/{$this->task->id}", ['assignee_id' => $this->owner->id])->assertOk();
        $this->assertContains($this->editor->id, $this->ids());
    }

    public function test_commenters_add_and_remove_others_viewers_only_join_and_leave(): void
    {
        $this->actingAs($this->viewer)->postJson($this->url(), ['user_id' => $this->editor->id])->assertForbidden();
        $this->postJson($this->url(), ['user_id' => $this->viewer->id])->assertCreated(); // Join task
        $this->deleteJson($this->url("/{$this->viewer->id}"))->assertOk(); // Leave task
        $this->deleteJson($this->url("/{$this->owner->id}"))->assertForbidden();

        $this->actingAs($this->commenter)->postJson($this->url(), ['user_id' => $this->viewer->id])->assertCreated();
        $this->postJson($this->url(), ['user_id' => User::factory()->create()->id])->assertJsonValidationErrors('user_id'); // ngoài dự án
        $this->actingAs(User::factory()->create())->postJson($this->url(), ['user_id' => $this->owner->id])->assertForbidden();

        $mine = Task::create(['creator_id' => $this->owner->id, 'assignee_id' => $this->owner->id, 'title' => 'Only me', 'status' => Task::TODO]);
        $this->actingAs($this->owner)->postJson("/tasks/$mine->id/collaborators", ['user_id' => $this->owner->id])->assertForbidden();
        $this->postJson($this->url(), ['user_id' => 999999])->assertJsonValidationErrors('user_id');
        $this->assertSame([], $this->ids($mine));

        // Dự án lưu trữ: chỉ đọc, không ai Join được (BR02.04)
        $this->project->update(['archived_at' => now()]);
        $this->actingAs($this->viewer)->postJson($this->url(), ['user_id' => $this->viewer->id])->assertForbidden();
    }

    public function test_adding_is_logged_notified_and_undoable(): void
    {
        $batch = $this->postJson($this->url(), ['user_id' => $this->editor->id])->assertCreated()->json('batch_id');
        $this->assertDatabaseHas('audit_logs', ['action' => 'collaborator_added', 'auditable_id' => $this->task->id, 'batch_id' => $batch]);
        $this->assertSame(1, InboxNotification::where(['user_id' => $this->editor->id, 'type' => 'collaborator'])->count());

        $this->postJson("/undo/$batch")->assertOk();
        $this->assertNotContains($this->editor->id, $this->ids());
        $this->assertSame(0, InboxNotification::where(['user_id' => $this->editor->id, 'type' => 'collaborator'])->count());

        $this->postJson($this->url(), ['user_id' => $this->editor->id])->assertCreated();
        $batch = $this->deleteJson($this->url("/{$this->editor->id}"))->assertOk()->json('batch_id');
        $this->postJson("/undo/$batch")->assertOk();
        $this->assertContains($this->editor->id, $this->ids());
    }

    public function test_collaborators_hear_about_comments_files_and_completion_but_not_their_own(): void
    {
        $this->postJson($this->url(), ['user_id' => $this->viewer->id])->assertCreated();
        $this->actingAs($this->editor)->postJson("/tasks/{$this->task->id}/comments", ['body' => 'note'])->assertCreated();
        $this->postJson("/tasks/{$this->task->id}/attachments", ['url' => 'https://example.com/plan', 'name' => 'Plan'])->assertSuccessful();
        $this->patchJson("/tasks/{$this->task->id}/status", ['action' => 'complete'])->assertOk();

        $types = fn (User $u) => InboxNotification::where('user_id', $u->id)->whereIn('type', ['comment', 'attachment', 'completed'])->orderBy('type')->pluck('type')->all();
        $this->assertSame(['attachment', 'comment', 'completed'], $types($this->viewer));
        $this->assertSame(['attachment', 'comment', 'completed'], $types($this->owner));
        $this->assertSame([], $types($this->editor)); // người thao tác
        $this->assertSame([], $types($this->commenter)); // không theo dõi

        // Leave task: hết nhận
        $this->actingAs($this->viewer)->deleteJson($this->url("/{$this->viewer->id}"))->assertOk();
        $this->actingAs($this->editor)->postJson("/tasks/{$this->task->id}/comments", ['body' => 'again'])->assertCreated();
        $this->assertSame(1, InboxNotification::where(['user_id' => $this->viewer->id, 'type' => 'comment'])->count());
    }

    public function test_email_digest_lists_collaborator_updates(): void
    {
        $this->postJson($this->url(), ['user_id' => $this->viewer->id])->assertCreated();
        $this->actingAs($this->editor)->postJson("/tasks/{$this->task->id}/comments", ['body' => 'note'])->assertCreated();
        $this->postJson("/tasks/{$this->task->id}/attachments", ['url' => 'https://example.com/plan', 'name' => 'Plan'])->assertSuccessful();

        $lines = implode("\n", app(DigestService::class)->mentionLines($this->viewer, Carbon::now()->subDay()));
        $this->assertStringContainsString('commented on "Report day"', $lines);
        $this->assertStringContainsString('attached "Plan" to "Report day"', $lines);
        $this->assertStringContainsString('added you as a collaborator on "Report day"', $lines);
        $this->assertStringNotContainsString('Report day', implode('', app(DigestService::class)->mentionLines($this->commenter, Carbon::now()->subDay())));
    }

    public function test_leaving_the_project_or_moving_the_task_drops_people_outside(): void
    {
        $this->postJson($this->url(), ['user_id' => $this->viewer->id])->assertCreated();
        $this->postJson($this->url(), ['user_id' => $this->editor->id])->assertCreated();
        $this->actingAs($this->viewer)->deleteJson("/projects/{$this->project->id}/membership")->assertSuccessful();
        $this->assertSame([$this->owner->id, $this->editor->id], $this->ids());

        $other = app(ProjectService::class)->create($this->owner, 'Other');
        $this->actingAs($this->owner)->patchJson("/tasks/{$this->task->id}", ['project_id' => $other->id])->assertOk();
        $this->assertSame([$this->owner->id], $this->ids());
        $this->patchJson("/tasks/{$this->task->id}", ['project_id' => null])->assertOk();
        $this->assertSame([], $this->ids());
    }

    public function test_the_next_repeat_keeps_followers_and_undoing_a_move_drops_people_outside(): void
    {
        $this->postJson($this->url(), ['user_id' => $this->viewer->id])->assertCreated();
        $this->patchJson("/tasks/{$this->task->id}", ['due' => now()->addDay()->toDateString(), 'repeat' => 'daily'])->assertOk();
        $this->patchJson("/tasks/{$this->task->id}/status", ['action' => 'complete'])->assertOk();
        $next = Task::where('title', 'Report day')->where('status', Task::TODO)->firstOrFail();
        $this->assertContains($this->viewer->id, $this->ids($next));

        // Chuyển sang dự án khác, thêm người chỉ ở dự án đó, rồi Undo lần chuyển: người đó không còn theo dõi
        $other = app(ProjectService::class)->create($this->owner, 'Other');
        $outsider = User::factory()->create();
        $other->members()->create(['user_id' => $outsider->id, 'role' => ProjectMember::EDITOR]);
        $batch = $this->patchJson("/tasks/$next->id", ['project_id' => $other->id])->assertOk()->json('batch_id');
        $this->postJson("/tasks/$next->id/collaborators", ['user_id' => $outsider->id])->assertCreated();
        $this->postJson("/undo/$batch")->assertOk();
        $this->assertSame($this->project->id, $next->fresh()->project_id);
        $this->assertNotContains($outsider->id, $this->ids($next));
    }
}
