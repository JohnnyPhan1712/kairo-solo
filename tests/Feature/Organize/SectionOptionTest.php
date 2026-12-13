<?php

namespace Tests\Feature\Organize;

use App\Models\Field;
use App\Models\ProjectMember;
use App\Models\Task;
use App\Models\User;
use App\Services\ProjectService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Rà soát L3 (Đợt 17): section sửa theo từng phần tử, kèm version của field; lệch thì 409. */
class SectionOptionTest extends TestCase
{
    use RefreshDatabase;

    public function test_two_people_adding_sections_at_once_keep_both(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();
        $project = app(ProjectService::class)->create($owner, 'Team');
        $project->members()->create(['user_id' => $other->id, 'role' => ProjectMember::EDITOR]);
        $section = $project->fields()->where('system_key', Field::SECTION)->sole();
        $version = $section->version(); // cả hai mở trang cùng lúc

        $this->actingAs($owner)->postJson("/fields/$section->id/options", ['id' => 'a1', 'name' => 'Design', 'version' => $version])->assertOk();
        $this->actingAs($other)->postJson("/fields/$section->id/options", ['id' => 'b1', 'name' => 'Testing', 'version' => $version])
            ->assertOk()->assertJsonPath('field.version', $section->fresh()->version());

        $names = array_column($section->fresh()->options, 'name');
        $this->assertContains('Design', $names);
        $this->assertContains('Testing', $names);
    }

    public function test_adding_after_a_section_puts_it_there(): void
    {
        $me = User::factory()->create();
        $section = $me->fields()->sole();
        [$first, $rest] = [$section->options[0]['id'], array_slice(array_column($section->options, 'id'), 1)];
        $this->actingAs($me)->postJson("/fields/$section->id/options", ['id' => 'z', 'name' => 'Last'])->assertOk();
        $this->postJson("/fields/$section->id/options", ['id' => 'm', 'name' => 'Middle', 'after' => $first])->assertOk();

        $this->assertSame([$first, 'm', ...$rest, 'z'], array_column($section->fresh()->options, 'id'));
        $this->postJson("/fields/$section->id/options", ['name' => 'middle'])->assertJsonValidationErrors('options');
    }

    public function test_editing_with_an_old_version_is_a_conflict(): void
    {
        $me = User::factory()->create();
        $section = $me->fields()->sole();
        $id = $section->options[0]['id'];
        $old = $section->version();

        $this->actingAs($me)->patchJson("/fields/$section->id/options/$id", ['name' => 'Soon', 'version' => $old])->assertOk();
        $this->patchJson("/fields/$section->id/options/$id", ['color' => 5, 'version' => $old])->assertStatus(409);
        $this->deleteJson("/fields/$section->id/options/$id", ['version' => $old])->assertStatus(409);

        $fresh = $section->fresh();
        $this->assertSame('Soon', $fresh->options[0]['name']);
        $this->patchJson("/fields/$section->id/options/$id", ['color' => 5, 'version' => $fresh->version()])->assertOk()
            ->assertJsonPath('field.options.0.color', 5);
    }

    public function test_deleting_a_section_moves_its_tasks_to_the_first_and_undo_puts_them_back(): void
    {
        $me = User::factory()->create();
        $section = $me->fields()->sole();
        $section->update(['options' => array_slice($section->options, 0, 1)]); // chỉ còn một section để thử BR04.03
        $first = $section->options[0]['id'];
        $this->actingAs($me)->postJson("/fields/$section->id/options", ['id' => 'later', 'name' => 'Later'])->assertJson(['batch_id' => null]);
        $task = Task::create(['creator_id' => $me->id, 'assignee_id' => $me->id, 'title' => 'T', 'status' => Task::TODO,
            'field_values' => [$section->id => 'later']]);

        $batch = $this->deleteJson("/fields/$section->id/options/later", ['version' => $section->fresh()->version()])->assertOk()->json('batch_id');
        $this->assertSame($first, $task->fresh()->field_values[$section->id]);
        $this->deleteJson("/fields/$section->id/options/$first")->assertJsonValidationErrors('options'); // BR04.03: giữ một section

        $this->postJson("/undo/$batch")->assertOk();
        $this->assertSame([$first, 'later'], array_column($section->fresh()->options, 'id'));
        $this->assertSame('later', $task->fresh()->field_values[$section->id]);
    }

    public function test_viewers_cannot_change_sections(): void
    {
        $project = app(ProjectService::class)->create(User::factory()->create(), 'Team');
        $viewer = User::factory()->create();
        $project->members()->create(['user_id' => $viewer->id, 'role' => ProjectMember::VIEWER]);
        $section = $project->fields()->where('system_key', Field::SECTION)->sole();

        $this->actingAs($viewer)->postJson("/fields/$section->id/options", ['name' => 'Mine'])->assertForbidden();
        $this->patchJson("/fields/$section->id/options/{$section->options[0]['id']}", ['name' => 'Mine'])->assertForbidden();
    }

    /** Đợt 19: option của field thường đi cùng endpoint; bỏ option thì giá trị thành trống (BR04.04), Undo trả lại. */
    public function test_options_of_a_plain_select_field_are_changed_one_by_one(): void
    {
        $me = User::factory()->create();
        $this->actingAs($me);
        $id = $this->postJson('/fields', ['name' => 'Priority', 'type' => 'single_select', 'options' => [['id' => 'hi', 'name' => 'High']]])->json('id');
        $old = Field::find($id)->version();
        $this->postJson("/fields/$id/options", ['id' => 'lo', 'name' => 'Low', 'version' => $old])->assertOk();
        $task = Task::create(['creator_id' => $me->id, 'assignee_id' => $me->id, 'title' => 'T', 'status' => Task::TODO, 'field_values' => [$id => 'hi']]);

        $this->patchJson("/fields/$id/options/hi", ['name' => 'Top', 'version' => $old])->assertStatus(409)
            ->assertJsonPath('message', 'Someone else changed these options. The latest list is loaded.');
        $batch = $this->deleteJson("/fields/$id/options/hi", ['version' => Field::find($id)->version()])->assertOk()->json('batch_id');
        $this->assertSame(['lo'], array_column(Field::find($id)->options, 'id'));
        $this->assertArrayNotHasKey($id, $task->fresh()->field_values ?? []);

        $this->postJson("/undo/$batch")->assertOk();
        $this->assertSame('hi', $task->fresh()->field_values[$id]);
    }

    /** Đổi thứ tự section/option (PUT /fields/{field}/options/order): kiểm version 409, đủ danh sách id, quyền và kiểu field. */
    public function test_reordering_sections_and_options_enforces_version_and_permissions(): void
    {
        $owner = User::factory()->create();
        $editor = User::factory()->create();
        $viewer = User::factory()->create();
        $project = app(ProjectService::class)->create($owner, 'Team');
        $project->members()->create(['user_id' => $editor->id, 'role' => ProjectMember::EDITOR]);
        $project->members()->create(['user_id' => $viewer->id, 'role' => ProjectMember::VIEWER]);
        $section = $project->fields()->where('system_key', Field::SECTION)->sole();
        $ids = array_column($section->options, 'id');
        $v0 = $section->version();
        $reversed = array_reverse($ids);

        // Viewer bị chặn 403
        $this->actingAs($viewer)->putJson("/fields/$section->id/options/order", ['ids' => $reversed, 'version' => $v0])->assertForbidden();

        // Editor sắp xếp thành công với version đúng, giữ nguyên màu (null không bị đổi)
        $res = $this->actingAs($editor)->putJson("/fields/$section->id/options/order", ['ids' => $reversed, 'version' => $v0])->assertOk();
        $fresh = $section->fresh();
        $this->assertSame($reversed, array_column($fresh->options, 'id'));
        $this->assertNull($fresh->options[0]['color']);
        $this->assertSame($fresh->version(), $res->json('field.version'));

        // Version cũ trả 409 và không ghi đè
        $this->actingAs($owner)->putJson("/fields/$section->id/options/order", ['ids' => $ids, 'version' => $v0])->assertStatus(409);
        $this->assertSame($reversed, array_column($section->fresh()->options, 'id'));

        // Danh sách thiếu hoặc dư id (kể cả không gửi version) trả 409
        $this->putJson("/fields/$section->id/options/order", ['ids' => array_slice($ids, 0, 2)])->assertStatus(409);
        $this->putJson("/fields/$section->id/options/order", ['ids' => [...$ids, 'ghost']])->assertStatus(409);

        // Field không phải select bị từ chối 422
        $numField = $this->actingAs($owner)->postJson('/fields', ['name' => 'Budget', 'type' => 'number', 'project_id' => $project->id])->assertCreated()->json('id');
        $this->putJson("/fields/$numField/options/order", ['ids' => ['a']])->assertJsonValidationErrors('options');

        // Custom field bị khóa Field access (chỉ Owner) chặn Editor 403
        $custom = $this->actingAs($owner)->postJson('/fields', [
            'name' => 'Priority', 'type' => 'single_select', 'project_id' => $project->id,
            'options' => [['id' => 'p1', 'name' => 'High'], ['id' => 'p2', 'name' => 'Low']],
        ])->assertCreated()->json('id');
        $this->putJson("/fields/$custom/access", ['edit_access' => 'owner'])->assertOk();
        $this->actingAs($editor)->putJson("/fields/$custom/options/order", ['ids' => ['p2', 'p1']])->assertForbidden();
        $this->actingAs($owner)->putJson("/fields/$custom/options/order", ['ids' => ['p2', 'p1'], 'version' => Field::find($custom)->version()])->assertOk();
        $this->assertSame(['p2', 'p1'], array_column(Field::find($custom)->options, 'id'));
    }
}
