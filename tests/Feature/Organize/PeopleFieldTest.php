<?php

namespace Tests\Feature\Organize;

use App\Models\Field;
use App\Models\Project;
use App\Models\ProjectMember;
use App\Models\Task;
use App\Models\User;
use Tests\Feature\Mcp\McpTestCase;

/** Field People (2026-11-30; BR03.04): giá trị là id thành viên, người rời dự án giữ ở giá trị cũ nhưng không chọn mới được. */
class PeopleFieldTest extends McpTestCase
{
    private Project $team;

    private User $viewer;

    private Field $field;

    private Task $work;

    protected function setUp(): void
    {
        parent::setUp();
        $this->viewer = User::factory()->create(['name' => 'Vy Viewer']);
        $this->team = $this->project($this->me, 'Team', $this->other);
        $this->team->members()->create(['user_id' => $this->viewer->id, 'role' => ProjectMember::VIEWER]);
        $this->actingAs($this->me);
        $this->field = Field::findOrFail($this->postJson('/fields', ['name' => 'Reviewer', 'type' => 'people', 'project_id' => $this->team->id])->assertCreated()->json('id'));
        $this->work = $this->task('Report', ['project_id' => $this->team->id]);
    }

    private function pick(array $ids, ?User $as = null)
    {
        return $this->actingAs($as ?? $this->me)->patchJson("/tasks/{$this->work->id}", ['field_values' => [$this->field->id => $ids]]);
    }

    private function value(): mixed
    {
        return $this->work->fresh()->field_values[$this->field->id] ?? null;
    }

    public function test_only_current_members_can_be_picked(): void
    {
        $this->pick([$this->other->id, (string) $this->viewer->id, (string) $this->other->id])->assertOk();
        $this->assertSame([(string) $this->other->id, (string) $this->viewer->id], $this->value());
        $this->assertFalse($this->viewer->can('update', $this->work)); // được chọn không có thêm quyền

        foreach ([[User::factory()->create()->id], ['x'], [[1]], [null], 'x'] as $bad) {
            $this->actingAs($this->me)->patchJson("/tasks/{$this->work->id}", ['field_values' => [$this->field->id => $bad]])->assertUnprocessable();
        }
        $this->pick([], $this->viewer)->assertForbidden();
        $this->pick([])->assertOk();
        $this->assertNull($this->value());
    }

    public function test_someone_who_left_stays_in_old_values_only(): void
    {
        $this->pick([$this->other->id])->assertOk();
        $this->team->members()->where('user_id', $this->other->id)->delete();

        $this->pick([$this->other->id, $this->viewer->id])->assertOk(); // thêm người khác, người cũ còn
        $this->pick([$this->viewer->id])->assertOk();
        $this->pick([$this->viewer->id, $this->other->id])->assertUnprocessable(); // bỏ rồi thì không chọn lại được
        $this->assertSame([(string) $this->viewer->id], $this->value());
    }

    public function test_history_undo_and_moving_to_another_project(): void
    {
        $this->pick([$this->other->id])->assertOk();
        $log = $this->getJson("/tasks/{$this->work->id}/history")->assertOk()->json();
        $this->assertStringContainsString("field_values.{$this->field->id}", json_encode($log));

        $batch = $this->deleteJson("/fields/{$this->field->id}")->assertOk()->json('batch_id');
        $this->assertNull($this->value());
        $this->postJson("/undo/$batch")->assertOk();
        $this->assertSame([(string) $this->other->id], $this->value());

        $this->patchJson("/tasks/{$this->work->id}", ['project_id' => $this->project($this->me, 'Other')->id])->assertOk();
        $this->assertNull($this->value());
    }

    public function test_csv_templates_and_mcp(): void
    {
        $this->pick([$this->other->id, $this->viewer->id])->assertOk();
        $csv = $this->post('/tasks/export', ['project' => $this->team->id, 'rows' => 'view', 'columns' => 'shown', 'subtasks' => 0, 'ids' => (string) $this->work->id, 'cols' => (string) $this->field->id])->assertOk()->getContent();
        $this->assertStringContainsString($this->other->name.'; Vy Viewer', $csv);

        // Mẫu dự án giữ field, không chép người kể cả trong bộ lọc của tab; số gõ ở dòng lọc không bị coi là id field
        $number = $this->team->fields()->create(['name' => 'Cost', 'type' => 'number', 'position' => 9]);
        $this->team->views()->first()->update(['config' => ['filters' => [
            $this->field->id => ['op' => 'any', 'v' => [(string) $this->other->id]], $number->id => ['op' => 'gt', 'v' => [], 'n' => (string) $number->id]]]]);
        $tpl = $this->postJson("/projects/{$this->team->id}/template", ['name' => 'Tpl'])->assertCreated()->json('id');
        $this->postJson('/projects', ['name' => 'Copy', 'template' => (string) $tpl])->assertCreated();
        $copy = $this->me->projects()->where('name', 'Copy')->sole();
        $this->assertSame('people', $copy->fields()->where('name', 'Reviewer')->sole()->type);
        $cost = $copy->fields()->where('name', 'Cost')->sole();
        $this->assertEquals([$cost->id => ['op' => 'gt', 'v' => [], 'n' => (string) $number->id]], $copy->views()->orderBy('position')->first()->config['filters']);

        $found = $this->mcp('search_tasks', ['field' => ['id' => $this->field->id, 'value' => (string) $this->viewer->id]]);
        $this->assertSame('Report', $this->data($found, 'tasks.0.title'));
        $this->mcp('update_tasks', ['tasks' => [['task_id' => $this->work->id, 'field_values' => [$this->field->id => [$this->me->id]]]]])->assertOk();
        $this->assertSame([(string) $this->me->id], $this->value());
    }

    public function test_a_personal_people_field_takes_people_i_share_a_project_with(): void
    {
        $mine = $this->postJson('/fields', ['name' => 'Ask', 'type' => 'people'])->assertCreated()->json('id');
        $task = $this->task('Mine');
        $set = fn (int $id) => $this->patchJson("/tasks/$task->id", ['field_values' => [$mine => [$id]]]);
        $set($this->viewer->id)->assertOk();
        $set($this->me->id)->assertOk();
        $set(User::factory()->create()->id)->assertUnprocessable();
    }
}
