<?php

namespace Tests\Feature\Tasks;

use App\Models\Field;
use App\Models\Project;
use App\Models\ProjectMember;
use App\Models\Task;
use App\Models\User;
use App\Models\View;
use Illuminate\Database\QueryException;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Rà soát Đợt 15: D2 trạng thái pending, D4 tasks.assigned_by/assigned_at, D5 khóa duy nhất của field hệ thống và tab mặc định. */
class PendingStatusTest extends TestCase
{
    use RefreshDatabase;

    private const MIGRATION = 'migrations/2026_11_18_000200_add_pending_status_assigner_and_unique_keys.php';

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

    /** D2 + D4: giao người khác là pending, người giao đọc ở cột (xóa nhật ký vẫn đúng); Accept sang todo; Inbox có cả mục cá nhân và việc chờ Accept. */
    public function test_a_task_given_to_someone_is_pending_with_its_assigner_until_accepted(): void
    {
        $this->actingAs($this->owner)->postJson('/tasks', ['title' => 'Given', 'project_id' => $this->project->id])->assertCreated();
        $task = Task::latest('id')->first();
        $this->travelTo('2026-11-18 09:00:00');
        $this->patchJson("/tasks/$task->id", ['assignee_id' => $this->editor->id])->assertJson(['status' => 'pending', 'pending' => true]);
        $this->assertSame([Task::PENDING, $this->owner->id], [$task->fresh()->status, $task->fresh()->assigned_by]);

        $mine = Task::create(['creator_id' => $this->editor->id, 'assignee_id' => $this->editor->id, 'title' => 'Mail', 'status' => Task::INBOX, 'source' => 'email']);
        DB::table('audit_logs')->delete(); // người giao không còn đọc từ nhật ký
        $rows = collect($this->actingAs($this->editor)->getJson('/inbox')->assertOk()->json())->keyBy('title');
        $this->assertSame(['Given', 'Mail'], $rows->keys()->sort()->values()->all());
        $this->assertSame([true, $this->owner->name, '2026-11-18T09:00:00+00:00'], [$rows['Given']['pending'], $rows['Given']['from'], $rows['Given']['assigned_at']]);
        $this->assertSame([false, null], [$rows['Mail']['pending'], $rows['Mail']['assigned_at']]);

        $this->patchJson("/tasks/$task->id/status", ['action' => 'accept'])->assertOk()->assertJson(['status' => 'todo']);
        $this->assertSame(['Mail'], collect($this->getJson('/inbox')->json())->pluck('title')->all());
        $this->assertSame(Task::INBOX, $mine->fresh()->status);

        // Gỡ người phụ trách thì không còn người giao
        $this->actingAs($this->owner)->patchJson("/tasks/$task->id", ['assignee_id' => null])->assertOk();
        $this->assertSame([null, null], [$task->fresh()->assigned_by, $task->fresh()->assigned_at]);
    }

    /** D2: CHECK của tasks giữ đúng nghĩa: inbox chỉ là việc cá nhân, pending chỉ là việc dự án. */
    public function test_inbox_is_personal_and_pending_belongs_to_a_project(): void
    {
        $make = fn (array $a) => fn () => Task::create($a + ['creator_id' => $this->owner->id, 'assignee_id' => $this->editor->id, 'title' => 'x']);
        $this->assertThrows($make(['project_id' => $this->project->id, 'status' => Task::INBOX]), QueryException::class, 'tasks_chk_3');
        $this->assertThrows($make(['status' => Task::PENDING]), QueryException::class, 'tasks_chk_3');
        $this->assertThrows($make(['status' => 'waiting']), QueryException::class, 'tasks_chk_3');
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
     * Migration trên dữ liệu cũ: việc dự án inbox thành pending, mục Inbox cá nhân giữ nguyên; người giao, lúc giao lấy từ lần đặt
     * người phụ trách gần nhất; dữ liệu trùng chặn migration trước khi đổi gì.
     */
    public function test_the_migration_converts_old_data_and_stops_on_duplicates(): void
    {
        $migration = require database_path(self::MIGRATION);
        $migration->down(); // DDL của MySQL tự commit: dữ liệu dưới đây phải tự dọn ở finally
        $ids = [];
        try {
            $mk = function (array $a) use (&$ids) {
                return $ids[] = DB::table('tasks')->insertGetId($a + ['creator_id' => $this->owner->id, 'title' => 'x', 'source' => 'manual', 'created_at' => now(), 'updated_at' => now()]);
            };
            $pending = $mk(['project_id' => $this->project->id, 'assignee_id' => $this->editor->id, 'status' => 'inbox']);
            $item = $mk(['assignee_id' => $this->owner->id, 'status' => 'inbox']);
            $unassigned = $mk(['project_id' => $this->project->id, 'status' => 'todo']);
            $log = fn (int $task, ?int $by, ?int $assignee, string $at) => DB::table('audit_logs')->insert(['user_id' => $by, 'project_id' => $this->project->id,
                'action' => 'updated', 'auditable_type' => 'task', 'auditable_id' => $task, 'new_values' => json_encode(['assignee_id' => $assignee]), 'created_at' => $at]);
            $log($pending, $this->editor->id, $this->editor->id, '2026-11-01 08:00:00');
            $log($pending, $this->owner->id, $this->editor->id, '2026-11-03 08:00:00'); // lần giao gần nhất
            $log($pending, $this->owner->id, null, '2026-11-04 08:00:00'); // bỏ giao: không phải lần giao
            $log($unassigned, $this->owner->id, $this->editor->id, '2026-11-02 08:00:00'); // giao rồi gỡ (không ghi nhật ký)

            $double = DB::table('fields')->insertGetId(['project_id' => $this->project->id, 'options' => '[]'] + Field::section(['Old']));
            $this->assertThrows(fn () => $migration->up(), \RuntimeException::class, "fields project_id={$this->project->id} system_key=section");
            DB::table('fields')->where('id', $double)->delete();
            $migration->up();

            $row = fn (int $id) => DB::table('tasks')->where('id', $id)->first(['status', 'assigned_by', 'assigned_at']);
            $this->assertEquals((object) ['status' => 'pending', 'assigned_by' => $this->owner->id, 'assigned_at' => '2026-11-03 08:00:00'], $row($pending));
            $this->assertEquals((object) ['status' => 'inbox', 'assigned_by' => null, 'assigned_at' => null], $row($item));
            $this->assertEquals((object) ['status' => 'todo', 'assigned_by' => null, 'assigned_at' => null], $row($unassigned));
        } finally {
            DB::table('audit_logs')->whereIn('auditable_id', $ids)->where('auditable_type', 'task')->delete();
            DB::table('tasks')->whereIn('id', $ids)->delete();
        }
    }
}
