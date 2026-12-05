<?php

namespace Tests\Feature\Projects;

use App\Models\Comment;
use App\Models\Project;
use App\Models\ProjectMember;
use App\Models\Task;
use App\Models\User;
use App\Services\ProjectService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Bình luận của việc: UC09.01 (BR09.01, BR15.04). */
class CommentTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private User $editor;

    private User $viewer;

    private Project $project;

    private Task $task;

    protected function setUp(): void
    {
        parent::setUp();
        [$this->owner, $this->editor, $this->viewer] = User::factory()->count(3)->create()->all();
        $this->project = app(ProjectService::class)->create($this->owner, 'Team');
        $this->project->members()->create(['user_id' => $this->editor->id, 'role' => ProjectMember::EDITOR]);
        $this->project->members()->create(['user_id' => $this->viewer->id, 'role' => ProjectMember::VIEWER]);
        $this->task = Task::create(['creator_id' => $this->owner->id, 'project_id' => $this->project->id, 'title' => 'T', 'status' => Task::TODO]);
    }

    private function url(): string
    {
        return "/tasks/{$this->task->id}/comments";
    }

    public function test_editor_comments_and_mentions_only_current_members(): void
    {
        $stranger = User::factory()->create();
        $this->actingAs($this->editor)->postJson($this->url(), ['body' => '  hi @owner  ', 'mentions' => [$this->owner->id, $stranger->id]])
            ->assertCreated()->assertJson(['body' => 'hi @owner', 'mentions' => [$this->owner->id], 'edited' => false, 'author' => ['id' => $this->editor->id]]);
        $this->postJson($this->url(), ['body' => '   '])->assertJsonValidationErrors('body'); // 3c

        $this->actingAs($this->viewer)->getJson($this->url())->assertOk()->assertJsonCount(1)->assertJsonPath('0.body', 'hi @owner');
    }

    public function test_viewers_outsiders_archived_and_personal_tasks_cannot_write(): void
    {
        $this->actingAs($this->viewer)->postJson($this->url(), ['body' => 'x'])->assertForbidden(); // 1a
        $this->actingAs(User::factory()->create())->getJson($this->url())->assertForbidden();

        $this->project->update(['archived_at' => now()]);
        $this->actingAs($this->editor)->postJson($this->url(), ['body' => 'x'])->assertForbidden();
        $this->getJson($this->url())->assertOk();

        $mine = Task::create(['creator_id' => $this->editor->id, 'assignee_id' => $this->editor->id, 'title' => 'Mine', 'status' => Task::TODO]);
        $this->getJson("/tasks/$mine->id/comments")->assertForbidden();
        $this->postJson("/tasks/$mine->id/comments", ['body' => 'x'])->assertForbidden();
    }

    public function test_only_the_writer_edits_and_edit_marks_edited(): void
    {
        $id = $this->actingAs($this->editor)->postJson($this->url(), ['body' => 'first'])->json('id');
        $this->actingAs($this->owner)->patchJson("/comments/$id", ['body' => 'hijack'])->assertForbidden();
        $this->actingAs($this->editor)->patchJson("/comments/$id", ['body' => 'second'])->assertOk()->assertJson(['body' => 'second', 'edited' => true]);
        $this->assertDatabaseHas('audit_logs', ['auditable_type' => 'comment', 'auditable_id' => $id, 'action' => 'updated']);

        // Bị hạ xuống Chỉ xem thì không sửa được bình luận cũ của mình nữa (BR09.01)
        $this->project->members()->where('user_id', $this->editor->id)->update(['role' => ProjectMember::VIEWER]);
        $this->patchJson("/comments/$id", ['body' => 'third'])->assertForbidden();
    }

    public function test_saving_the_same_text_again_is_not_an_edit(): void
    {
        $raw = '<p onclick="x()">same</p>'; // bộ lọc HTML bỏ onclick nên bản lưu khác chữ gửi lên
        $id = $this->actingAs($this->editor)->postJson($this->url(), ['body' => $raw])->json('id');

        $this->patchJson("/comments/$id", ['body' => $raw])->assertOk()->assertJson(['edited' => false]);
    }

    public function test_an_empty_editor_paragraph_is_an_empty_comment(): void // UC09.01 3c
    {
        $this->actingAs($this->editor)->postJson($this->url(), ['body' => '<p></p><p> </p>'])->assertJsonValidationErrors('body');
        $id = $this->postJson($this->url(), ['body' => '<p><img src="/attachments/1" alt="shot"></p>'])->assertCreated()->json('id'); // chỉ ảnh vẫn là bình luận
        $this->patchJson("/comments/$id", ['body' => '<p></p>'])->assertJsonValidationErrors('body');
    }

    public function test_delete_is_soft_and_undo_brings_it_back(): void
    {
        $id = $this->actingAs($this->editor)->postJson($this->url(), ['body' => 'oops'])->json('id');
        $this->actingAs($this->owner)->deleteJson("/comments/$id")->assertForbidden();

        $batch = $this->actingAs($this->editor)->deleteJson("/comments/$id")->assertOk()->json('batch_id');
        $this->assertSoftDeleted('comments', ['id' => $id]);
        $this->getJson($this->url())->assertJsonCount(0);

        $this->postJson("/undo/$batch")->assertOk();
        $this->getJson($this->url())->assertJsonCount(1);
    }

    public function test_comments_follow_the_task_and_hide_when_it_becomes_personal(): void
    {
        $this->actingAs($this->owner)->postJson($this->url(), ['body' => 'keep me'])->assertCreated();
        $this->task->update(['project_id' => null, 'assignee_id' => $this->owner->id]);
        $this->getJson($this->url())->assertForbidden();
        $this->assertSame(1, Comment::where('task_id', $this->task->id)->count());
    }
}
