<?php

namespace Tests\Feature\Tasks;

use App\Models\Field;
use App\Models\InboxNotification;
use App\Models\Project;
use App\Models\ProjectMember;
use App\Models\Task;
use App\Models\User;
use App\Models\View;
use App\Services\MyTasksService;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Giao việc như Asana (2026-11-19, bỏ Inbox và Pending): giao là todo vào thẳng My tasks, dòng "assigned" ở Inbox.
 * Rà soát Đợt 15: D4 tasks.assigned_by/assigned_at, D5 khóa duy nhất của field hệ thống và tab mặc định.
 */
class AssignmentTest extends TestCase
{
    use RefreshDatabase;

    private const OLD_MIGRATION = 'migrations/2026_11_18_000200_add_pending_status_assigner_and_unique_keys.php';

    private const MIGRATION = 'migrations/2026_11_19_000500_drop_inbox_and_pending_status.php';

    private User $owner;

    private User $editor;

    private Project $project;

    protected function setUp(): void
    {
        parent::setUp();
        [$this->owner, $this->editor] = User::factory()->count(2)->create()->all();
        $this->project = $this->courseProject($this->owner, 'Demo');
        $this->project->members()->create(['user_id' => $this->editor->id, 'role' => ProjectMember::EDITOR]);
    }

    private function assigned(User $to): array
    {
        return InboxNotification::where(['user_id' => $to->id, 'type' => 'assigned'])->orderBy('id')->get(['task_id', 'actor_id'])
            ->map(fn ($n) => [$n->task_id, $n->actor_id])->all();
    }

    /** BR02.03: giao người khác là todo, vào section đầu, cuối My tasks của họ, có dòng assigned; tự nhận không có dòng nào. */
    public function test_a_task_given_to_someone_goes_straight_to_their_my_tasks(): void
    {
        $this->actingAs($this->owner)->postJson('/tasks', ['title' => 'Given', 'project_id' => $this->project->id])->assertCreated();
        $task = Task::latest('id')->first();
        $this->travelTo('2026-11-19 09:00:00');
        $this->patchJson("/tasks/$task->id", ['assignee_id' => $this->editor->id])->assertOk()->assertJson(['status' => 'todo'])->assertJsonMissingPath('pending');
        $task->refresh();
        $section = Field::sectionOf($this->editor);
        $this->assertSame([Task::TODO, $this->owner->id, $section->options[0]['id']], [$task->status, $task->assigned_by, $task->field_values[$section->id]]);
        $this->assertNotNull($task->my_position);
        $this->assertSame([[$task->id, $this->owner->id]], $this->assigned($this->editor));
        $state = app(MyTasksService::class)->state($this->editor);
        $this->assertContains($task->id, collect($state['tasks'])->pluck('id')->all());

        // Việc con giao lúc tạo cũng vậy; tự nhận không có dòng
        $this->actingAs($this->owner)->postJson('/tasks', ['title' => 'Sub', 'parent_id' => $task->id, 'assignee_id' => $this->editor->id])->assertCreated();
        $sub = Task::latest('id')->first();
        $this->assertSame([Task::TODO, true], [$sub->status, isset($sub->field_values[$section->id])]);
        $this->assertCount(2, $this->assigned($this->editor));
        $this->patchJson("/tasks/$task->id", ['assignee_id' => $this->owner->id])->assertOk();
        $this->assertSame([], $this->assigned($this->owner));

        // Accept, Decline không còn
        $this->patchJson("/tasks/$task->id/status", ['action' => 'accept'])->assertUnprocessable();
        // Gỡ người phụ trách thì không còn người giao
        $this->patchJson("/tasks/$task->id", ['assignee_id' => null])->assertOk();
        $this->assertSame([null, null], [$task->fresh()->assigned_by, $task->fresh()->assigned_at]);
    }

    /** BR02.02: CHECK của tasks chỉ còn todo, done. */
    public function test_only_todo_and_done_are_statuses(): void
    {
        $make = fn (array $a) => fn () => Task::create($a + ['creator_id' => $this->owner->id, 'assignee_id' => $this->owner->id, 'title' => 'x']);
        foreach (['inbox', 'pending', 'waiting'] as $status) {
            $this->assertThrows($make(['status' => $status]), QueryException::class, 'tasks_chk_3');
        }
    }

    /** D5: mỗi dự án, mỗi người một field cho mỗi system_key và một tab mặc định. */
    public function test_system_fields_and_default_tabs_cannot_be_doubled(): void
    {
        $this->assertThrows(fn () => $this->project->fields()->create(Field::section(['Again'])), UniqueConstraintViolationException::class);
        $this->assertThrows(fn () => $this->project->fields()->create(Field::storyPoints()), UniqueConstraintViolationException::class);
        $this->assertSame(1, $this->project->views()->where('is_default', true)->count()); // dự án mới có tab mặc định
        $this->assertThrows(fn () => $this->project->views()->create(['name' => 'Two', 'type' => 'board', 'position' => 9, 'is_default' => true]), UniqueConstraintViolationException::class);
        $this->project->views()->create(['name' => 'Plain', 'type' => 'board', 'position' => 9, 'is_default' => false]); // tab thường không vướng

        // My tasks: người dùng mới đã có section và tab mặc định (User::created)
        $this->assertThrows(fn () => $this->owner->fields()->create(Field::section(['Again'])), UniqueConstraintViolationException::class);
        $this->assertThrows(fn () => $this->owner->views()->create(['name' => 'Board', 'type' => 'board', 'position' => 9, 'is_default' => true]), UniqueConstraintViolationException::class);
        $this->project->fields()->create(['name' => 'Plain', 'type' => 'text', 'position' => 5]); // field thường không có system_key
        $this->assertSame(1, View::where('project_id', $this->project->id)->where('is_default', true)->count());
    }

    /**
     * Migration Đợt 15 trên dữ liệu cũ: người giao, lúc giao lấy từ lần đặt người phụ trách gần nhất; dữ liệu trùng chặn migration
     * trước khi đổi gì. Chạy lại migration 2026-11-19 ở cuối để CHECK về như hiện tại (DDL của MySQL không hoàn tác được).
     */
    public function test_the_assigner_migration_reads_the_log_and_stops_on_duplicates(): void
    {
        $new = require database_path(self::MIGRATION);
        $old = require database_path(self::OLD_MIGRATION);
        $new->down();
        $old->down();
        $ids = [];
        try {
            $mk = function (array $a) use (&$ids) {
                return $ids[] = DB::table('tasks')->insertGetId($a + ['creator_id' => $this->owner->id, 'title' => 'x', 'source' => 'manual', 'created_at' => now(), 'updated_at' => now()]);
            };
            $given = $mk(['project_id' => $this->project->id, 'assignee_id' => $this->editor->id, 'status' => 'todo']);
            $unassigned = $mk(['project_id' => $this->project->id, 'status' => 'todo']);
            $log = fn (int $task, ?int $by, ?int $assignee, string $at) => DB::table('audit_logs')->insert(['user_id' => $by, 'project_id' => $this->project->id,
                'action' => 'updated', 'auditable_type' => 'task', 'auditable_id' => $task, 'new_values' => json_encode(['assignee_id' => $assignee]), 'created_at' => $at]);
            $log($given, $this->editor->id, $this->editor->id, '2026-11-01 08:00:00');
            $log($given, $this->owner->id, $this->editor->id, '2026-11-03 08:00:00'); // lần giao gần nhất
            $log($given, $this->owner->id, null, '2026-11-04 08:00:00'); // bỏ giao: không phải lần giao
            $log($unassigned, $this->owner->id, $this->editor->id, '2026-11-02 08:00:00'); // giao rồi gỡ (không ghi nhật ký)

            $double = DB::table('fields')->insertGetId(['project_id' => $this->project->id, 'options' => '[]'] + Field::section(['Old']));
            $this->assertThrows(fn () => $old->up(), \RuntimeException::class, "fields project_id={$this->project->id} system_key=section");
            DB::table('fields')->where('id', $double)->delete();
            $old->up();

            $row = fn (int $id) => DB::table('tasks')->where('id', $id)->first(['assigned_by', 'assigned_at']);
            $this->assertEquals((object) ['assigned_by' => $this->owner->id, 'assigned_at' => '2026-11-03 08:00:00'], $row($given));
            $this->assertEquals((object) ['assigned_by' => null, 'assigned_at' => null], $row($unassigned));
        } finally {
            DB::table('audit_logs')->whereIn('auditable_id', $ids)->where('auditable_type', 'task')->delete();
            DB::table('tasks')->whereIn('id', $ids)->delete();
            $new->up();
        }
    }

    /** Migration 2026-11-19: việc inbox/pending thành todo vào My tasks người phụ trách (inbox chưa giao: người tạo); việc trong Trash chỉ đổi trạng thái. */
    public function test_the_migration_moves_inbox_and_pending_tasks_to_my_tasks(): void
    {
        $migration = require database_path(self::MIGRATION);
        $migration->down(); // DDL tự commit: dữ liệu dưới đây phải tự dọn ở finally
        $ids = [];
        try {
            $mk = function (array $a) use (&$ids) {
                return $ids[] = DB::table('tasks')->insertGetId($a + ['creator_id' => $this->owner->id, 'title' => 'x', 'source' => 'manual', 'created_at' => now(), 'updated_at' => now()]);
            };
            $pending = $mk(['project_id' => $this->project->id, 'assignee_id' => $this->editor->id, 'status' => 'pending']);
            $loose = $mk(['status' => 'inbox']); // không có người phụ trách: gán người tạo
            $trashed = $mk(['assignee_id' => $this->owner->id, 'status' => 'inbox', 'deleted_at' => now()]);
            $migration->up();

            $row = fn (int $id) => DB::table('tasks')->where('id', $id)->first(['status', 'assignee_id', 'my_position', 'field_values']);
            $sec = fn (User $u) => Field::sectionOf($u);
            $p = $row($pending);
            $this->assertSame(['todo', $this->editor->id], [$p->status, $p->assignee_id]);
            $this->assertSame($sec($this->editor)->options[0]['id'], json_decode($p->field_values, true)[$sec($this->editor)->id]);
            $l = $row($loose);
            $this->assertSame(['todo', $this->owner->id, true], [$l->status, $l->assignee_id, $l->my_position !== null]);
            $this->assertSame('todo', $row($trashed)->status);
            $this->assertThrows(fn () => DB::table('tasks')->where('id', $pending)->update(['status' => 'pending']), QueryException::class, 'tasks_chk_3');
        } finally {
            DB::table('tasks')->whereIn('id', $ids)->delete();
        }
    }
}
