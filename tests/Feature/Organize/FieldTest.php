<?php

namespace Tests\Feature\Organize;

use App\Models\Field;
use App\Models\ProjectMember;
use App\Models\Task;
use App\Models\User;
use App\Services\ProjectService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Section và field (UC03.03, UC03.04; BR03.03, BR03.04, BR12.04). */
class FieldTest extends TestCase
{
    use RefreshDatabase;

    public function test_fields_have_unique_names_and_follow_roles(): void
    {
        $me = User::factory()->create();
        $this->actingAs($me)->postJson('/fields', ['name' => 'Course', 'type' => 'single_select', 'options' => [['name' => 'DBS'], ['name' => 'Web']]])
            ->assertCreated()->assertJsonPath('scope', 'my')->assertJsonCount(2, 'options');
        $this->postJson('/fields', ['name' => 'course', 'type' => 'text'])->assertJsonValidationErrors('name');
        $this->postJson('/fields', ['name' => 'Two', 'type' => 'single_select', 'options' => [['name' => 'a'], ['name' => 'A']]])->assertJsonValidationErrors('options');

        $project = app(ProjectService::class)->create(User::factory()->create(), 'Team');
        $project->members()->create(['user_id' => $me->id, 'role' => ProjectMember::VIEWER]);
        $this->postJson('/fields', ['name' => 'Sprint', 'type' => 'text', 'project_id' => $project->id])->assertForbidden();
        $theirs = $project->fields()->where('system_key', Field::POINTS)->sole();
        $this->patchJson("/fields/$theirs->id", ['name' => 'Size'])->assertForbidden();
    }

    public function test_system_fields_cannot_be_renamed_or_deleted_and_keep_one_section(): void
    {
        $me = User::factory()->create();
        $section = $me->fields()->sole();
        $this->actingAs($me)->patchJson("/fields/$section->id", ['name' => 'Columns'])->assertJsonValidationErrors('name');
        $this->deleteJson("/fields/$section->id")->assertJsonValidationErrors('field');
        $this->patchJson("/fields/$section->id", ['options' => []])->assertJsonValidationErrors('options');
    }

    /** BR03.04: định dạng của field Number chỉ đổi cách hiện; kiểu khác, field hệ thống không có. */
    public function test_number_fields_have_a_format(): void
    {
        $me = User::factory()->create();
        $usd = ['kind' => 'currency', 'decimals' => 2, 'currency' => 'USD'];
        $this->actingAs($me);
        $id = $this->postJson('/fields', ['name' => 'Cost', 'type' => 'number', 'format' => $usd])->assertCreated()->assertJsonPath('format.currency', 'USD')->json('id');
        $this->assertEquals($usd, Field::find($id)->format);
        $this->patchJson("/fields/$id", ['format' => ['kind' => 'percent', 'decimals' => 0, 'currency' => 'USD']])->assertOk();
        $this->assertEquals(['kind' => 'percent', 'decimals' => 0], Field::find($id)->format);
        $this->patchJson("/fields/$id", ['name' => 'Rate'])->assertOk();
        $this->assertNotNull(Field::find($id)->format);
        $this->patchJson("/fields/$id", ['format' => null])->assertOk();
        $this->assertNull(Field::find($id)->format);

        foreach ([['kind' => 'currency', 'decimals' => 2], ['kind' => 'currency', 'decimals' => 2, 'currency' => 'XXX'], ['kind' => 'number', 'decimals' => 7], ['kind' => 'lbs', 'decimals' => 0], ['kind' => 'number']] as $bad) {
            $this->patchJson("/fields/$id", ['format' => $bad])->assertUnprocessable();
        }
        $this->postJson('/fields', ['name' => 'Note', 'type' => 'text', 'format' => $usd])->assertCreated()->assertJsonPath('format', null);
        $this->patchJson('/fields/'.$me->fields()->where('name', 'Note')->value('id'), ['format' => $usd])->assertJsonValidationErrors('format');
        $project = app(ProjectService::class)->create($me, 'Team');
        $this->patchJson('/fields/'.$project->fields()->where('system_key', Field::POINTS)->value('id'), ['format' => $usd])->assertJsonValidationErrors('format');
    }

    public function test_deleting_a_section_moves_its_tasks_and_undo_puts_them_back(): void
    {
        $me = User::factory()->create();
        $section = $me->fields()->sole();
        $first = $section->options[0];
        $this->actingAs($me)->patchJson("/fields/$section->id", ['options' => [...$section->options, ['id' => 'later', 'name' => 'Later']]])
            ->assertJson(['batch_id' => null]); // thêm section: không có gì để hoàn tác
        $task = Task::create(['creator_id' => $me->id, 'assignee_id' => $me->id, 'title' => 'T', 'status' => Task::TODO,
            'field_values' => [$section->id => 'later']]);

        $batch = $this->patchJson("/fields/$section->id", ['options' => $section->options])->json('batch_id');
        $this->assertSame($first['id'], $task->fresh()->field_values[$section->id]);

        $this->postJson("/undo/$batch")->assertOk();
        $this->assertSame([...Field::MY_SECTIONS, 'Later'], array_column($section->fresh()->options, 'name'));
        $this->assertSame('later', $task->fresh()->field_values[$section->id]);
    }

    public function test_deleting_a_field_clears_values_and_undo_brings_both_back(): void
    {
        $me = User::factory()->create();
        $this->actingAs($me);
        $id = $this->postJson('/fields', ['name' => 'Labels', 'type' => 'multi_select', 'options' => [['id' => 'x', 'name' => 'exam'], ['id' => 'y', 'name' => 'lab']]])->json('id');
        $task = Task::create(['creator_id' => $me->id, 'assignee_id' => $me->id, 'title' => 'T', 'status' => Task::TODO, 'field_values' => [$id => ['x', 'y']]]);

        $this->patchJson("/fields/$id", ['options' => [['id' => 'x', 'name' => 'exam']]]); // bỏ option: việc chỉ còn x
        $this->assertSame(['x'], $task->fresh()->field_values[$id]);

        $batch = $this->deleteJson("/fields/$id")->json('batch_id');
        $this->assertNull($task->fresh()->field_values);
        $this->postJson("/undo/$batch")->assertOk();
        $this->assertSame('Labels', Field::find($id)?->name);
        $this->assertSame(['x'], $task->fresh()->field_values[$id]);
    }
}
