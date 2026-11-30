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
        $section->update(['options' => array_slice($section->options, 0, 1)]); // chỉ còn một section để thử BR03.03
        $first = $section->options[0]['id'];
        $this->actingAs($me)->postJson("/fields/$section->id/options", ['id' => 'later', 'name' => 'Later'])->assertJson(['batch_id' => null]);
        $task = Task::create(['creator_id' => $me->id, 'assignee_id' => $me->id, 'title' => 'T', 'status' => Task::TODO,
            'field_values' => [$section->id => 'later']]);

        $batch = $this->deleteJson("/fields/$section->id/options/later", ['version' => $section->fresh()->version()])->assertOk()->json('batch_id');
        $this->assertSame($first, $task->fresh()->field_values[$section->id]);
        $this->deleteJson("/fields/$section->id/options/$first")->assertJsonValidationErrors('options'); // BR03.03: giữ một section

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

    /** Đợt 19: option của field thường đi cùng endpoint; bỏ option thì giá trị thành trống (BR03.04), Undo trả lại. */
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
}
