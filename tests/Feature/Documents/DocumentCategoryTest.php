<?php

namespace Tests\Feature\Documents;

use App\Models\AuditLog;
use App\Models\Project;
use App\Models\ProjectMember;
use App\Models\Task;
use App\Models\User;
use App\Models\View;
use App\Services\MyTasksService;
use App\Services\ProjectService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Đợt 19: Category của Documents (một danh sách option cho mỗi dự án và mỗi My tasks). */
class DocumentCategoryTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private User $viewer;

    private Project $project;

    protected function setUp(): void
    {
        parent::setUp();
        [$this->owner, $this->viewer] = User::factory()->count(2)->create()->all();
        $this->project = app(ProjectService::class)->create($this->owner, 'Demo');
        $this->project->members()->create(['user_id' => $this->viewer->id, 'role' => ProjectMember::VIEWER]);
    }

    public function test_categories_are_kept_per_place_and_set_on_pages_files_and_links(): void
    {
        $scope = (string) $this->project->id;
        $this->actingAs($this->owner)->postJson('/doc-categories', ['scope' => $scope, 'name' => ' Lecture '])->assertOk();
        $again = $this->postJson('/doc-categories', ['scope' => $scope, 'name' => 'Lab', 'color' => 5])->assertOk()->json('options');
        $this->assertSame(['Lecture', 'Lab'], array_column($again, 'name'));
        $this->assertSame([3, 5], array_column($again, 'color'));
        // trùng tên (không phân biệt hoa thường) thì không thêm, trả option sẵn có
        $same = $this->postJson('/doc-categories', ['scope' => $scope, 'name' => 'lab'])->assertOk();
        $this->assertCount(2, $same->json('options'));
        $this->assertSame($again[1]['id'], $same->json('id'));

        $page = $this->project->pages()->create(['creator_id' => $this->owner->id, 'title' => 'Notes']);
        $link = $this->project->attachments()->create(['creator_id' => $this->owner->id, 'kind' => 'link', 'name' => 'Ref', 'url' => 'https://example.com']);
        $task = $this->project->tasks()->create(['creator_id' => $this->owner->id, 'title' => 'T', 'status' => Task::TODO]);
        $file = $task->attachments()->create(['creator_id' => $this->owner->id, 'kind' => 'link', 'name' => 'Slides', 'url' => 'https://example.com/s']);

        $lab = $again[1]['id'];
        $this->patchJson("/pages/{$page->id}", ['category' => $lab])->assertOk()->assertJsonPath('page.category', $lab);
        $this->patchJson("/attachments/{$link->id}", ['category' => $lab])->assertOk()->assertJsonPath('attachment.category', $lab);
        $this->patchJson("/attachments/{$file->id}", ['category' => $lab])->assertOk(); // tệp của việc dùng Category của dự án
        $this->patchJson("/attachments/{$link->id}", ['category' => 'nope'])->assertJsonValidationErrors('category');
        $this->patchJson("/attachments/{$link->id}", ['category' => null])->assertOk()->assertJsonPath('attachment.category', '');

        $state = app(MyTasksService::class)->state($this->owner, $this->project);
        $this->assertSame('Lab', $state['projects'][0]['docCategories'][1]['name']);
        $this->assertSame($lab, collect($state['pages'])->firstWhere('id', $page->id)['category']);

        // Chỉ xem không sửa danh sách, không đặt Category
        $this->actingAs($this->viewer)->postJson('/doc-categories', ['scope' => $scope, 'name' => 'X'])->assertForbidden();
        $this->patchJson("/pages/{$page->id}", ['category' => null])->assertForbidden();
    }

    public function test_my_tasks_has_its_own_categories(): void
    {
        $mine = $this->actingAs($this->owner)->postJson('/doc-categories', ['scope' => 'my', 'name' => 'Personal'])->json('options');
        $link = $this->owner->attachments()->create(['creator_id' => $this->owner->id, 'kind' => 'link', 'name' => 'Ref', 'url' => 'https://example.com']);

        $this->patchJson("/attachments/{$link->id}", ['category' => $mine[0]['id']])->assertOk();
        $this->assertSame('Personal', app(MyTasksService::class)->state($this->owner)['docCategories'][0]['name']);

        // option của My tasks không dùng được cho tài liệu của dự án
        $page = $this->project->pages()->create(['creator_id' => $this->owner->id, 'title' => 'Notes']);
        $this->patchJson("/pages/{$page->id}", ['category' => $mine[0]['id']])->assertJsonValidationErrors('category');
    }

    /** Rà soát L3 (Đợt 19): thêm từng category; hai người cùng thêm thì cả hai còn, không gửi lại cả danh sách. */
    public function test_two_people_adding_categories_at_once_keep_both(): void
    {
        $scope = (string) $this->project->id;
        $editor = User::factory()->create();
        $this->project->members()->create(['user_id' => $editor->id, 'role' => ProjectMember::EDITOR]);

        $this->actingAs($this->owner)->postJson('/doc-categories', ['scope' => $scope, 'name' => 'Lecture'])->assertOk();
        $this->actingAs($editor)->postJson('/doc-categories', ['scope' => $scope, 'name' => 'Exam'])->assertOk();

        $this->assertSame(['Lecture', 'Exam'], array_column($this->project->fresh()->doc_categories, 'name'));
        // 2026-11-19, Edit field: hộp thoại mở trước khi có Exam chỉ thấy Lecture; lưu không làm mất Exam
        [$lecture, $exam] = $this->project->fresh()->doc_categories;
        $this->actingAs($this->owner)->putJson('/doc-categories', ['scope' => $scope, 'options' => [['id' => $lecture['id'], 'name' => 'Lectures', 'color' => 2]], 'removed' => []])->assertOk();
        $this->assertSame(['Lectures', 'Exam'], array_column($this->project->fresh()->doc_categories, 'name'));
    }

    /** 2026-11-19, Edit field của cột Category: đổi tên, màu, thứ tự; xóa thì tài liệu mang nó về không phân loại; Chỉ xem không sửa được. */
    public function test_edit_field_renames_reorders_and_removes_categories(): void
    {
        $scope = (string) $this->project->id;
        $this->actingAs($this->owner)->postJson('/doc-categories', ['scope' => $scope, 'name' => 'Lecture'])->assertOk();
        [$lecture, $lab] = [$this->project->fresh()->doc_categories[0], $this->postJson('/doc-categories', ['scope' => $scope, 'name' => 'Lab'])->json('id')];
        $page = $this->project->pages()->create(['creator_id' => $this->owner->id, 'title' => 'Notes', 'category' => $lecture['id']]);
        $kept = $this->project->pages()->create(['creator_id' => $this->owner->id, 'title' => 'Lab 1', 'category' => $lab]);

        $this->actingAs($this->viewer)->putJson('/doc-categories', ['scope' => $scope, 'options' => [], 'removed' => [$lab]])->assertForbidden();
        $new = $this->actingAs($this->owner)->putJson('/doc-categories', ['scope' => $scope, 'options' => [['id' => $lab, 'name' => 'Labs', 'color' => 4]], 'removed' => [$lecture['id']]])
            ->assertOk()->json('options');
        $this->assertSame([[$lab, 'Labs', 4]], array_map(fn ($o) => [$o['id'], $o['name'], $o['color']], $new));
        $this->assertSame([null, $lab], [$page->fresh()->category, $kept->fresh()->category]);
        // My tasks: danh sách riêng của người dùng
        $this->putJson('/doc-categories', ['scope' => 'my', 'options' => [['id' => 'x1', 'name' => 'Read', 'color' => 1]], 'removed' => []])->assertOk();
        $this->assertContains('Read', array_column($this->owner->fresh()->doc_categories, 'name'));
    }

    /** 2026-11-21: Rename (PATCH name) và Move to… của tệp/link nằm thẳng ở dự án hoặc My files; Undo (trình duyệt) là chuyển ngược + đặt lại Category. */
    public function test_files_and_links_can_be_renamed_and_moved(): void
    {
        $other = app(ProjectService::class)->create($this->owner, 'Other');
        $opt = $this->actingAs($this->owner)->postJson('/doc-categories', ['scope' => (string) $this->project->id, 'name' => 'Lab'])->json('id');
        $link = $this->project->attachments()->create(['creator_id' => $this->owner->id, 'kind' => 'link', 'name' => 'Ref', 'url' => 'https://example.com', 'category' => $opt]);

        $this->patchJson("/attachments/{$link->id}", ['name' => ' Moodle IS207 '])->assertOk()->assertJsonPath('attachment.name', 'Moodle IS207');
        $this->patchJson("/attachments/{$link->id}", ['name' => 'a/b'])->assertJsonValidationErrors('name');

        $this->postJson("/attachments/{$link->id}/move", ['to' => (string) $other->id])->assertOk()->assertJsonPath('attachment.category', '');
        $this->assertSame(['project', $other->id, null], [$link->fresh()->attachable_type, $link->fresh()->attachable_id, $link->fresh()->category]);
        $this->postJson("/attachments/{$link->id}/move", ['to' => (string) $this->project->id])->assertOk(); // Undo
        $this->patchJson("/attachments/{$link->id}", ['category' => $opt])->assertOk();
        $this->assertSame([$this->project->id, $opt], [$link->fresh()->attachable_id, $link->fresh()->category]);

        $this->postJson("/attachments/{$link->id}/move", ['to' => 'my'])->assertOk();
        $this->assertSame(['user', $this->owner->id], [$link->fresh()->attachable_type, $link->fresh()->attachable_id]);
        $this->postJson("/attachments/{$link->id}/move", ['to' => 'my'])->assertJsonValidationErrors('to'); // đã ở đó

        // Người chỉ xem: không đổi tên, không chuyển vào dự án; tệp gắn việc không chuyển riêng
        $shared = $this->project->attachments()->create(['creator_id' => $this->owner->id, 'kind' => 'link', 'name' => 'S', 'url' => 'https://example.com/s']);
        $this->actingAs($this->viewer)->patchJson("/attachments/{$shared->id}", ['name' => 'X'])->assertForbidden();
        $mine = $this->viewer->attachments()->create(['creator_id' => $this->viewer->id, 'kind' => 'link', 'name' => 'M', 'url' => 'https://example.com/m']);
        $this->postJson("/attachments/{$mine->id}/move", ['to' => (string) $this->project->id])->assertJsonValidationErrors('to');
        $task = $this->project->tasks()->create(['creator_id' => $this->owner->id, 'title' => 'T', 'status' => Task::TODO]);
        $onTask = $task->attachments()->create(['creator_id' => $this->owner->id, 'kind' => 'link', 'name' => 'T', 'url' => 'https://example.com/t']);
        $this->actingAs($this->owner)->postJson("/attachments/{$onTask->id}/move", ['to' => 'my'])->assertJsonValidationErrors('to');

        // Tệp người khác thêm vào dự án: Biên tập chuyển sang dự án khác được, nhưng không lấy về My files của mình
        $this->project->members()->where('user_id', $this->viewer->id)->update(['role' => ProjectMember::EDITOR]);
        $this->actingAs($this->viewer)->postJson("/attachments/{$shared->id}/move", ['to' => 'my'])->assertJsonValidationErrors('to');
    }

    /**
     * 2026-11-21: Move to… của page: ảnh/tệp trong page đi theo, Category về trống, tab ghim nơi cũ gỡ, liên kết Add page
     * trùng ở nơi mới gỡ; Undo theo lô đưa về chỗ cũ. Về My files chỉ người tạo page; bình luận giữ dữ liệu.
     */
    public function test_pages_can_be_moved_between_my_files_and_projects(): void
    {
        $page = $this->owner->pages()->create(['creator_id' => $this->owner->id, 'title' => 'Draft', 'position' => 1]);
        $img = $page->attachments()->create(['creator_id' => $this->owner->id, 'kind' => 'link', 'name' => 'pic', 'url' => 'https://example.com/p.png']);
        $link = $this->project->attachments()->create(['creator_id' => $this->owner->id, 'kind' => 'link', 'name' => 'Draft', 'url' => "/pages/{$page->id}/view"]);
        $tab = View::create(['user_id' => $this->owner->id, 'name' => 'Draft', 'type' => 'page', 'config' => ['page' => $page->id], 'position' => 5]);

        $batch = $this->actingAs($this->owner)->postJson("/pages/{$page->id}/move", ['to' => (string) $this->project->id])
            ->assertOk()->assertJsonPath('page.scope', (string) $this->project->id)->json('batch_id');
        $page->refresh();
        $this->assertSame([$this->project->id, null, null], [$page->project_id, $page->user_id, $page->category]);
        $this->assertTrue($img->fresh()->attachable->is($page)); // ảnh trong page đi theo
        $this->assertSoftDeleted($link); // liên kết Add page thành trùng
        $this->assertModelMissing($tab); // tab ghim ở My tasks gỡ
        $this->postJson("/pages/{$page->id}/move", ['to' => (string) $this->project->id])->assertJsonValidationErrors('to');

        $this->assertSame([], array_diff(AuditLog::distinct()->pluck('action')->all(), AuditLog::ACTIONS)); // bộ lọc Admin › Audit log có "moved"
        $this->postJson("/undo/$batch")->assertOk();
        $this->assertSame([null, $this->owner->id], [$page->fresh()->project_id, $page->fresh()->user_id]);
        $this->assertNotSoftDeleted($link);

        // Page dự án do người khác tạo: Biên tập không lấy về My files; người tạo thì được, bình luận vẫn giữ
        $team = $this->project->pages()->create(['creator_id' => $this->owner->id, 'title' => 'Team', 'position' => 2]);
        $team->comments()->create(['author_id' => $this->owner->id, 'body' => 'Check this', 'thread' => 1]);
        $this->project->members()->where('user_id', $this->viewer->id)->update(['role' => ProjectMember::EDITOR]);
        $this->actingAs($this->viewer)->postJson("/pages/{$team->id}/move", ['to' => 'my'])->assertJsonValidationErrors('to');
        $this->actingAs($this->owner)->postJson("/pages/{$team->id}/move", ['to' => 'my'])->assertOk()->assertJsonPath('page.scope', 'my');
        $this->assertSame(1, $team->comments()->count());

        // Người chỉ xem: không chuyển page của dự án; không chuyển page của mình vào dự án mình chỉ xem
        $this->project->members()->where('user_id', $this->viewer->id)->update(['role' => ProjectMember::VIEWER]);
        $shared = $this->project->pages()->create(['creator_id' => $this->owner->id, 'title' => 'S', 'position' => 3]);
        $this->actingAs($this->viewer)->postJson("/pages/{$shared->id}/move", ['to' => 'my'])->assertForbidden();
        $mine = $this->viewer->pages()->create(['creator_id' => $this->viewer->id, 'title' => 'M', 'position' => 1]);
        $this->postJson("/pages/{$mine->id}/move", ['to' => (string) $this->project->id])->assertJsonValidationErrors('to');
    }
}
