<?php

namespace Tests\Feature\Projects;

use App\Models\Project;
use App\Models\ProjectMember;
use App\Models\Task;
use App\Models\User;
use Tests\Feature\Mcp\McpTestCase;

/** Vai trò Commenter (2026-11-30; BR04.01, BR04.06): xem, bình luận việc và page, trả lời message; không sửa gì khác, không được giao việc. */
class CommenterTest extends McpTestCase
{
    private Project $team;

    private Task $work;

    protected function setUp(): void
    {
        parent::setUp();
        $this->team = $this->project($this->me, 'Team', $this->other, ProjectMember::COMMENTER);
        $this->work = $this->task('Report', ['project_id' => $this->team->id]);
        $this->actingAs($this->other);
    }

    public function test_can_comment_on_tasks_and_undo_own_comment(): void
    {
        $url = "/tasks/{$this->work->id}/comments";
        $id = $this->postJson($url, ['body' => 'Looks good', 'mentions' => [$this->me->id]])->assertCreated()->assertJsonPath('mentions', [$this->me->id])->json('id');
        $this->patchJson("/comments/$id", ['body' => 'Looks great'])->assertOk();
        $batch = $this->deleteJson("/comments/$id")->assertOk()->json('batch_id');
        $this->postJson("/undo/$batch")->assertOk();
        $this->assertDatabaseHas('comments', ['id' => $id, 'body' => 'Looks great', 'deleted_at' => null]);

        $mine = $this->actingAs($this->me)->postJson($url, ['body' => 'Mine', 'mentions' => [$this->other->id]])->assertJsonPath('mentions', [$this->other->id])->json('id');
        $this->actingAs($this->other)->patchJson("/comments/$mine", ['body' => 'x'])->assertForbidden();
        $this->deleteJson("/comments/$mine")->assertForbidden();

        $this->team->update(['archived_at' => now()]);
        $this->postJson($url, ['body' => 'late'])->assertForbidden();
    }

    public function test_replies_to_messages_but_sends_and_deletes_none(): void
    {
        $url = "/projects/{$this->team->id}/messages";
        $this->postJson($url, ['title' => 'Hi', 'body' => 'x'])->assertForbidden();
        $message = $this->actingAs($this->me)->postJson($url, ['title' => 'Kickoff', 'body' => 'x'])->json('id');
        $this->actingAs($this->other)->postJson("/messages/$message/comments", ['body' => 'ok'])->assertCreated();

        // Message gửi lúc còn là Editor: xuống Commenter thì không xóa được nữa
        $old = $this->team->messages()->create(['author_id' => $this->other->id, 'title' => 'Old', 'body' => 'x', 'last_activity_at' => now()]);
        $this->deleteJson("/messages/$old->id")->assertForbidden();
    }

    public function test_changes_nothing_else(): void
    {
        $page = $this->team->pages()->create(['creator_id' => $this->me->id, 'title' => 'Notes']);
        $field = $this->team->fields()->create(['name' => 'Cost', 'type' => 'number', 'position' => 9]);
        foreach ([
            ['PATCH', "/tasks/{$this->work->id}", ['title' => 'x']], ['PATCH', "/tasks/{$this->work->id}/status", ['action' => 'complete']],
            ['DELETE', "/tasks/{$this->work->id}", []], ['POST', "/tasks/{$this->work->id}/attachments", ['url' => 'https://a.test']],
            ['POST', '/tasks', ['title' => 'x', 'project_id' => $this->team->id]], ['POST', '/fields', ['name' => 'F', 'type' => 'text', 'project_id' => $this->team->id]],
            ['PATCH', "/fields/$field->id", ['name' => 'x']], ['PATCH', "/pages/$page->id", ['title' => 'x']], ['DELETE', "/pages/$page->id", []],
            ['POST', '/pages', ['title' => 'x', 'project_id' => $this->team->id]], ['POST', "/pages/$page->id/attachments", ['url' => 'https://a.test']],
            ['POST', "/pages/$page->id/threads/t1/resolve", []], ['PATCH', "/projects/{$this->team->id}", ['name' => 'x']],
            ['POST', "/projects/{$this->team->id}/invitations", ['emails' => ['a@b.test'], 'role' => 'viewer']],
        ] as [$method, $url, $data]) {
            $this->assertSame(403, $this->json($method, $url, $data)->status(), "$method $url");
        }
    }

    public function test_page_threads_the_server_marks_the_text(): void
    {
        $text = fn (string $t, array $marks = []) => ['type' => 'text', 'text' => $t] + ($marks ? ['marks' => array_map(fn ($m) => is_array($m) ? $m : ['type' => $m], $marks)] : []);
        $para = fn (array ...$nodes) => ['type' => 'paragraph', 'content' => $nodes];
        $page = $this->team->pages()->create(['creator_id' => $this->me->id, 'title' => 'Notes', 'content' => ['type' => 'doc', 'content' => [
            $para($text('Đọc '), $text('kỹ 😀', ['bold']), $text('nhé')), ['type' => 'codeBlock', 'content' => [$text('x=1')]],
        ]]]);
        $version = $page->fresh()->version;
        $post = fn (array $mark, string $thread = 't1') => $this->postJson("/pages/$page->id/comments", ['body' => '<p>Why?</p>', 'thread' => $thread, 'quote' => 'q', 'mark' => $mark]);

        $post(['from' => 2, 'to' => 6, 'text' => 'khác'])->assertStatus(409);
        $post(['from' => 90, 'to' => 95, 'text' => 'x'])->assertStatus(409);
        $post(['from' => 3, 'to' => 3, 'text' => 'x'])->assertUnprocessable();
        $this->assertDatabaseCount('comments', 0);

        $post(['from' => 3, 'to' => 6, 'text' => ' kỹ'])->assertCreated(); // đếm ký tự, emoji là một; khoảng trắng đầu bị middleware cắt
        $mark = ['type' => 'comment', 'attrs' => ['thread' => 't1']];
        $this->assertEquals([
            $para($text('Đọc'), $text(' ', [$mark]), $text('kỹ', ['bold', $mark]), $text(' 😀', ['bold']), $text('nhé')), ['type' => 'codeBlock', 'content' => [$text('x=1')]],
        ], $page->fresh()->content['content']);
        $this->assertNotSame($version, $page->fresh()->version);

        $post(['from' => 10, 'to' => 14, 'text' => 'éx=1'], 't2')->assertCreated(); // chữ mã không mang dấu tô được
        $this->assertStringNotContainsString('t2', json_encode($page->fresh()->content['content'][1]));
        $this->postJson("/pages/$page->id/comments", ['body' => 'again', 'thread' => 't1'])->assertCreated();
        $post(['from' => 0, 'to' => 2, 'text' => 'Đọ'], 't1')->assertUnprocessable(); // luồng đã có: không tô thêm

        $this->team->members()->where('user_id', $this->other->id)->update(['role' => ProjectMember::VIEWER]);
        $post(['from' => 0, 'to' => 2, 'text' => 'Đọ'], 't3')->assertForbidden();
    }

    public function test_is_not_given_work(): void
    {
        $this->actingAs($this->me)->patchJson("/tasks/{$this->work->id}", ['assignee_id' => $this->other->id])->assertUnprocessable();

        $this->team->members()->where('user_id', $this->other->id)->update(['role' => ProjectMember::EDITOR]);
        $this->patchJson("/tasks/{$this->work->id}", ['assignee_id' => $this->other->id])->assertOk();
        $this->patchJson("/projects/{$this->team->id}/members/{$this->other->id}", ['role' => 'commenter'])->assertNoContent();
        $this->assertNull($this->work->fresh()->assignee_id);
        $this->assertSame('commenter', $this->team->fresh()->roleOf($this->other));

        // chuyển việc tới dự án mà người phụ trách chỉ là Commenter: về người chuyển
        $from = $this->project($this->me, 'From', $this->other);
        $job = $this->task('Job', ['project_id' => $from->id, 'assignee_id' => $this->other->id]);
        $this->patchJson("/tasks/$job->id", ['project_id' => $this->team->id])->assertOk();
        $this->assertSame($this->me->id, $job->fresh()->assignee_id);
    }

    public function test_invitations_links_and_mcp(): void
    {
        $new = User::factory()->create();
        $this->actingAs($this->me)->postJson("/projects/{$this->team->id}/invitations", ['emails' => [$new->email, 'a@example.edu'], 'role' => 'commenter'])->assertOk();
        $this->assertSame('commenter', $this->team->fresh()->roleOf($new));
        $this->actingAs($new)->get('/inbox')->assertSee('as a Commenter');
        $link = $this->actingAs($this->me)->postJson("/projects/{$this->team->id}/invite-link", ['role' => 'commenter', 'action' => 'on'])->assertOk()->json('url');
        $this->actingAs($joiner = User::factory()->create())->get($link)->assertSee('Commenters can read everything');
        $this->post($link)->assertRedirect();
        $this->assertSame('commenter', $this->team->fresh()->roleOf($joiner));

        $this->mcp('add_comment', ['task_id' => $this->work->id, 'text' => 'From MCP'], $this->other)->assertOk();
        $this->mcp('update_tasks', ['tasks' => [['task_id' => $this->work->id, 'title' => 'x']]], $this->other);
        $this->assertSame('Report', $this->work->fresh()->title);
    }
}
