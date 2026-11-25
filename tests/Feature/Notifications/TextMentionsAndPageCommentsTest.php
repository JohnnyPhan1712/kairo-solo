<?php

namespace Tests\Feature\Notifications;

use App\Models\Page;
use App\Models\Project;
use App\Models\ProjectMember;
use App\Models\Task;
use App\Models\User;
use App\Services\DigestService;
use App\Services\ProjectService;
use Carbon\Carbon;

/**
 * Đợt 24: @mention trong mô tả việc và page (chỉ báo người mới được nhắc), bình luận HTML (lọc), bình luận gắn chữ của
 * page dự án (luồng, Resolve, quyền) và dòng trong email gom "mentioned you".
 */
class TextMentionsAndPageCommentsTest extends NotificationTestCase
{
    private User $owner;

    private User $editor;

    private User $viewer;

    private Project $project;

    protected function setUp(): void
    {
        parent::setUp();
        [$this->owner, $this->editor, $this->viewer] = array_map(fn () => $this->person(), range(1, 3));
        $this->project = app(ProjectService::class)->create($this->owner, 'Team');
        $this->project->members()->create(['user_id' => $this->editor->id, 'role' => ProjectMember::EDITOR]);
        $this->project->members()->create(['user_id' => $this->viewer->id, 'role' => ProjectMember::VIEWER]);
    }

    private function lines(User $user): array
    {
        return app(DigestService::class)->mentionLines($user, Carbon::now()->subDay());
    }

    public function test_a_mention_in_a_description_is_logged_once_for_members_only(): void
    {
        $task = Task::create(['creator_id' => $this->owner->id, 'project_id' => $this->project->id, 'title' => 'Essay', 'status' => Task::TODO]);
        $outsider = $this->person();
        $html = fn (...$ids) => '<p>Hi '.implode(' ', array_map(fn ($id) => '<span data-mention="'.$id.'">@x</span>', $ids)).'</p>';

        $this->actingAs($this->owner)->patchJson("/tasks/{$task->id}", ['description' => $html($this->editor->id, $outsider->id, $this->owner->id)])->assertOk();
        $this->assertStringContainsString('data-mention="'.$this->editor->id.'"', $task->fresh()->description); // còn sau khi lọc
        $this->patchJson("/tasks/{$task->id}", ['description' => $html($this->editor->id).'<p>more</p>'])->assertOk(); // nhắc lại: không ghi nữa

        $this->assertSame(1, \DB::table('mention_logs')->count());
        $this->assertSame([$this->owner->name.' mentioned you in "Essay"'], $this->lines($this->editor));
        $this->assertSame([], $this->lines($outsider));
    }

    public function test_a_mention_in_a_page_is_logged(): void
    {
        $page = $this->project->pages()->create(['creator_id' => $this->owner->id, 'title' => 'Minutes', 'content' => ['type' => 'doc', 'content' => [['type' => 'paragraph']]]]);
        $doc = ['type' => 'doc', 'content' => [['type' => 'paragraph', 'content' => [['type' => 'mention', 'attrs' => ['id' => (string) $this->editor->id, 'label' => 'E']]]]]];
        $this->actingAs($this->owner)->patchJson("/pages/{$page->id}", ['content' => $doc])->assertOk();

        $this->assertSame([$this->owner->name.' mentioned you in the page "Minutes"'], $this->lines($this->editor));
    }

    public function test_comment_html_is_cleaned_and_plain_comments_stay(): void
    {
        $task = Task::create(['creator_id' => $this->owner->id, 'project_id' => $this->project->id, 'title' => 'Essay', 'status' => Task::TODO]);
        $body = $this->actingAs($this->owner)->postJson("/tasks/{$task->id}/comments", ['body' => '<p onclick="x()">Look <strong>here</strong><script>bad()</script></p>'])->assertCreated()->json('body');
        $this->assertSame('<p>Look <strong>here</strong></p>', $body);
        $this->assertSame('a < b', $this->postJson("/tasks/{$task->id}/comments", ['body' => 'a < b'])->json('body'));
    }

    public function test_page_comments_live_in_threads_and_can_be_resolved(): void
    {
        $page = $this->project->pages()->create(['creator_id' => $this->owner->id, 'title' => 'Draft']);
        $first = $this->actingAs($this->editor)->postJson("/pages/{$page->id}/comments", ['body' => '<p>Rephrase</p>', 'thread' => 't-1', 'quote' => 'intro sentence', 'mentions' => [$this->owner->id]])
            ->assertCreated()->assertJsonPath('quote', 'intro sentence')->assertJsonPath('thread', 't-1');
        $this->actingAs($this->owner)->postJson("/pages/{$page->id}/comments", ['body' => 'Done', 'thread' => 't-1', 'quote' => 'ignored'])->assertCreated()->assertJsonPath('quote', null);

        $this->postJson("/pages/{$page->id}/threads/t-1/resolve", ['resolved' => true])->assertOk();
        $list = $this->getJson("/pages/{$page->id}/comments")->assertOk()->json();
        $this->assertCount(2, $list);
        $this->assertTrue($list[0]['resolved'] && $list[1]['resolved']);

        // người tạo page được báo, người được nhắc thấy chữ "mentioned you"
        $this->assertSame([$this->editor->name.' mentioned you in a comment on the page "Draft": Rephrase'], $this->lines($this->owner));
        $this->assertSame([$this->owner->name.' commented on the page "Draft": Done'], $this->lines($this->editor)); // đã viết trong luồng

        // Chỉ xem đọc được, không viết; page cá nhân không có bình luận
        $this->actingAs($this->viewer)->getJson("/pages/{$page->id}/comments")->assertOk();
        $this->postJson("/pages/{$page->id}/comments", ['body' => 'x', 'thread' => 't-2'])->assertForbidden();
        $this->postJson("/pages/{$page->id}/threads/t-1/resolve")->assertForbidden();
        $mine = Page::create(['user_id' => $this->owner->id, 'creator_id' => $this->owner->id, 'title' => 'Mine']);
        $this->actingAs($this->owner)->postJson("/pages/{$mine->id}/comments", ['body' => 'x', 'thread' => 't-3'])->assertForbidden();
    }
}
