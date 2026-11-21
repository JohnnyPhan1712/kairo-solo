<?php

namespace Tests\Feature\Documents;

use App\Models\Page;
use App\Models\Project;
use App\Models\ProjectMember;
use App\Models\Task;
use App\Models\User;
use App\Services\ProjectService;
use App\Services\TaskService;
use App\Support\Html;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Đợt 13, 14: mô tả HTML của editor (lọc ở máy chủ), gắn Page thành liên kết, số bình luận trên thẻ Board. */
class DescriptionAndPageLinkTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;
    private User $editor;
    private User $outsider;
    private Project $project;

    protected function setUp(): void
    {
        parent::setUp();
        [$this->owner, $this->editor, $this->outsider] = User::factory()->count(3)->create()->all();
        $this->project = app(ProjectService::class)->create($this->owner, 'Demo');
        $this->project->members()->create(['user_id' => $this->editor->id, 'role' => ProjectMember::EDITOR]);
    }

    private function task(): Task
    {
        return $this->project->tasks()->create(['creator_id' => $this->editor->id, 'title' => 'Write report', 'status' => Task::TODO]);
    }

    public function test_html_is_cleaned_and_plain_text_is_kept(): void
    {
        $dirty = '<p onclick="x()">Hi <strong>there</strong><script>alert(1)</script></p><a href="javascript:alert(1)">bad</a>'
            .'<p><a href="https://example.com" target="_blank">ok</a> <img src="x" onerror="y()"><img src="/attachments/3" alt="a"><img src="https://track.test/p.gif"><input value="typed"></p>'
            .'<p><img src="/attachments/4" width="320"><img src="/attachments/5" width="100%;x"></p>'
            .'<ul data-type="taskList"><li data-type="taskItem" data-checked="true"><label><input type="checkbox" checked><span></span></label><div><p>Đã xong</p></div></li></ul>'
            .'<iframe src="https://evil.test"></iframe><style>p{}</style><!-- c -->';
        $clean = Html::clean($dirty);

        foreach (['onclick', 'script', 'alert', 'javascript:', 'onerror', 'iframe', 'style', 'target=', '<!--', 'src="x"', 'track.test', 'typed', '100%'] as $bad) {
            $this->assertStringNotContainsString($bad, $clean, $bad);
        }
        foreach (['<p>Hi <strong>there</strong></p>', '<a href="https://example.com">ok</a>', '<img src="/attachments/3" alt="a">', 'data-checked="true"', 'type="checkbox"', 'Đã xong', '<img src="/attachments/4" width="320">', '<img src="/attachments/5">'] as $good) {
            $this->assertStringContainsString($good, $clean, $good);
        }

        $this->assertNull(Html::description('  '));
        $this->assertSame("a < b\nline 2", Html::description("a < b\nline 2")); // chữ thường (email, .ics) giữ nguyên
        $this->assertSame("Title\nOne & two\nItem", Html::plain('<h2>Title</h2><p>One &amp; two</p><ul><li><p>Item</p></li></ul>'));
        $this->assertSame('plain <b>', Html::plain('plain <b>'));
    }

    /** S4: nội dung không bắt đầu bằng thẻ khối mà có dạng thẻ thì lưu thành đoạn văn đã thoát ký tự, x-html cũng không chạy được. */
    /** 2026-11-22: công thức giữ loại và mã LaTeX (thoát ký tự), bỏ thuộc tính lạ; chữ thuần và tìm kiếm page lấy mã LaTeX. */
    public function test_equations_survive_cleaning_and_show_as_latex_in_plain_text(): void
    {
        $dirty = '<div data-type="block-math" data-latex="\int_0^1 x"></div><p>a <span data-type="inline-math" data-latex="x &lt; 1" onclick="x()"></span></p>'
            .'<span data-type="evil" data-latex="y">z</span>';
        $clean = Html::safe($dirty); // bắt đầu bằng khối công thức (div) vẫn là HTML
        $this->assertStringContainsString('<div data-type="block-math" data-latex="\int_0^1 x"></div>', $clean);
        $this->assertStringContainsString('<span data-type="inline-math" data-latex="x &lt; 1"></span>', $clean);
        $this->assertStringNotContainsString('onclick', $clean);
        $this->assertStringNotContainsString('evil', $clean);
        $this->assertSame("\$\\int_0^1 x\$\na \$x < 1\$\nz", Html::plain($clean));
        $this->assertStringContainsString('E=mc^2', Page::extractText(['type' => 'doc', 'content' => [['type' => 'blockMath', 'attrs' => ['latex' => 'E=mc^2']]]]));
    }

    public function test_tag_like_plain_text_is_stored_escaped(): void
    {
        $task = $this->task();
        $bad = 'hi <img src=x onerror=alert(1)>';
        $body = $this->actingAs($this->editor)->postJson("/tasks/{$task->id}/comments", ['body' => $bad])->assertCreated()->json('body');
        $this->assertSame('<p>hi &lt;img src=x onerror=alert(1)&gt;</p>', $body);
        $this->assertSame($bad, Html::plain($body));

        $this->patchJson("/tasks/{$task->id}", ['description' => "x\n<svg onload=y()>"])->assertOk()
            ->assertJsonPath('description', '<p>x</p><p>&lt;svg onload=y()&gt;</p>');
        $this->assertSame('a < b & c', Html::description('a < b & c')); // không có dạng thẻ thì giữ nguyên
    }

    public function test_description_saved_through_patch_is_cleaned(): void
    {
        $task = $this->task();
        $this->actingAs($this->editor)->patchJson("/tasks/{$task->id}", ['description' => '<p>Do <em>this</em><script>x</script></p>'])->assertOk()
            ->assertJsonPath('description', '<p>Do <em>this</em></p>');
        $this->patchJson("/tasks/{$task->id}", ['description' => 'Old plain text'])->assertOk()->assertJsonPath('description', 'Old plain text');
        $this->patchJson("/tasks/{$task->id}", ['description' => ''])->assertOk()->assertJsonPath('description', null);

        $made = app(TaskService::class)->create($this->editor, ['title' => 'New', 'description' => '<p onclick="z()">Body</p>']);
        $this->assertSame('<p>Body</p>', $made->description);

        // Mọi đường ghi (email, CSV, .ics ghi thẳng model) cũng qua bộ lọc của Task
        $raw = Task::create(['creator_id' => $this->editor->id, 'assignee_id' => $this->editor->id, 'title' => 'Mail', 'status' => Task::TODO, 'source' => 'email', 'description' => '<p>Hi<script>x()</script></p>']);
        $this->assertSame('<p>Hi</p>', $raw->fresh()->description);

        // Convert thêm thông tin sự kiện vào mô tả HTML thành đoạn văn đã thoát ký tự
        $ts = app(TaskService::class);
        $event = new \App\Models\CalendarEvent(['location' => 'Room <B1>']);
        $this->assertSame('<p>Do</p><p>Location: Room &lt;B1&gt;</p>', $ts->withEventDetails('<p>Do</p>', $event));
        $this->assertSame("Do\n\nLocation: Room <B1>", $ts->withEventDetails('Do', $event));
        $this->assertSame('<p>Do</p><p>Location: Room &lt;B1&gt;</p>', $ts->withEventDetails('<p>Do</p><p>Location: Room &lt;B1&gt;</p>', $event)); // không thêm lần hai

        // Đợt 15: link lấy từ URL, không có thì link đầu tiên trong mô tả; mô tả chữ thường đổi sang HTML để link bấm được
        $withUrl = new \App\Models\CalendarEvent(['url' => 'https://courses.uit.edu.vn/mod/assign/view.php?id=1']);
        $html = '<p>Do</p><p>Link: <a href="https://courses.uit.edu.vn/mod/assign/view.php?id=1">https://courses.uit.edu.vn/mod/assign/view.php?id=1</a></p>';
        $this->assertSame($html, $ts->withEventDetails('Do', $withUrl));
        $this->assertSame($html, Task::create(['creator_id' => $this->editor->id, 'title' => 'L', 'status' => Task::TODO, 'description' => $html])->fresh()->description); // qua bộ lọc vẫn giữ link
        $inText = new \App\Models\CalendarEvent(['url' => 'javascript:x()', 'description' => 'Read https://learning.sap.com/a. Then submit']);
        $this->assertSame('https://learning.sap.com/a', $inText->link());
        $this->assertNull((new \App\Models\CalendarEvent(['description' => 'No link']))->link());
    }

    public function test_attach_a_page_to_a_task_as_a_link(): void
    {
        $task = $this->task();
        $projectPage = $this->project->pages()->create(['creator_id' => $this->owner->id, 'title' => 'Brief', 'content' => ['type' => 'doc']]);
        $mine = $this->editor->pages()->create(['creator_id' => $this->editor->id, 'title' => 'My notes', 'content' => ['type' => 'doc']]);
        $theirs = $this->outsider->pages()->create(['creator_id' => $this->outsider->id, 'title' => 'Secret', 'content' => ['type' => 'doc']]);

        $this->actingAs($this->editor)->postJson("/tasks/{$task->id}/attachments", ['page_id' => $projectPage->id])->assertCreated()
            ->assertJsonPath('attachment.kind', 'link')->assertJsonPath('attachment.name', 'Brief')
            ->assertJsonPath('attachment.url', "/pages/{$projectPage->id}/view");
        $this->postJson("/tasks/{$task->id}/attachments", ['page_id' => $mine->id])->assertCreated()
            ->assertJsonPath('attachment.url', "/pages/{$mine->id}/view");
        $this->postJson("/tasks/{$task->id}/attachments", ['page_id' => $theirs->id])->assertForbidden(); // không xem được

        // Không để Page lọt khỏi phạm vi: Page dự án khác, hoặc Page cá nhân của người khác dù đã được chia sẻ cho mình
        $other = app(ProjectService::class)->create($this->editor, 'Other');
        $otherPage = $other->pages()->create(['creator_id' => $this->editor->id, 'title' => 'Other brief', 'content' => ['type' => 'doc']]);
        $this->postJson("/tasks/{$task->id}/attachments", ['page_id' => $otherPage->id])->assertForbidden();
        $this->actingAs($this->owner)->postJson("/tasks/{$task->id}/attachments", ['page_id' => $mine->id])->assertForbidden();
        $this->actingAs($this->editor);
        $this->assertSame(2, $task->attachments()->count());
        $this->assertSame('My notes', Page::find($mine->id)->title); // Page vẫn thuộc chủ cũ, không bị chép
        $this->assertSame($this->editor->id, Page::find($mine->id)->user_id);
    }

    public function test_project_documents_add_page_takes_only_my_personal_pages(): void
    {
        $mine = $this->editor->pages()->create(['creator_id' => $this->editor->id, 'title' => 'My notes', 'content' => ['type' => 'doc']]);
        $projectPage = $this->project->pages()->create(['creator_id' => $this->owner->id, 'title' => 'Brief', 'content' => ['type' => 'doc']]);

        $this->actingAs($this->editor)->postJson('/documents', ['project_id' => $this->project->id, 'page_id' => $mine->id])->assertCreated()
            ->assertJsonPath('attachment.url', "/pages/{$mine->id}/view");
        $this->postJson('/documents', ['project_id' => $this->project->id, 'page_id' => $projectPage->id])->assertForbidden();
        $this->assertSame(1, $this->project->attachments()->count());
        $this->assertNull($mine->fresh()->project_id);
    }

    /** Gắn là chia sẻ: ai xem được việc hoặc dự án có gắn Page thì đọc được Page (chỉ đọc); chủ Page về chỗ soạn. */
    public function test_an_attached_page_is_shared_read_only(): void
    {
        $task = $this->task();
        $mine = $this->editor->pages()->create(['creator_id' => $this->editor->id, 'title' => 'My notes', 'content' => ['type' => 'doc']]);
        $this->actingAs($this->owner)->get("/pages/{$mine->id}/view")->assertForbidden(); // chưa gắn: chưa chia sẻ

        $this->actingAs($this->editor)->postJson("/tasks/{$task->id}/attachments", ['page_id' => $mine->id])->assertCreated();
        $this->get("/pages/{$mine->id}/view")->assertRedirect("/my-tasks?view=documents&page={$mine->id}");
        $this->actingAs($this->owner)->get("/pages/{$mine->id}/view")->assertOk()->assertSee('Read only')->assertSee('My notes');
        $this->getJson("/pages/{$mine->id}")->assertOk();
        $this->patchJson("/pages/{$mine->id}", ['title' => 'Hacked'])->assertForbidden(); // chỉ đọc
        $this->actingAs($this->outsider)->get("/pages/{$mine->id}/view")->assertForbidden();

        // Documents của dự án: thành viên dự án đọc được
        $other = $this->editor->pages()->create(['creator_id' => $this->editor->id, 'title' => 'Plan', 'content' => ['type' => 'doc']]);
        $this->actingAs($this->editor)->postJson('/documents', ['project_id' => $this->project->id, 'page_id' => $other->id])->assertCreated();
        $this->actingAs($this->owner)->get("/pages/{$other->id}/view")->assertOk();
    }

    public function test_task_data_has_its_comment_count(): void
    {
        $task = $this->task();
        $task->comments()->createMany([['author_id' => $this->editor->id, 'body' => 'a'], ['author_id' => $this->owner->id, 'body' => 'b']]);
        $this->actingAs($this->editor)->getJson("/tasks/{$task->id}")->assertOk()->assertJsonPath('comments_count', 2);
    }
}
