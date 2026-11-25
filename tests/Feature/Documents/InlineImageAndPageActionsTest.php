<?php

namespace Tests\Feature\Documents;

use App\Models\Attachment;
use App\Models\Page;
use App\Models\Project;
use App\Models\ProjectMember;
use App\Models\Task;
use App\Models\User;
use App\Services\ProjectService;
use App\Services\TaskPresenter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Đợt 23 bổ sung: ảnh chèn vào văn bản không là tệp đính kèm (như Asana), Duplicate page, Width options. */
class InlineImageAndPageActionsTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private User $viewer;

    private Project $project;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake();
        [$this->owner, $this->viewer] = User::factory()->count(2)->create()->all();
        $this->project = app(ProjectService::class)->create($this->owner, 'Demo');
        $this->project->members()->create(['user_id' => $this->viewer->id, 'role' => ProjectMember::VIEWER]);
    }

    public function test_an_inline_image_is_not_listed_as_an_attachment(): void
    {
        $task = $this->project->tasks()->create(['creator_id' => $this->owner->id, 'title' => 'Report', 'status' => Task::TODO]);
        $img = $this->actingAs($this->owner)->post("/tasks/{$task->id}/attachments", ['file' => UploadedFile::fake()->create('shot.png', 5, 'image/png'), 'inline' => 1])
            ->assertCreated()->assertJsonPath('attachment.inline', true)->json('attachment');
        // inline chỉ dành cho ảnh: tệp khác vẫn là tệp đính kèm
        $this->post("/tasks/{$task->id}/attachments", ['file' => UploadedFile::fake()->create('notes.pdf', 5, 'application/pdf'), 'inline' => 1])
            ->assertCreated()->assertJsonPath('attachment.inline', false);

        $files = app(TaskPresenter::class)->present($task->fresh(), $this->owner)['files'];
        $this->assertSame(['notes.pdf'], array_column($files, 'name'));
        $this->get($img['url'])->assertOk(); // ảnh vẫn mở được qua quyền của việc
    }

    public function test_duplicate_page_copies_content_and_its_images(): void
    {
        $page = $this->project->pages()->create(['creator_id' => $this->owner->id, 'title' => 'Plan', 'content' => ['type' => 'doc', 'content' => [['type' => 'paragraph']]]]);
        $img = $this->actingAs($this->owner)->post("/pages/{$page->id}/attachments", ['file' => UploadedFile::fake()->create('a.png', 5, 'image/png'), 'inline' => 1])->json('attachment');
        $page->update(['content' => ['type' => 'doc', 'content' => [['type' => 'image', 'attrs' => ['src' => $img['url'], 'width' => 200]], ['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => 'Hi']]]]]]);
        $this->patch("/pages/{$page->id}", ['wide' => true])->assertOk()->assertJsonPath('page.wide', true);
        $this->assertSame([], $this->getJson("/pages/{$page->id}")->json('page.files'));

        $copy = $this->postJson("/pages/{$page->id}/duplicate", ['title' => 'Duplicate of Plan'])->assertCreated()->json('page');
        $this->assertSame('Duplicate of Plan', $copy['title']);
        $this->assertTrue($copy['wide']);
        $src = $copy['content']['content'][0]['attrs']['src'];
        $this->assertNotSame($img['url'], $src); // ảnh chép thành tệp riêng của bản sao
        $new = Attachment::findOrFail((int) basename($src));
        $this->assertTrue($new->inline);
        $this->assertSame(Page::class, $new->attachable::class);
        $this->assertSame($copy['id'], $new->attachable_id);
        Storage::assertExists($new->path);

        $empty = $this->postJson("/pages/{$page->id}/duplicate", ['title' => 'Blank copy', 'content' => false])->json('page');
        $this->assertSame([['type' => 'paragraph']], $empty['content']['content']);
    }

    /** S5: nội dung page tối đa 1 MB khi tạo và khi sửa */
    public function test_page_content_is_capped_at_one_megabyte(): void
    {
        $page = $this->project->pages()->create(['creator_id' => $this->owner->id, 'title' => 'Plan']);
        $big = ['type' => 'doc', 'content' => [['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => str_repeat('a', 1048576)]]]]];
        $this->actingAs($this->owner)->patchJson("/pages/{$page->id}", ['content' => $big])->assertUnprocessable()->assertJsonValidationErrors('content');
        $this->postJson('/pages', ['project_id' => $this->project->id, 'content' => $big])->assertUnprocessable()->assertJsonValidationErrors('content');
        $big['content'][0]['content'][0]['text'] = str_repeat('a', 1000000);
        $this->patchJson("/pages/{$page->id}", ['content' => $big])->assertOk();
    }

    /** Khoảng trắng ở mép một đoạn chữ (trước chữ đậm, link, bình luận) là nội dung: không bị TrimStrings cắt */
    public function test_page_content_keeps_spaces_at_text_edges(): void
    {
        $page = $this->project->pages()->create(['creator_id' => $this->owner->id, 'title' => 'Plan']);
        $doc = ['type' => 'doc', 'content' => [['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => 'intro '], ['type' => 'text', 'text' => 'bold', 'marks' => [['type' => 'bold']]]]]]];
        $this->actingAs($this->owner)->patchJson("/pages/{$page->id}", ['content' => $doc, 'title' => ' Plan '])->assertOk()
            ->assertJsonPath('page.content.content.0.content.0.text', 'intro ');
        $this->assertSame('Plan', $page->fresh()->title); // tiêu đề vẫn được cắt (DocumentService)
    }

    public function test_viewer_cannot_duplicate_or_resize_a_project_page(): void
    {
        $page = $this->project->pages()->create(['creator_id' => $this->owner->id, 'title' => 'Plan']);
        $this->actingAs($this->viewer)->postJson("/pages/{$page->id}/duplicate", ['title' => 'x'])->assertForbidden();
        $this->patchJson("/pages/{$page->id}", ['wide' => true])->assertForbidden();
    }
}
