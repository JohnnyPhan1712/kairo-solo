<?php

namespace Tests\Feature;

use App\Models\Attachment;
use App\Models\AuditLog;
use App\Models\Page;
use App\Models\PageVersion;
use App\Models\Project;
use App\Models\ProjectMember;
use App\Models\Task;
use App\Models\User;
use App\Services\AuditService;
use App\Services\DocumentService;
use App\Services\MyTasksService;
use App\Services\PageVersionService;
use App\Services\ProjectService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Tài liệu, tệp đính kèm và Page (UC10.01, UC10.02, UC15.02; BR10.01, BR15.07, BR10.02). */
class DocumentTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private User $editor;

    private User $viewer;

    private User $outsider;

    private Project $project;

    private AuditService $audit;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->audit = app(AuditService::class);
        [$this->owner, $this->editor, $this->viewer, $this->outsider] = User::factory()->count(4)->create()->all();
        $this->project = app(ProjectService::class)->create($this->owner, 'Demo');
        $this->project->members()->createMany([
            ['user_id' => $this->editor->id, 'role' => ProjectMember::EDITOR],
            ['user_id' => $this->viewer->id, 'role' => ProjectMember::VIEWER],
        ]);
    }

    private function task(array $attrs = []): Task
    {
        return $this->project->tasks()->create($attrs + ['creator_id' => $this->editor->id, 'title' => 'Write report', 'status' => Task::TODO]);
    }

    public function test_upload_file_and_add_link_to_task_project_and_personal_documents(): void
    {
        $this->actingAs($this->editor);
        $task = $this->task();

        // Tải PDF vào việc
        $pdf = UploadedFile::fake()->create('spec.pdf', 120, 'application/pdf');
        $res = $this->postJson("/tasks/{$task->id}/attachments", ['file' => $pdf])->assertCreated();
        $attId = $res->json('attachment.id');
        $att = Attachment::findOrFail($attId);
        Storage::assertExists($att->path);

        // Tải tệp ZIP vào dự án và liên kết vào My files
        $zip = UploadedFile::fake()->create('archive.zip', 200, 'application/zip');
        $projAtt = $this->postJson('/documents', ['project_id' => $this->project->id, 'file' => $zip])->assertCreated()->json('attachment.id');
        $linkId = $this->postJson('/documents', ['url' => 'https://laravel.com/docs', 'name' => 'Laravel Docs'])
            ->assertCreated()->assertJsonPath('attachment.kind', 'link')->json('attachment.id');

        // Xem/tải tệp qua route kiểm quyền (BR10.01)
        $this->actingAs($this->viewer)->get("/attachments/$attId")
            ->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->actingAs($this->viewer)->get("/attachments/$projAtt")
            ->assertOk()->assertDownload('archive.zip');
        $this->actingAs($this->editor)->get("/attachments/$linkId")
            ->assertRedirect('https://laravel.com/docs');

        // Dữ liệu state của trang dự án và My tasks có đủ tệp
        $state = app(MyTasksService::class)->state($this->editor, $this->project);
        $this->assertCount(1, $state['tasks'][0]['files']);
        $this->assertCount(1, $state['projects'][0]['files']);
        $this->assertCount(1, $state['myFiles']);
    }

    public function test_rejects_oversized_files_executable_scripts_and_non_http_links(): void
    {
        $this->actingAs($this->editor);
        $task = $this->task();

        // Quá 100 MB
        $tooBig = UploadedFile::fake()->create('video.mp4', 102405, 'video/mp4');
        $this->postJson("/tasks/{$task->id}/attachments", ['file' => $tooBig])
            ->assertUnprocessable()->assertJsonValidationErrors('file');

        // Định dạng thực thi / kịch bản bị chặn (BR10.01)
        foreach (['shell.php', 'app.exe', 'script.js', 'page.html', 'xss.svg'] as $bad) {
            $file = UploadedFile::fake()->create($bad, 10);
            $this->postJson('/documents', ['file' => $file])
                ->assertUnprocessable()->assertJsonValidationErrors('file');
        }

        // Liên kết không phải http/https bị chặn
        $this->postJson('/documents', ['url' => 'javascript:alert(1)'])
            ->assertUnprocessable()->assertJsonValidationErrors('url');
    }

    public function test_type_comes_from_the_file_content_and_only_safe_types_open_in_the_browser(): void
    {
        $this->actingAs($this->editor);
        $write = fn (string $body) => tap(tempnam(sys_get_temp_dir(), 'kairo'), fn ($p) => file_put_contents($p, $body));

        // SVG có script đội tên .png và kiểu image/png do trình duyệt khai: nội dung là SVG nên bị chặn (BR10.01)
        $svg = new UploadedFile($write('<svg xmlns="http://www.w3.org/2000/svg"><script>alert(document.domain)</script></svg>'), 'cat.png', 'image/png', null, true);
        $this->postJson('/documents', ['file' => $svg])->assertUnprocessable()->assertJsonValidationErrors('file');
        $html = new UploadedFile($write('<!DOCTYPE html><html><body><script>alert(1)</script></body></html>'), 'notes.pdf', 'application/pdf', null, true);
        $this->postJson('/documents', ['file' => $html])->assertUnprocessable()->assertJsonValidationErrors('file');

        // Ảnh thật mở ngay trong trình duyệt, kiểu lấy theo nội dung chứ không theo kiểu trình duyệt khai
        $png = UploadedFile::fake()->image('board.png');
        $id = $this->postJson('/documents', ['file' => new UploadedFile($png->getPathname(), 'board.png', 'text/html', null, true)])
            ->assertCreated()->json('attachment.id');
        $this->assertSame('image/png', Attachment::find($id)->mime_type);
        $this->get("/attachments/$id")->assertOk()->assertHeader('Content-Type', 'image/png')->assertHeader('Content-Security-Policy', 'sandbox');

        // Bản ghi cũ lưu kiểu nguy hiểm vẫn chỉ được tải về, không mở trong trình duyệt
        Storage::put('attachments/old.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>');
        $old = $this->editor->attachments()->create(['creator_id' => $this->editor->id, 'kind' => 'file', 'name' => 'old.png',
            'path' => 'attachments/old.svg', 'mime_type' => 'image/svg+xml', 'size' => 80]);
        $this->get("/attachments/$old->id")->assertOk()->assertDownload('old.png')->assertHeader('Content-Security-Policy', 'sandbox');
    }

    public function test_renaming_a_file_rejects_slashes_so_downloads_keep_working(): void
    {
        $this->actingAs($this->editor);
        $id = $this->postJson('/documents', ['file' => UploadedFile::fake()->create('notes.pdf', 10, 'application/pdf')])->json('attachment.id');
        $this->patchJson("/attachments/$id", ['name' => 'Week 1/2 notes.pdf'])->assertJsonValidationErrors('name');
        $this->patchJson("/attachments/$id", ['name' => 'Week 1\\2 notes.pdf'])->assertJsonValidationErrors('name');
        $this->patchJson("/attachments/$id", ['name' => 'Week 1-2 notes.pdf'])->assertOk();
        $this->get("/attachments/$id")->assertOk();
    }

    public function test_permissions_for_viewer_outsider_and_archived_project(): void
    {
        $this->actingAs($this->editor);
        $page = $this->project->pages()->create(['creator_id' => $this->editor->id, 'title' => 'Notes']);
        $file = UploadedFile::fake()->create('notes.txt', 10, 'text/plain');
        $attId = $this->postJson("/pages/{$page->id}/attachments", ['file' => $file])->assertCreated()->json('attachment.id');

        // Viewer được xem nhưng không được thêm, sửa, xóa
        $this->actingAs($this->viewer);
        $this->getJson("/documents?project={$this->project->id}")->assertOk()->assertJsonCount(1, 'pages');
        $this->getJson("/pages/{$page->id}")->assertOk();
        $this->get("/attachments/$attId")->assertOk();
        $this->postJson('/pages', ['project_id' => $this->project->id, 'title' => 'New'])->assertForbidden();
        $this->patchJson("/pages/{$page->id}", ['title' => 'Hack'])->assertForbidden();
        $this->deleteJson("/pages/{$page->id}")->assertForbidden();
        $this->deleteJson("/attachments/$attId")->assertForbidden();

        // Người ngoài dự án bị chặn cả xem lẫn tải
        $this->actingAs($this->outsider);
        $this->getJson("/pages/{$page->id}")->assertForbidden();
        $this->get("/attachments/$attId")->assertForbidden();

        // Dự án đã lưu trữ chỉ đọc (BR03.04)
        $this->project->update(['archived_at' => now()]);
        $this->actingAs($this->owner);
        $this->postJson('/pages', ['project_id' => $this->project->id])->assertForbidden();
        $this->patchJson("/pages/{$page->id}", ['title' => 'Archived'])->assertForbidden();
    }

    public function test_delete_attachment_and_cascade_purge_trash_removes_disk_files(): void
    {
        $this->actingAs($this->editor);
        $task = $this->task();
        $attId = $this->postJson("/tasks/{$task->id}/attachments", [
            'file' => UploadedFile::fake()->create('doc.pdf', 50, 'application/pdf'),
        ])->assertCreated()->json('attachment.id');
        $att = Attachment::findOrFail($attId);

        // Xóa mềm giữ tệp trên đĩa và trả batch_id để Undo (BR10.01, UC15.01)
        $batch = $this->deleteJson("/tasks/{$task->id}/attachments/$attId")->assertOk()->json('batch_id');
        $this->assertSoftDeleted($att);
        Storage::assertExists($att->path);

        $this->postJson("/undo/$batch")->assertOk();
        $this->assertNotSoftDeleted($att);

        // Xóa dự án kéo theo page và tệp của page; dọn Trash sau 30 ngày xóa hẳn tệp trên đĩa (BR15.07)
        $page = $this->project->pages()->create(['creator_id' => $this->editor->id, 'title' => 'Spec']);
        $pageAttId = $this->postJson("/pages/{$page->id}/attachments", [
            'file' => UploadedFile::fake()->create('diagram.png', 40, 'image/png'),
        ])->assertCreated()->json('attachment.id');
        $pageAtt = Attachment::findOrFail($pageAttId);

        $this->actingAs($this->owner);
        $this->audit->batch(fn () => $this->project->delete());
        $this->assertSoftDeleted($page);
        $this->assertSoftDeleted($pageAtt);

        $this->travel(31)->days();
        $this->artisan('trash:purge')->assertSuccessful();
        Storage::assertMissing($att->path);
        Storage::assertMissing($pageAtt->path);
    }

    public function test_page_lifecycle_extracts_text_unpins_view_and_supports_undo(): void
    {
        $this->actingAs($this->editor);
        $pageId = $this->postJson('/pages', [
            'project_id' => $this->project->id,
            'title' => 'Sprint 1 Notes',
            'content' => [
                'type' => 'doc',
                'content' => [
                    ['type' => 'heading', 'attrs' => ['level' => 2], 'content' => [['type' => 'text', 'text' => 'Goals']]],
                    ['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => 'Ship documents and pages.']]],
                ],
            ],
        ])->assertCreated()->json('page.id');

        $page = Page::findOrFail($pageId);
        $this->assertSame("Goals\nShip documents and pages.", $page->content_text);

        // Ghim page thành tab của dự án và đính kèm ảnh
        $view = $this->project->views()->create(['name' => 'Sprint 1 Notes', 'type' => 'page', 'config' => ['key' => 'v-p1', 'page' => $pageId], 'position' => 9]);
        $imgId = $this->postJson("/pages/$pageId/attachments", [
            'file' => UploadedFile::fake()->create('board.png', 30, 'image/png'),
        ])->assertCreated()->json('attachment.id');

        // Xóa page gỡ luôn tab ghim và xóa mềm tệp của page; Undo khôi phục page và tệp
        $batch = $this->deleteJson("/pages/$pageId")->assertOk()->json('batch_id');
        $this->assertSoftDeleted($page);
        $this->assertSoftDeleted('attachments', ['id' => $imgId]);
        $this->assertDatabaseMissing('views', ['id' => $view->id]);

        $this->postJson("/undo/$batch")->assertOk();
        $this->assertNotSoftDeleted($page);
        $this->assertNotSoftDeleted('attachments', ['id' => $imgId]);
    }

    public function test_page_versions_merge_thirty_minutes_split_by_author_and_restore(): void
    {
        $this->actingAs($this->editor);
        $pageId = $this->postJson('/pages', ['project_id' => $this->project->id, 'title' => 'Draft'])->assertCreated()->json('page.id');

        // Tạo trang rồi gõ tiếp trong 30 phút của cùng tác giả -> gộp thành 1 mốc và cập nhật giờ lưu cuối cùng (BR10.02)
        $v1 = ['type' => 'doc', 'content' => [['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => 'First draft']]]]];
        $v2 = ['type' => 'doc', 'content' => [['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => 'Refined first draft']]]]];
        $this->travel(5)->minutes();
        $this->patchJson("/pages/$pageId", ['content' => $v1])->assertOk();
        $this->travel(10)->minutes();
        $this->patchJson("/pages/$pageId", ['content' => $v2])->assertOk();

        $list = $this->getJson("/pages/$pageId/versions")->assertOk();
        $this->assertCount(1, $list->json('data'));
        $this->assertTrue($list->json('data.0.is_current'));
        $this->assertTrue($list->json('can_restore'));
        $this->assertArrayNotHasKey('content', $list->json('data.0')); // danh sách tải gọn, không mang JSON content

        // Người khác sửa trong vòng 30 phút -> tách thành phiên bản mới, không đè bản của tác giả trước
        $this->actingAs($this->owner);
        $vOwner = ['type' => 'doc', 'content' => [['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => 'Owner edit']]]]];
        $this->travel(5)->minutes();
        $this->patchJson("/pages/$pageId", ['title' => 'Owner title', 'content' => $vOwner])->assertOk();

        // Quá 30 phút kể từ lúc mở phiên bản của owner -> tách thêm phiên bản mới dù cùng tác giả
        $this->travel(31)->minutes();
        $vLater = ['type' => 'doc', 'content' => [['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => 'Later version']]]]];
        $this->patchJson("/pages/$pageId", ['title' => 'Final', 'content' => $vLater])->assertOk();

        $versions = $this->getJson("/pages/$pageId/versions")->assertOk()->json('data');
        $this->assertCount(3, $versions); // [Final (owner), Owner title (owner), Draft (editor)]
        $this->assertTrue($versions[0]['is_current']);
        $this->assertFalse($versions[1]['is_current']);
        $this->assertSame($this->editor->id, $versions[2]['user']['id']);

        // Tải lười chi tiết phiên bản cũ
        $detail = $this->getJson("/pages/$pageId/versions/{$versions[2]['id']}")->assertOk()->json();
        $this->assertSame('Draft', $detail['title']);
        $this->assertEquals($v2, $detail['content']);

        // Khôi phục về bản của editor: tạo phiên bản mới trên cùng, bản Final vẫn còn nguyên (UC15.02, BR15.04)
        $beforeVer = Page::findOrFail($pageId)->version;
        $restored = $this->actingAs($this->editor)->postJson("/pages/$pageId/versions/{$versions[2]['id']}/restore")->assertOk();
        $page = Page::findOrFail($pageId);
        $this->assertSame('Draft', $page->title);
        $this->assertSame('Refined first draft', $page->content_text);
        $this->assertNotSame($beforeVer, $page->version);
        $this->assertSame($page->version, $restored->json('page.version'));
        $this->assertCount(4, $this->getJson("/pages/$pageId/versions")->assertOk()->json('data'));

        // Chỉ đổi dấu tô bình luận gắn chữ (comment mark) không tạo phiên bản nhiễu
        $marked = ['type' => 'doc', 'content' => [['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => 'Refined first draft', 'marks' => [['type' => 'comment', 'attrs' => ['thread' => 't1']]]]]]]];
        $this->travel(35)->minutes();
        $this->patchJson("/pages/$pageId", ['content' => $marked])->assertOk();
        $this->assertCount(4, $this->getJson("/pages/$pageId/versions")->assertOk()->json('data'));

        // audit_logs không lưu JSON content lúc auto-save thường và Project Activity không trả content của page
        $pageLog = AuditLog::where(['auditable_type' => 'page', 'auditable_id' => $pageId, 'action' => 'updated'])->whereNull('batch_id')->latest('id')->first();
        $this->assertNotNull($pageLog);
        $this->assertTrue($pageLog->new_values['content'] ?? false);
        $activity = $this->getJson("/projects/{$this->project->id}/activity")->assertOk()->json('data');
        foreach ($activity as $row) {
            if ($row['type'] === 'page') {
                $this->assertArrayNotHasKey('content', $row['old'] ?? []);
                $this->assertArrayNotHasKey('content', $row['new'] ?? []);
            }
        }
    }

    /** Version History trả 30 phiên bản mỗi trang, mới nhất trước; trang sau lấy phần cũ hơn. */
    public function test_page_versions_are_paginated(): void
    {
        $this->actingAs($this->editor);
        $pageId = $this->postJson('/pages', ['project_id' => $this->project->id, 'title' => 'Draft'])->assertCreated()->json('page.id');
        foreach (range(1, 34) as $i) {
            $this->travel(31)->minutes();
            $this->patchJson("/pages/$pageId", ['title' => "V$i"])->assertOk();
        }

        $first = $this->getJson("/pages/$pageId/versions")->assertOk();
        $this->assertCount(30, $first->json('data'));
        $this->assertSame('V34', $first->json('data.0.title'));
        $this->assertTrue($first->json('data.0.is_current'));
        $this->assertNotNull($first->json('next_page_url'));

        $second = $this->getJson("/pages/$pageId/versions?page=2")->assertOk();
        $this->assertCount(5, $second->json('data'));
        $this->assertSame(['V4', 'V3', 'V2', 'V1', 'Draft'], array_column($second->json('data'), 'title'));
        $this->assertFalse($second->json('data.0.is_current'));
        $this->assertNull($second->json('next_page_url'));
    }

    /** Phân quyền, chống IDOR, cách ly page cá nhân được chia sẻ và bản AI viết lại biên bản họp. */
    public function test_page_version_permissions_idor_and_forced_ai_snapshot(): void
    {
        $this->actingAs($this->editor);
        $pageA = $this->project->pages()->create(['creator_id' => $this->editor->id, 'title' => 'A']);
        $pageB = $this->project->pages()->create(['creator_id' => $this->editor->id, 'title' => 'B']);
        $this->travel(31)->minutes();
        $this->patchJson("/pages/{$pageA->id}", ['title' => 'A2'])->assertOk();
        $verA = PageVersion::where('page_id', $pageA->id)->orderBy('id')->firstOrFail();
        $verB = PageVersion::where('page_id', $pageB->id)->firstOrFail();

        // Viewer xem được danh sách & nội dung bản cũ nhưng không khôi phục được
        $this->actingAs($this->viewer)->getJson("/pages/{$pageA->id}/versions")->assertOk()->assertJsonPath('can_restore', false);
        $this->actingAs($this->viewer)->getJson("/pages/{$pageA->id}/versions/{$verA->id}")->assertOk()->assertJsonPath('title', 'A');
        $this->actingAs($this->viewer)->postJson("/pages/{$pageA->id}/versions/{$verA->id}/restore")->assertForbidden();

        // Người ngoài dự án bị chặn 403
        $this->actingAs($this->outsider)->getJson("/pages/{$pageA->id}/versions")->assertForbidden();
        $this->actingAs($this->outsider)->getJson("/pages/{$pageA->id}/versions/{$verA->id}")->assertForbidden();

        // Chống IDOR: gọi version của page B qua URL page A phải trả 404
        $this->actingAs($this->editor)->getJson("/pages/{$pageA->id}/versions/{$verB->id}")->assertNotFound();
        $this->actingAs($this->editor)->postJson("/pages/{$pageA->id}/versions/{$verB->id}/restore")->assertNotFound();

        // Page cá nhân chia sẻ chỉ đọc qua attachment vào việc dự án: đồng nghiệp xem được page nhưng KHÔNG xem được bản nháp cũ
        $personal = app(DocumentService::class)->createPage($this->editor, $this->editor, ['title' => 'Private notes']);
        $task = $this->task();
        app(DocumentService::class)->attachPage($task, $this->editor, $personal);
        $this->actingAs($this->owner)->get("/pages/{$personal->id}/view")->assertOk();
        $this->actingAs($this->owner)->getJson("/pages/{$personal->id}/versions")->assertForbidden();

        // AI viết lại biên bản (forceNew(null)) luôn tách mốc mới dù trong vòng 30 phút
        $countBefore = PageVersion::where('page_id', $pageA->id)->count();
        app(PageVersionService::class)->forceNew(null, fn () => $pageA->update(['title' => 'AI summary']));
        $latest = PageVersion::where('page_id', $pageA->id)->latest('id')->firstOrFail();
        $this->assertSame($countBefore + 1, PageVersion::where('page_id', $pageA->id)->count());
        $this->assertNull($latest->user_id);

        // Dự án đã lưu trữ: chỉ xem, chặn khôi phục
        $this->project->forceFill(['archived_at' => now()])->save();
        $this->actingAs($this->owner)->getJson("/pages/{$pageA->id}/versions")->assertOk()->assertJsonPath('can_restore', false);
        $this->actingAs($this->owner)->postJson("/pages/{$pageA->id}/versions/{$verA->id}/restore")->assertForbidden();
    }

    public function test_page_editing_presence_returns_other_active_editors(): void
    {
        $this->actingAs($this->editor);
        $page = $this->project->pages()->create(['creator_id' => $this->editor->id, 'title' => 'Shared']);

        $this->postJson("/pages/{$page->id}/editing")->assertOk()->assertJsonPath('editors', []);

        $this->actingAs($this->owner)->postJson("/pages/{$page->id}/editing")
            ->assertOk()->assertJsonPath('editors', [$this->editor->name]);

        $this->actingAs($this->editor)->postJson("/pages/{$page->id}/editing", ['stop' => true])->assertOk();
        $this->actingAs($this->owner)->postJson("/pages/{$page->id}/editing")
            ->assertOk()->assertJsonPath('editors', []);
    }

    /** Đợt 6: Documents không có custom field; page và tệp không nhận, không trả giá trị field. */
    public function test_documents_carry_no_field_values(): void
    {
        $this->actingAs($this->editor);
        $page = $this->project->pages()->create(['creator_id' => $this->editor->id, 'title' => 'Doc']);
        $att = $this->project->attachments()->create(['creator_id' => $this->editor->id, 'kind' => 'link', 'name' => 'Ref', 'url' => 'https://example.com']);

        $this->patchJson("/pages/{$page->id}", ['title' => 'Doc 2', 'field_values' => ['1' => 'x']])->assertOk()->assertJsonMissingPath('values');
        $this->patchJson("/attachments/{$att->id}", ['name' => 'Ref 2', 'field_values' => ['1' => 'x']])->assertOk()->assertJsonMissingPath('values');
        $this->assertSame(['Doc 2', 'Ref 2'], [$page->fresh()->title, $att->fresh()->name]);
        $this->assertFalse(Schema::hasColumn('pages', 'field_values'));
        $this->assertFalse(Schema::hasColumn('attachments', 'field_values'));
    }
}
