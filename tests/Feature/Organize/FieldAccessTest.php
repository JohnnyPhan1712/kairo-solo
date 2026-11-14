<?php

namespace Tests\Feature\Organize;

use App\Models\Field;
use App\Models\ProjectMember;
use App\Models\Task;
use App\Models\User;
use App\Services\MyTasksService;
use App\Services\ProjectService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Đợt 20: Field access của field dự án (Mọi thành viên / Chỉ Chủ dự án / Chủ dự án và người được chọn). */
class FieldAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_only_the_owner_and_chosen_editors_edit_a_restricted_field(): void
    {
        [$owner, $chosen, $other, $viewer] = User::factory()->count(4)->create()->all();
        $project = app(ProjectService::class)->create($owner, 'Team');
        $project->members()->createMany([
            ['user_id' => $chosen->id, 'role' => ProjectMember::EDITOR],
            ['user_id' => $other->id, 'role' => ProjectMember::EDITOR],
            ['user_id' => $viewer->id, 'role' => ProjectMember::VIEWER],
        ]);
        $field = $project->fields()->create(['name' => 'Grade', 'type' => 'single_select', 'options' => [['id' => 'a', 'name' => 'A'], ['id' => 'b', 'name' => 'B']], 'position' => 5]);
        $task = Task::create(['project_id' => $project->id, 'creator_id' => $owner->id, 'title' => 'Report', 'status' => Task::TODO, 'field_values' => [$field->id => 'a']]);
        $access = "/fields/$field->id/access";

        // Chỉ Chủ dự án đổi mức quyền; người được chọn phải là Biên tập
        $this->actingAs($other)->putJson($access, ['edit_access' => 'owner'])->assertForbidden();
        $this->actingAs($owner)->putJson($access, ['edit_access' => 'selected', 'editor_ids' => [$viewer->id]])->assertJsonValidationErrors('editor_ids');
        $this->putJson($access, ['edit_access' => 'selected', 'editor_ids' => [$chosen->id]])->assertOk()
            ->assertJsonPath('field.access', 'selected')->assertJsonPath('field.editors', [(string) $chosen->id]);
        $system = $project->fields()->where('system_key', Field::SECTION)->sole();
        $this->putJson("/fields/$system->id/access", ['edit_access' => 'owner'])->assertForbidden(); // Section không khóa
        $system = $project->fields()->where('system_key', Field::POINTS)->sole();

        // Giá trị: người được chọn và Chủ dự án sửa được, Biên tập khác thì không (cả đặt lẫn bỏ giá trị)
        $this->actingAs($chosen)->patchJson("/tasks/$task->id", ['field_values' => [$field->id => 'b']])->assertOk();
        $this->actingAs($other)->patchJson("/tasks/$task->id", ['field_values' => [$field->id => 'a']])->assertJsonValidationErrors("field_values.$field->id");
        $this->patchJson("/tasks/$task->id", ['field_values' => [$field->id => null]])->assertJsonValidationErrors("field_values.$field->id");
        $this->assertSame('b', $task->fresh()->field_values[$field->id]);
        // việc mới mang giá trị của field bị khóa cũng bị chặn; field không khóa vẫn sửa bình thường
        $this->postJson('/tasks', ['title' => 'New', 'project_id' => $project->id, 'field_values' => [$field->id => 'a']])->assertJsonValidationErrors("field_values.$field->id");
        $this->patchJson("/tasks/$task->id", ['field_values' => [$system->id => 3]])->assertOk();

        // Định nghĩa: Biên tập khác không đổi tên, không xóa
        $this->patchJson("/fields/$field->id", ['name' => 'Score'])->assertForbidden();
        $this->deleteJson("/fields/$field->id")->assertForbidden();
        $this->actingAs($chosen)->patchJson("/fields/$field->id", ['name' => 'Score'])->assertOk();

        // Giao diện biết field khóa với ai
        $locked = fn (User $u) => collect(app(MyTasksService::class)->state($u, $project)['fields'])->firstWhere('id', (string) $field->id)['locked'];
        $this->assertTrue($locked($other));
        $this->assertFalse($locked($chosen));
        $this->assertFalse($locked($owner));

        // Chỉ Chủ dự án
        $this->actingAs($owner)->putJson($access, ['edit_access' => 'owner', 'editor_ids' => [$chosen->id]])->assertOk()->assertJsonPath('field.editors', []);
        $this->actingAs($chosen)->patchJson("/tasks/$task->id", ['field_values' => [$field->id => 'a']])->assertJsonValidationErrors("field_values.$field->id");
        $this->actingAs($owner)->patchJson("/tasks/$task->id", ['field_values' => [$field->id => 'a']])->assertOk();

        // Mở lại cho mọi thành viên
        $this->putJson($access, ['edit_access' => 'all'])->assertOk();
        $this->actingAs($other)->patchJson("/tasks/$task->id", ['field_values' => [$field->id => 'b']])->assertOk();

        // Story points (cột có sẵn kiểu field) khóa được như Asana
        $this->actingAs($owner)->putJson("/fields/$system->id/access", ['edit_access' => 'owner'])->assertOk();
        $this->actingAs($other)->patchJson("/tasks/$task->id", ['field_values' => [$system->id => 5]])->assertJsonValidationErrors("field_values.$system->id");
    }

    /** Như Asana: Assignee, Due date có Field access (chỉ khóa giá trị); Name thì không. */
    public function test_assignee_and_due_date_columns_can_be_restricted(): void
    {
        [$owner, $chosen, $other] = User::factory()->count(3)->create()->all();
        $project = app(ProjectService::class)->create($owner, 'Team');
        $project->members()->createMany([['user_id' => $chosen->id, 'role' => ProjectMember::EDITOR], ['user_id' => $other->id, 'role' => ProjectMember::EDITOR]]);
        $task = Task::create(['project_id' => $project->id, 'creator_id' => $owner->id, 'title' => 'Report', 'status' => Task::TODO, 'due_at' => now()->addDays(3)]);

        $this->actingAs($other)->putJson("/projects/$project->id/columns/due/access", ['edit_access' => 'owner'])->assertForbidden();
        $this->actingAs($owner)->putJson("/projects/$project->id/columns/name/access", ['edit_access' => 'owner'])->assertNotFound();
        $this->putJson("/projects/$project->id/columns/due/access", ['edit_access' => 'selected', 'editor_ids' => [$chosen->id]])->assertOk()->assertJsonPath('column.access', 'selected');
        $this->putJson("/projects/$project->id/columns/assignee/access", ['edit_access' => 'owner'])->assertOk();

        $due = now()->addDays(5)->toDateString();
        $this->actingAs($other)->patchJson("/tasks/$task->id", ['due' => $due])->assertJsonValidationErrors('due');
        $this->patchJson("/tasks/$task->id", ['start_date' => now()->addDay()->toDateString()])->assertJsonValidationErrors('due');
        $this->patchJson("/tasks/$task->id", ['assignee_id' => $other->id])->assertJsonValidationErrors('assignee_id');
        $this->patchJson("/tasks/$task->id", ['title' => 'Report v2'])->assertOk(); // Name luôn sửa được
        $this->postJson('/tasks', ['title' => 'New', 'project_id' => $project->id, 'due' => $due])->assertJsonValidationErrors('due');
        $this->actingAs($chosen)->patchJson("/tasks/$task->id", ['due' => $due])->assertOk();
        $this->actingAs($owner)->patchJson("/tasks/$task->id", ['assignee_id' => $other->id])->assertOk();

        $columns = fn (User $u) => app(MyTasksService::class)->state($u, $project)['projects'][0]['columns'];
        $this->assertTrue($columns($other)['due']['locked']);
        $this->assertFalse($columns($chosen)['due']['locked']);
        $this->assertTrue($columns($chosen)['assignee']['locked']);
    }
}
