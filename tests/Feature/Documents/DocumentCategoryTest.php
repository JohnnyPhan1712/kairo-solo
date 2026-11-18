<?php

namespace Tests\Feature\Documents;

use App\Models\Project;
use App\Models\ProjectMember;
use App\Models\Task;
use App\Models\User;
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
        $this->putJson('/doc-categories', ['scope' => $scope, 'options' => []])->assertMethodNotAllowed(); // không còn ghi đè cả danh sách
    }
}
