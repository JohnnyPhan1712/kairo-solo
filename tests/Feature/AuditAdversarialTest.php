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
use RuntimeException;
use Tests\TestCase;

/** Kiểm tra đối nghịch audit trail: tìm cách vượt quyền, làm hỏng dữ liệu, lách lô. */
class AuditAdversarialTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private User $editor;

    private Project $project;

    private AuditService $audit;

    protected function setUp(): void
    {
        parent::setUp();
        $this->audit = app(AuditService::class);
        [$this->owner, $this->editor] = User::factory()->count(2)->create()->all();
        $this->project = app(ProjectService::class)->create($this->owner, 'Demo');
        $this->project->members()->create(['user_id' => $this->editor->id, 'role' => ProjectMember::EDITOR]);
    }

    private function lastUpdate(Task $task): AuditLog
    {
        return $task->auditLogs()->where('action', 'updated')->latest('id')->first();
    }

    public function test_personal_task_history_is_private(): void
    {
        $this->actingAs($this->owner);
        $task = Task::create(['creator_id' => $this->owner->id, 'assignee_id' => $this->owner->id, 'title' => 'A', 'status' => Task::TODO]);
        $task->update(['title' => 'B']);

        $this->actingAs($this->editor);
        $this->getJson("/tasks/$task->id/history")->assertForbidden();
        $this->postJson("/audit-logs/{$this->lastUpdate($task)->id}/restore", ['key' => 'title', 'confirm' => true])->assertForbidden();
        $this->actingAs(User::factory()->create())->getJson("/projects/{$this->project->id}/activity")->assertForbidden();
    }

    public function test_restoring_project_follows_access_rules_and_never_uses_another_projects_field(): void
    {
        // Đưa việc về "Only me" bằng Restore làm đúng như sửa thường (BR02.05): thành việc cá nhân của người thao tác,
        // không thành việc cá nhân của người khác (người khác không thấy được nữa). Người thao tác là người tạo việc vì chỉ
        // người tạo hoặc Chủ dự án được đưa việc ra khỏi dự án (chốt 2026-10-31)
        $this->actingAs($this->owner);
        $task = Task::create(['creator_id' => $this->editor->id, 'assignee_id' => $this->owner->id, 'title' => 'A', 'status' => Task::TODO]);
        $task->update(['project_id' => $this->project->id]);
        $this->actingAs($this->editor)->postJson("/audit-logs/{$this->lastUpdate($task)->id}/restore", ['key' => 'project_id', 'confirm' => true])
            ->assertOk();
        $this->assertSame([null, $this->editor->id], [$task->fresh()->project_id, $task->fresh()->assignee_id]);
        $task->update(['project_id' => $this->project->id, 'assignee_id' => $this->owner->id]);

        // Việc chuyển sang dự án khác: không đặt lại section của dự án cũ
        $other = app(ProjectService::class)->create($this->editor, 'Other');
        $section = $this->project->fields()->where('system_key', Field::SECTION)->sole();
        $task->update(['field_values' => [$section->id => $section->options[0]['id']]]);
        $this->travel(6)->minutes(); // tránh gộp 5 phút
        $task->update(['field_values' => null]);
        $log = $this->lastUpdate($task);
        $task->update(['project_id' => $other->id]);
        $this->postJson("/audit-logs/$log->id/restore", ['key' => "field_values.$section->id", 'confirm' => true])
            ->assertStatus(422);
    }

    public function test_import_undo_works_later_for_importer_or_owner_only(): void
    {
        $this->actingAs($this->editor);
        $section = $this->project->fields()->where('system_key', Field::SECTION)->sole();
        $batch = $this->audit->batch(function () use ($section) {
            $this->audit->record($this->project, 'imported', null, ['count' => 1]);
            $section->update(['options' => [...$section->options, Field::option('From CSV')]]); // section mới (BR13.14)
            $this->project->tasks()->create(['creator_id' => $this->editor->id, 'title' => 'Imported', 'status' => Task::TODO]);
        });
        $this->travel(2)->hours();

        $intruder = User::factory()->create();
        $this->project->members()->create(['user_id' => $intruder->id, 'role' => ProjectMember::EDITOR]);
        $this->actingAs($intruder)->postJson("/undo/$batch")->assertForbidden();

        $this->actingAs($this->owner)->postJson("/undo/$batch")->assertOk();
        $this->assertSoftDeleted('tasks', ['title' => 'Imported']);
        $this->assertSame(Field::PROJECT_SECTIONS, array_column($section->fresh()->options, 'name'));
    }

    public function test_undo_fails_cleanly_when_data_changed_meanwhile(): void
    {
        $this->actingAs($this->owner);
        $member = $this->project->members()->where('user_id', $this->editor->id)->first();
        $batch = $this->audit->batch(fn () => $member->delete());
        $this->project->members()->create(['user_id' => $this->editor->id, 'role' => ProjectMember::VIEWER]); // mời lại

        $this->postJson("/undo/$batch")->assertStatus(422);
        $this->assertSame(ProjectMember::VIEWER, $this->project->roleOf($this->editor));
    }

    public function test_restoring_project_and_tasks_drops_assignee_who_left(): void
    {
        $this->actingAs($this->owner);
        $task = $this->project->tasks()->create(['creator_id' => $this->owner->id, 'assignee_id' => $this->editor->id, 'title' => 'A', 'status' => Task::TODO]);
        $batch = $this->audit->batch(fn () => $this->project->delete());
        $this->audit->batch(fn () => $this->project->members()->where('user_id', $this->editor->id)->first()->delete());

        $this->postJson("/undo/$batch")->assertOk(); // việc được khôi phục trước dự án
        $this->assertNotSoftDeleted($this->project);
        $this->assertNull($task->fresh()->assignee_id);
    }

    public function test_failed_batch_rolls_back_and_does_not_leak(): void
    {
        $this->actingAs($this->owner);
        $task = $this->project->tasks()->create(['creator_id' => $this->owner->id, 'title' => 'A', 'status' => Task::TODO]);
        try {
            $this->audit->batch(function () use ($task) {
                $task->delete();
                throw new RuntimeException('boom');
            });
        } catch (RuntimeException) {
        }
        $this->assertNotSoftDeleted($task);
        $this->assertFalse($task->auditLogs()->where('action', 'deleted')->exists());

        $this->expectException(LogicException::class); // lô đã đóng, không dùng lại id cũ
        $task->delete();
    }

    public function test_audit_logs_cannot_be_edited_or_deleted(): void
    {
        $log = AuditLog::first();
        $this->assertThrows(fn () => $log->update(['action' => 'x']), LogicException::class);
        $this->assertThrows(fn () => $log->delete(), LogicException::class);
    }
}
