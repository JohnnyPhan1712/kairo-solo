<?php

namespace Tests\Feature\Projects;

use App\Models\Project;
use App\Models\ProjectMember;
use App\Models\User;
use App\Services\ProjectService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Messages của dự án: UC20 (BR16, BR40, BR41). */
class MessageTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private User $editor;

    private User $viewer;

    private Project $project;

    protected function setUp(): void
    {
        parent::setUp();
        [$this->owner, $this->editor, $this->viewer] = User::factory()->count(3)->create()->all();
        $this->project = app(ProjectService::class)->create($this->owner, 'Team');
        $this->project->members()->create(['user_id' => $this->editor->id, 'role' => ProjectMember::EDITOR]);
        $this->project->members()->create(['user_id' => $this->viewer->id, 'role' => ProjectMember::VIEWER]);
    }

    private function url(): string
    {
        return "/projects/{$this->project->id}/messages";
    }

    private function send(User $as, string $title): int
    {
        return $this->actingAs($as)->postJson($this->url(), ['title' => $title, 'body' => 'text'])->assertCreated()->json('id');
    }

    public function test_editor_sends_with_mentions_and_needs_subject_and_body(): void
    {
        $this->actingAs($this->editor)->postJson($this->url(), ['title' => 'Kickoff', 'body' => 'hi @owner', 'mentions' => [$this->owner->id, User::factory()->create()->id]])
            ->assertCreated()->assertJson(['title' => 'Kickoff', 'mentions' => [$this->owner->id], 'replies' => [], 'author' => ['id' => $this->editor->id]]);
        $this->postJson($this->url(), ['title' => ' ', 'body' => ' '])->assertJsonValidationErrors(['title', 'body']); // 2a
        $this->postJson($this->url(), ['title' => str_repeat('a', 256), 'body' => 'x'])->assertJsonValidationErrors('title');

        $this->actingAs($this->viewer)->getJson($this->url())->assertOk()->assertJsonCount(1)->assertJsonPath('0.title', 'Kickoff');
    }

    public function test_viewers_outsiders_and_archived_projects_only_read(): void
    {
        $id = $this->send($this->editor, 'Plan');
        $this->actingAs($this->viewer)->postJson($this->url(), ['title' => 'x', 'body' => 'x'])->assertForbidden(); // 1c
        $this->postJson("/messages/$id/comments", ['body' => 'x'])->assertForbidden();
        $this->actingAs(User::factory()->create())->getJson($this->url())->assertForbidden();

        $this->project->update(['archived_at' => now()]);
        $this->actingAs($this->editor)->postJson("/messages/$id/comments", ['body' => 'x'])->assertForbidden();
        $this->deleteJson("/messages/$id")->assertForbidden();
    }

    public function test_a_reply_brings_its_message_to_the_top(): void
    {
        $old = $this->send($this->owner, 'Old');
        $this->travel(1)->minutes();
        $this->send($this->owner, 'New');
        $this->travel(1)->minutes();

        $reply = $this->actingAs($this->editor)->postJson("/messages/$old/comments", ['body' => 'me too'])->assertCreated()->json('id');
        $this->getJson($this->url())->assertJsonPath('0.title', 'Old')->assertJsonPath('0.replies.0.body', 'me too');
        // Trả lời là bình luận: người viết sửa qua /comments/{comment}
        $this->patchJson("/comments/$reply", ['body' => 'me too!'])->assertOk()->assertJson(['edited' => true]);
        $this->assertDatabaseMissing('audit_logs', ['auditable_type' => 'message', 'action' => 'updated']);
    }

    public function test_only_the_writer_deletes_with_its_replies_and_undo_brings_all_back(): void
    {
        $id = $this->send($this->editor, 'Plan');
        $this->actingAs($this->owner)->postJson("/messages/$id/comments", ['body' => 'ok'])->assertCreated();
        $this->deleteJson("/messages/$id")->assertForbidden();

        $batch = $this->actingAs($this->editor)->deleteJson("/messages/$id")->assertOk()->json('batch_id');
        $this->assertSoftDeleted('messages', ['id' => $id]);
        $this->assertSoftDeleted('comments', ['message_id' => $id]);
        $this->getJson($this->url())->assertJsonCount(0);

        $this->postJson("/undo/$batch")->assertOk();
        $this->getJson($this->url())->assertJsonCount(1)->assertJsonCount(1, '0.replies');
    }

    public function test_project_page_carries_its_messages(): void
    {
        $this->send($this->editor, 'Plan');
        $this->actingAs($this->viewer)->getJson("/projects/{$this->project->id}")->assertOk()->assertJsonPath('messages.0.title', 'Plan');
    }
}
