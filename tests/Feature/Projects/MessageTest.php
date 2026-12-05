<?php

namespace Tests\Feature\Projects;

use App\Models\InboxNotification;
use App\Models\Project;
use App\Models\ProjectMember;
use App\Models\User;
use App\Services\InboxService;
use App\Services\ProjectService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Messages của dự án: UC09.02 (BR09.01, BR15.04, BR15.07). */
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

    public function test_body_is_written_in_the_editor_and_cleaned_like_a_comment(): void
    {
        // 2026-11-30: thân message soạn bằng editor như trả lời; máy chủ lọc HTML, trống thì báo lỗi; chữ thường (MCP, message cũ) giữ nguyên
        $html = $this->actingAs($this->editor)->postJson($this->url(), ['title' => 'Plan', 'body' => '<p><strong>Read</strong> this<script>alert(1)</script></p>'])
            ->assertCreated()->json('body');
        $this->assertSame('<p><strong>Read</strong> this</p>', $html);
        $this->postJson($this->url(), ['title' => 'Empty', 'body' => '<p></p>'])->assertJsonValidationErrors('body');
        $this->postJson($this->url(), ['title' => 'Plain', 'body' => "line one\nline two"])->assertCreated()->assertJsonPath('body', "line one\nline two");
    }

    /** BR09.01: message mới báo mọi thành viên; trả lời báo người viết, người đã trả lời; người được @ chỉ nhận dòng mention. */
    public function test_messages_and_replies_leave_inbox_rows(): void
    {
        $outsider = User::factory()->create();
        $types = fn (User $u) => InboxNotification::where('user_id', $u->id)->orderBy('id')->pluck('type')->all();
        $feed = fn (User $u) => app(InboxService::class)->feed($u);
        $id = $this->actingAs($this->editor)->postJson($this->url(), ['title' => 'Plan', 'body' => 'hi', 'mentions' => [$this->owner->id]])->assertCreated()->json('id');
        $this->assertSame([['mention'], [], ['message'], []], [$types($this->owner), $types($this->editor), $types($this->viewer), $types($outsider)]);
        $this->assertSame(["{$this->editor->name} sent a message in Team", 'Plan', "/projects/{$this->project->id}?view=messages&message=$id", 'hi'], [$feed($this->viewer)[0]['text'], $feed($this->viewer)[0]['title'], $feed($this->viewer)[0]['url'], $feed($this->viewer)[0]['excerpt']]);

        $this->actingAs($this->owner)->postJson("/messages/$id/comments", ['body' => 'ok'])->assertCreated();
        $this->assertSame(['message'], $types($this->editor)); // người viết message
        $this->assertSame(['message'], $types($this->viewer)); // chưa trả lời: không báo
        $this->assertSame("{$this->owner->name} replied in Team", $feed($this->editor)[0]['text']);
        $this->actingAs($this->editor)->postJson("/messages/$id/comments", ['body' => 'thanks'])->assertCreated();
        $this->assertSame(['mention', 'message'], $types($this->owner)); // đã trả lời

        // Message vào Trash, rời dự án: dòng ẩn, số chưa đọc cũng bỏ; Undo thì hiện lại
        $batch = $this->deleteJson("/messages/$id")->assertOk()->json('batch_id');
        $this->assertSame([], $feed($this->owner));
        $this->actingAs($this->owner)->getJson('/inbox/peek')->assertJsonPath('count', 0);
        $this->actingAs($this->editor)->postJson("/undo/$batch")->assertOk();
        $this->assertCount(2, $feed($this->owner));
        $this->project->members()->where('user_id', $this->viewer->id)->delete();
        $this->assertSame([], $feed($this->viewer));
    }

    public function test_old_unfiltered_bodies_are_cleaned_once(): void
    {
        // Message cũ lưu nguyên văn giờ hiện bằng x-html nếu mở đầu bằng thẻ khối: migration lọc một lần
        $id = $this->send($this->editor, 'Old');
        DB::table('messages')->where('id', $id)->update(['body' => '<p onclick="x()">hi<img src=x onerror=alert(1)></p>']);
        $plain = $this->send($this->editor, 'Plain');
        (require database_path('migrations/2026_11_30_001000_clean_message_and_comment_bodies.php'))->up();
        $this->assertSame('<p>hi<img></p>', DB::table('messages')->where('id', $id)->value('body'));
        $this->assertSame('text', DB::table('messages')->where('id', $plain)->value('body'));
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
