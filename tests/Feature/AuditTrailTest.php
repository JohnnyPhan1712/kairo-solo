<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Field;
use App\Models\Project;
use App\Models\ProjectMember;
use App\Models\Task;
use App\Models\User;
use App\Services\AuditService;
use App\Services\ProjectService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use LogicException;
use Tests\TestCase;

/** Lịch sử và khôi phục (UC12.01–UC12.04, BR12.01, BR12.04, BR12.07). */
class AuditTrailTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private User $editor;

    private User $viewer;

    private Project $project;

    private AuditService $audit;

    protected function setUp(): void
    {
        parent::setUp();
        $this->audit = app(AuditService::class);
        [$this->owner, $this->editor, $this->viewer] = User::factory()->count(3)->create()->all();
        $this->project = app(ProjectService::class)->create($this->owner, 'Demo');
        $this->project->members()->createMany([
            ['user_id' => $this->editor->id, 'role' => ProjectMember::EDITOR],
            ['user_id' => $this->viewer->id, 'role' => ProjectMember::VIEWER],
        ]);
    }

    private function task(array $attrs = []): Task
    {
        return $this->project->tasks()->create($attrs + ['creator_id' => $this->editor->id, 'title' => 'A', 'status' => Task::TODO]);
    }

    private function logs(Task $task, string $action = 'updated')
    {
        return $task->auditLogs()->where('action', $action)->orderBy('id')->get();
    }

    public function test_edits_by_same_person_on_same_field_merge_within_five_minutes(): void
    {
        $this->actingAs($this->editor);
        $task = $this->task();
        $task->update(['title' => 'B']);
        $task->update(['title' => 'C']);
        $this->assertCount(1, $this->logs($task));
        $this->assertSame([['title' => 'A'], ['title' => 'C']], [$this->logs($task)[0]->old_values, $this->logs($task)[0]->new_values]);

        $task->update(['description' => 'x']); // khác trường: dòng mới
        $this->travel(6)->minutes();
        $task->update(['description' => 'y']); // quá 5 phút: dòng mới
        $this->assertCount(3, $this->logs($task));
    }

    public function test_completion_is_its_own_action_and_personal_fields_stay_private(): void
    {
        $this->actingAs($this->editor);
        $task = $this->task(['assignee_id' => $this->editor->id]);
        $task->update(['status' => Task::DONE, 'completed_at' => now()]);
        $this->assertCount(1, $this->logs($task, 'completed'));

        $personal = $this->editor->fields()->sole();
        $task->update(['field_values' => [$personal->id => $personal->options[0]['id']]]);
        $this->assertCount(0, $this->logs($task)); // BR03.04
    }

    public function test_created_and_deleted_snapshots_leave_out_personal_field_values(): void
    {
        $this->actingAs($this->editor);
        $personal = $this->editor->fields()->sole();
        $section = $this->project->fields()->where('system_key', Field::SECTION)->sole();
        $values = [$personal->id => $personal->options[0]['id'], $section->id => $section->options[0]['id']];
        $task = $this->task(['assignee_id' => $this->editor->id, 'field_values' => $values]);
        $this->audit->batch(fn () => $task->delete());

        // BR03.04: Activity, History của cả nhóm không thấy field cá nhân; field dự án vẫn ghi
        foreach (['created' => 'new_values', 'deleted' => 'old_values'] as $action => $column) {
            $this->assertSame([(string) $section->id => $section->options[0]['id']], $this->logs($task, $action)[0]->$column['field_values']);
        }
        $this->actingAs($this->viewer)->getJson("/projects/{$this->project->id}/activity")->assertOk()->assertDontSee($personal->options[0]['id']);

        // Việc cá nhân chỉ chủ thấy nên snapshot giữ nguyên
        $mine = Task::create(['creator_id' => $this->editor->id, 'assignee_id' => $this->editor->id, 'title' => 'Mine', 'status' => Task::TODO,
            'field_values' => [$personal->id => $personal->options[0]['id']]]);
        $this->assertSame([(string) $personal->id => $personal->options[0]['id']], $this->logs($mine, 'created')[0]->new_values['field_values']);
    }

    public function test_moving_a_task_out_leaves_a_row_in_the_activity_of_the_project_it_left(): void
    {
        $other = app(ProjectService::class)->create($this->editor, 'Other');
        $toOther = $this->task(['assignee_id' => $this->editor->id]);
        $toMe = $this->task(['assignee_id' => $this->editor->id]);
        $this->actingAs($this->editor);
        $this->patchJson("/tasks/$toOther->id", ['project_id' => $other->id])->assertOk();
        $this->patchJson("/tasks/$toMe->id", ['project_id' => null])->assertOk();

        // BR12.01: dự án mất việc thấy ai chuyển đi đâu
        $rows = collect($this->actingAs($this->owner)->getJson("/projects/{$this->project->id}/activity")->assertOk()->json('data'))
            ->where('action', 'updated')->pluck('object_id')->all();
        $this->assertEqualsCanonicalizing([$toOther->id, $toMe->id], $rows);
    }

    public function test_delete_outside_a_batch_is_refused(): void
    {
        $this->expectException(LogicException::class);
        $this->task()->delete();
    }

    public function test_undo_restores_the_whole_batch_but_not_items_deleted_earlier(): void
    {
        $this->actingAs($this->editor);
        $task = $this->task();
        $sub = $this->task(['parent_id' => $task->id]);
        $earlier = $this->task(['parent_id' => $task->id]);
        $comment = $task->comments()->create(['author_id' => $this->editor->id, 'body' => 'hi']);
        $this->audit->batch(fn () => $earlier->delete());

        $batch = $this->audit->batch(fn () => $task->delete());
        $this->assertSoftDeleted($sub);
        $this->assertSoftDeleted($comment);

        $this->postJson("/undo/$batch")->assertOk();
        $this->assertNotSoftDeleted($task);
        $this->assertNotSoftDeleted($sub);
        $this->assertNotSoftDeleted($comment);
        $this->assertSoftDeleted($earlier);
    }

    public function test_undo_is_only_for_own_recent_batch(): void
    {
        $this->actingAs($this->editor);
        $batch = $this->audit->batch(fn () => $this->task()->delete());

        $this->actingAs($this->owner)->postJson("/undo/$batch")->assertForbidden();
        $this->travel(61)->seconds();
        $this->actingAs($this->editor)->postJson("/undo/$batch")->assertForbidden();
    }

    public function test_undo_section_and_field_deletion_brings_back_options_and_values(): void
    {
        $this->actingAs($this->editor);
        $section = $this->project->fields()->where('system_key', Field::SECTION)->sole();
        $section->update(['options' => [...$section->options, Field::option('Review')]]);
        [$first, $review] = array_column($section->options, 'id');
        $custom = $this->project->fields()->create(['name' => 'Size', 'type' => 'text', 'position' => 2]);
        $task = $this->task(['field_values' => [$section->id => $review, $custom->id => 'L']]);

        // Xóa section Review: việc về section đầu; xóa field Size: giá trị bị bỏ (BR03.03, BR03.04)
        $batch = $this->audit->batch(function () use ($section, $custom, $task, $first) {
            $section->update(['options' => array_slice($section->options, 0, 1)]);
            $custom->delete();
            $task->update(['field_values' => [$section->id => $first]]);
        });
        $this->assertModelMissing($custom);

        $this->postJson("/undo/$batch")->assertOk();
        $this->assertSame([...Field::PROJECT_SECTIONS, 'Review'], array_column($section->fresh()->options, 'name'));
        $this->assertSame('Size', Field::find($custom->id)?->name);
        $this->assertEquals([$section->id => $review, $custom->id => 'L'], $task->fresh()->field_values);
    }

    public function test_restore_value_asks_when_changed_later_and_rejects_invalid_values(): void
    {
        $this->actingAs($this->editor);
        $task = $this->task(['assignee_id' => $this->editor->id]);
        $task->update(['title' => 'B']);
        $this->travel(6)->minutes();
        $task->update(['title' => 'C']);
        $first = $this->logs($task)->first();

        $this->postJson("/audit-logs/$first->id/restore", ['key' => 'title'])->assertStatus(409);
        $this->postJson("/audit-logs/$first->id/restore", ['key' => 'title', 'confirm' => true])->assertOk();
        $this->assertSame('A', $task->fresh()->title);
        $this->assertSame(['title' => 'A'], $this->logs($task)->last()->new_values); // dòng mới, không gộp

        $this->actingAs($this->viewer)->postJson("/audit-logs/$first->id/restore", ['key' => 'title', 'confirm' => true])->assertForbidden();

        // Người phụ trách cũ đã rời dự án (BR12.04)
        $this->actingAs($this->owner);
        $task->update(['assignee_id' => $this->owner->id]);
        $this->audit->batch(fn () => $this->project->members()->where('user_id', $this->editor->id)->first()->delete());
        $log = $task->auditLogs()->latest('id')->where('action', 'updated')->first();
        $this->postJson("/audit-logs/$log->id/restore", ['key' => 'assignee_id', 'confirm' => true])
            ->assertStatus(422)->assertJson(['message' => 'This person is not a member of the project.']);
    }

    public function test_trash_shows_what_i_deleted_and_respects_project_rules(): void
    {
        $this->actingAs($this->editor);
        $task = $this->task();
        $this->audit->batch(fn () => $task->delete());
        $this->getJson('/trash')->assertOk()->assertJsonPath('0.id', $task->id)->assertJsonPath('0.can_restore', true);
        $this->actingAs($this->owner)->getJson('/trash')->assertExactJson([]); // Trash của từng người

        // Bị hạ xuống Chỉ xem: Restore bị tắt kèm lý do, gọi thẳng thì 403
        $this->project->members()->where('user_id', $this->editor->id)->update(['role' => ProjectMember::VIEWER]);
        $this->actingAs($this->editor)->getJson('/trash')->assertJsonPath('0.can_restore', false);
        $this->postJson("/trash/task/$task->id/restore")->assertForbidden();

        // Chủ dự án khôi phục mục người khác xóa (từ Activity)
        $this->getJson("/projects/{$this->project->id}/activity")->assertJsonPath('data.0.state', 'in_trash');
        $this->actingAs($this->owner)->postJson("/trash/task/$task->id/restore")->assertOk();
        $this->assertNotSoftDeleted($task);
    }

    public function test_activity_rows_name_what_they_touched_and_what_to_open(): void
    {
        $this->actingAs($this->editor);
        $task = $this->task(['title' => 'Report']);
        $sub = $this->task(['title' => 'Draft', 'parent_id' => $task->id]);
        $id = $this->postJson("/tasks/$task->id/comments", ['body' => 'hi'])->json('id');
        $this->deleteJson("/comments/$id");
        $gone = $this->task(['title' => 'Old survey']);
        $this->audit->batch(fn () => $gone->delete());
        $gone->forceDelete(); // đã dọn khỏi Trash: tên lấy từ old_values (BR12.01)
        $this->project->members()->where('user_id', $this->viewer->id)->first()->update(['role' => ProjectMember::EDITOR]);

        $rows = collect($this->getJson("/projects/{$this->project->id}/activity")->assertOk()->json('data'))
            ->map(fn ($r) => [$r['type'], $r['action'], $r['kind'], $r['ref'], $r['name']]);
        $this->assertContains(['task', 'created', 'subtask', $task->id, 'Draft'], $rows);
        $this->assertContains(['comment', 'deleted', 'task', $task->id, 'Report'], $rows);
        $this->assertContains(['task', 'deleted', 'task', null, 'Old survey'], $rows);
        $this->assertContains(['project_member', 'updated', 'project_member', $this->project->members()->where('user_id', $this->viewer->id)->value('id'), $this->viewer->name], $rows);
        // Lọc theo người (UC12.03 bước 3)
        $this->getJson("/projects/{$this->project->id}/activity?user={$this->owner->id}")->assertJsonCount(0, 'data');
    }

    public function test_trash_page_says_what_each_item_is_where_and_what_comes_back_with_it(): void
    {
        $this->actingAs($this->editor);
        $section = $this->project->fields()->where('system_key', Field::SECTION)->sole();
        $task = $this->task(['title' => 'Report', 'description' => 'Draft', 'assignee_id' => $this->editor->id,
            'field_values' => [$section->id => $section->options[0]['id']]]);
        $this->task(['title' => 'Outline', 'parent_id' => $task->id]);
        $this->postJson("/tasks/$task->id/comments", ['body' => 'hi'])->assertCreated();
        $this->audit->batch(fn () => $task->delete());

        $this->getJson('/trash')->assertOk()->assertJsonCount(1)->assertJson([[
            'kind' => 'task', 'where' => $section->options[0]['name'], 'with' => '1 subtask, 1 comment',
            'task' => ['assignee' => $this->editor->name, 'description' => 'Draft', 'subtasks' => ['Outline'], 'comments' => [['body' => 'hi']]],
        ]]);
        $this->get('/trash')->assertOk()->assertSee('trashPage', false)->assertSee('Report');
    }

    public function test_deleting_a_project_puts_only_the_project_in_trash(): void
    {
        $this->actingAs($this->owner);
        $task = $this->task();
        $this->audit->batch(fn () => $this->project->delete());
        $this->assertSoftDeleted($task);

        $this->getJson('/trash')->assertJsonCount(1)->assertJsonPath('0.type', 'project');
        $this->postJson("/trash/task/$task->id/restore")->assertForbidden()->assertJson(['message' => 'Restore the project first.']);
        $this->postJson("/trash/project/{$this->project->id}/restore")->assertOk();
        $this->assertNotSoftDeleted($task);
    }

    public function test_purge_removes_items_older_than_30_days_but_keeps_logs(): void
    {
        $this->actingAs($this->editor);
        $task = $this->task();
        $this->audit->batch(fn () => $task->delete());
        $this->travel(31)->days();

        $this->artisan('trash:purge')->assertSuccessful();
        $this->assertModelMissing($task);
        $this->assertTrue(AuditLog::where('auditable_id', $task->id)->where('action', 'deleted')->exists());
        $this->actingAs($this->owner)->getJson("/projects/{$this->project->id}/activity")
            ->assertJsonPath('data.0.state', 'permanently_deleted');
    }
}
