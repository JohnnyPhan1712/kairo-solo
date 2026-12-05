<?php

namespace Tests\Feature\Mcp;

use App\Models\Attachment;
use App\Models\Page;
use App\Models\ProjectMember;
use App\Models\View;
use App\Services\DocumentService;
use Illuminate\Support\Facades\Storage;

/** Giai đoạn 2b bước 5–6: page qua Markdown, bản mới thay bản cũ, xóa page chuyển link. */
class PageToolsTest extends McpTestCase
{
    public function test_create_read_and_append_pages(): void
    {
        $made = $this->data($this->mcp('create_page', ['title' => 'Notes', 'markdown' => "# Plan\n\n- [ ] ship\n\nPrice $5 and $10."]));
        $page = Page::find($made['page']['id']);
        $this->assertSame($this->me->id, $page->user_id);
        $this->assertStringContainsString("Plan\nship", $page->content_text);

        $read = $this->data($this->mcp('get_page', ['page_id' => $page->id]), 'page');
        $this->assertStringContainsString("# Plan\n\n- [ ] ship", $read['markdown']);
        $this->assertStringContainsString('\$5 and \$10', $read['markdown']); // không thành công thức

        $updated = $this->data($this->mcp('update_page', ['page_id' => $page->id, 'append_markdown' => '## Later']));
        $this->assertSame('heading', last($page->fresh()->content['content'])['type']);

        // Undo lô update_page của MCP vẫn khôi phục nội dung cũ chính xác
        $this->data($this->mcp('undo', ['batch_id' => $updated['batch_id']]));
        $this->assertStringNotContainsString('Later', $page->fresh()->content_text);
        $this->data($this->mcp('update_page', ['page_id' => $page->id, 'append_markdown' => '## Later']));
        $this->assertSame('heading', last($page->fresh()->content['content'])['type']);

        app(DocumentService::class)->editing($page, $this->other); // người khác đang mở (giả lập; page của mình nên chỉ thử khóa)
        $this->mcp('update_page', ['page_id' => $page->id, 'append_markdown' => 'x'])->assertHasErrors(['is editing this page now']);
        $this->data($this->mcp('update_page', ['page_id' => $page->id, 'title' => 'Renamed'])); // đổi tên vẫn được

        $this->mcp('get_page', ['page_id' => $page->id], $this->other)->assertHasErrors(['Page not found.']);
    }

    public function test_viewer_cannot_create_or_delete_pages(): void
    {
        $team = $this->project($this->other, 'Team', $this->me, ProjectMember::VIEWER);
        $page = app(DocumentService::class)->createPage($team, $this->other, ['title' => 'Spec']);

        $this->mcp('create_page', ['project_id' => $team->id, 'markdown' => 'x'])->assertHasErrors(['You cannot add pages there.']);
        $this->mcp('delete_page', ['page_id' => $page->id])->assertHasErrors(['You cannot delete this page.']);
        $this->assertNotNull($this->data($this->mcp('get_page', ['page_id' => $page->id]), 'page.markdown'));
    }

    public function test_new_version_replaces_old_page_and_moves_links(): void
    {
        Storage::fake();
        $docs = app(DocumentService::class);
        $team = $this->project($this->me, 'Team', $this->other);
        $old = $docs->createPage($team, $this->me, ['title' => 'Spec', 'icon' => 'book']);
        $old->update(['category' => null]);
        Storage::put('attachments/a.png', 'png');
        $img = $old->attachments()->create(['creator_id' => $this->me->id, 'kind' => 'file', 'inline' => true, 'name' => 'a.png', 'path' => 'attachments/a.png']);
        $task = $this->task('Uses spec', ['project_id' => $team->id]);
        $link = $docs->attachPage($task, $this->me, $old);
        $tab = View::create(['project_id' => $team->id, 'name' => 'Spec', 'type' => 'page', 'config' => ['page' => $old->id], 'position' => 9]);

        $made = $this->data($this->mcp('create_page', ['based_on' => $old->id, 'markdown' => "New text\n\n![a](/attachments/{$img->id})"]));
        $new = Page::find($made['page']['id']);
        $this->assertSame([$team->id, 'book'], [$new->project_id, $new->icon]);
        $this->assertStringStartsWith('Spec (updated ', $new->title);
        $this->assertStringNotContainsString("/attachments/{$img->id}\"", json_encode($new->content)); // ảnh đã chép thành tệp của page mới
        $this->assertSame(1, $new->attachments()->where('inline', true)->count());

        $mine = $docs->createPage($this->me, $this->me, ['title' => 'Elsewhere']);
        $sibling = $docs->createPage($team, $this->me, ['title' => 'Same place, not a new version']);
        $this->mcp('delete_page', ['page_id' => $old->id, 'replaced_by' => $mine->id])->assertHasErrors(['must be the new version']);
        $this->mcp('delete_page', ['page_id' => $old->id, 'replaced_by' => $sibling->id])->assertHasErrors(['must be the new version']);

        $deleted = $this->data($this->mcp('delete_page', ['page_id' => $old->id, 'replaced_by' => $new->id]));
        $this->assertSoftDeleted($old);
        $this->assertSame(DocumentService::pageLink($new), $link->fresh()->url);
        $this->assertSame($new->id, $tab->fresh()->config['page']);
        $this->assertTrue($this->other->can('view', $new)); // thành viên dự án xem được như trước

        $this->data($this->mcp('undo', ['batch_id' => $deleted['batch_id']]));
        $this->assertNotSoftDeleted($old);
        $this->assertSame(DocumentService::pageLink($old), $link->fresh()->url);
    }

    public function test_attachments_show_page_links(): void
    {
        $team = $this->project($this->me, 'Team');
        $page = app(DocumentService::class)->createPage($team, $this->me, ['title' => 'Spec']);
        $task = $this->task('T', ['project_id' => $team->id]);
        app(DocumentService::class)->attachPage($task, $this->me, $page);

        $rows = $this->data($this->mcp('get_attachments', ['task_id' => $task->id]), 'attachments');
        $this->assertSame($page->id, $rows[0]['page_id']);
        $this->assertSame(1, Attachment::count());
    }
}
