<?php

namespace Tests\Feature\Planner;

use App\Models\AuditLog;
use App\Models\ProjectMember;
use App\Models\Task;
use App\Models\TimeBlock;
use App\Models\User;
use App\Services\MembershipService;
use App\Services\PlannerService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Planner (2026-11-07): thời lượng ước tính, ngày kế hoạch (BR23 mở rộng), khối giờ không được kết thúc sau hạn (BR25). */
class PlanningTest extends TestCase
{
    use RefreshDatabase;

    private User $me;

    protected function setUp(): void
    {
        parent::setUp();
        $this->me = User::factory()->create(['timezone' => 'Asia/Ho_Chi_Minh']);
        $this->actingAs($this->me);
    }

    /** Ngày cách hôm nay $days ngày theo múi giờ của tôi. */
    private function day(int $days): string
    {
        return now('Asia/Ho_Chi_Minh')->addDays($days)->toDateString();
    }

    private function mine(array $data = []): array
    {
        return $this->postJson('/tasks', $data + ['title' => 'Essay'])->assertCreated()->json();
    }

    public function test_estimate_and_planned_day_are_set_and_cleared_on_create_and_edit(): void
    {
        $this->assertSame([null, ''], array_values(array_intersect_key($this->mine(), array_flip(['estimate', 'planned']))));
        $task = $this->mine(['estimate' => 75, 'planned' => $this->day(1)]);
        $this->assertSame([75, $this->day(1)], [$task['estimate'], $task['planned']]);

        $this->patchJson("/tasks/{$task['id']}", ['estimate' => 25, 'planned' => $this->day(3)])->assertOk()
            ->assertJson(['estimate' => 25, 'planned' => $this->day(3)]);
        $this->patchJson("/tasks/{$task['id']}", ['estimate' => null, 'planned' => null])->assertOk()
            ->assertJson(['estimate' => null, 'planned' => '']);

        foreach ([['estimate' => 4], ['estimate' => 1441], ['estimate' => 'x'], ['planned' => '2026-11-09T10:00'], ['planned' => 'tomorrow']] as $bad) {
            $this->patchJson("/tasks/{$task['id']}", $bad)->assertJsonValidationErrors(array_key_first($bad));
        }

        // Thời lượng vào nhật ký (Restore được), ngày kế hoạch thì không (như dời khối giờ, BR39)
        $logs = AuditLog::where(['auditable_type' => 'task', 'auditable_id' => $task['id']])->get();
        $this->assertTrue($logs->contains(fn ($l) => array_key_exists('estimate_minutes', $l->new_values ?? [])));
        $this->assertFalse($logs->contains(fn ($l) => array_key_exists('planned_on', ($l->new_values ?? []) + ($l->old_values ?? []))));
        $log = $logs->first(fn ($l) => $l->action === 'updated' && array_key_exists('estimate_minutes', $l->old_values ?? []));
        $this->postJson("/audit-logs/$log->id/restore", ['key' => 'estimate_minutes', 'confirm' => true])->assertOk();
        $this->assertSame(75, Task::find($task['id'])->estimate_minutes);
    }

    public function test_only_open_non_milestone_tasks_assigned_to_me_can_be_planned(): void
    {
        $other = User::factory()->create();
        $project = $this->courseProject($this->me, 'Demo');
        $project->members()->create(['user_id' => $other->id, 'role' => ProjectMember::EDITOR]);
        $parent = $this->mine();
        $make = fn (array $attrs) => Task::create($attrs + ['creator_id' => $this->me->id, 'assignee_id' => $this->me->id, 'title' => 'X', 'status' => Task::TODO]);

        $cases = [
            'done' => $make(['status' => Task::DONE]),
            'milestone' => $make(['is_milestone' => true]),
            'unassigned' => $make(['project_id' => $project->id, 'assignee_id' => null]),
            'theirs' => $make(['project_id' => $project->id, 'assignee_id' => $other->id]),
        ];
        foreach ($cases as $task) {
            $this->patchJson("/tasks/$task->id", ['planned' => $this->day(1)])
                ->assertJsonValidationErrors(['planned' => 'Only open tasks assigned to you can be planned.']);
            $this->patchJson("/tasks/$task->id", ['planned' => null])->assertOk(); // bỏ kế hoạch luôn được
        }
        // Đợt 5: việc con của tôi lên kế hoạch được như việc thường
        $sub = $make(['parent_id' => $parent['id']]);
        $this->patchJson("/tasks/$sub->id", ['planned' => $this->day(1)])->assertOk();
        // Tạo việc dự án (chưa giao ai) kèm ngày kế hoạch cũng bị từ chối
        $this->postJson('/tasks', ['title' => 'P', 'project_id' => $project->id, 'planned' => $this->day(1)])->assertJsonValidationErrors('planned');
    }

    public function test_planned_day_starts_before_the_due_date_in_my_timezone_unless_overdue(): void
    {
        $id = $this->mine(['due' => $this->day(2).'T00:00'])['id'];
        $label = now('Asia/Ho_Chi_Minh')->addDays(2)->format('M j').', 00:00';
        $this->patchJson("/tasks/$id", ['planned' => $this->day(2)])
            ->assertJsonValidationErrors(['planned' => "Plan it before the due date ($label)."]);
        $this->patchJson("/tasks/$id", ['planned' => $this->day(1)])->assertOk();

        // 00:00 theo giờ Việt Nam (UTC+7) trước 05:00 cùng ngày; theo UTC thì đã sau hạn
        $this->patchJson("/tasks/$id", ['due' => $this->day(2).'T05:00', 'planned' => $this->day(2)])->assertOk()->assertJson(['planned' => $this->day(2)]);
        // Đổi hạn sớm hơn sau khi đã có kế hoạch: không chặn
        $this->patchJson("/tasks/$id", ['due' => $this->day(1)])->assertOk()->assertJson(['planned' => $this->day(2)]);

        // Việc đã quá hạn thì lên lại kế hoạch được
        $late = $this->mine(['due' => now('Asia/Ho_Chi_Minh')->subHour()->format('Y-m-d\TH:i')])['id'];
        $this->patchJson("/tasks/$late", ['planned' => $this->day(3)])->assertOk();
    }

    public function test_reassigning_making_a_milestone_or_adding_a_time_block_clears_the_planned_day(): void
    {
        $other = User::factory()->create();
        $project = $this->courseProject($this->me, 'Demo');
        $project->members()->create(['user_id' => $other->id, 'role' => ProjectMember::EDITOR]);

        $shared = $this->postJson('/tasks', ['title' => 'Shared', 'project_id' => $project->id])->json('id');
        $this->patchJson("/tasks/$shared", ['assignee_id' => $this->me->id])->assertJson(['status' => 'todo']); // tự nhận
        $this->patchJson("/tasks/$shared", ['planned' => $this->day(1)])->assertOk();
        $this->patchJson("/tasks/$shared", ['assignee_id' => $other->id])->assertOk()->assertJson(['planned' => '']);
        $this->assertNull(Task::find($shared)->planned_on);

        $id = $this->mine(['planned' => $this->day(1)])['id'];
        $this->patchJson("/tasks/$id", ['is_milestone' => true])->assertJson(['planned' => '']);

        $id = $this->mine(['planned' => $this->day(1)])['id'];
        $start = now()->addDay()->startOfHour();
        $this->postJson('/time-blocks', ['task_id' => $id, 'start' => $start->toIso8601String(), 'end' => $start->copy()->addHour()->toIso8601String()])->assertCreated();
        $this->assertNull(Task::find($id)->planned_on); // kế hoạch có giờ thắng kế hoạch theo ngày
    }

    public function test_unassigning_removing_the_member_or_restoring_without_the_assignee_clears_the_planned_day(): void
    {
        $other = User::factory()->create(['timezone' => 'Asia/Ho_Chi_Minh']);
        $project = $this->courseProject($this->me, 'Demo');
        $project->members()->create(['user_id' => $other->id, 'role' => ProjectMember::EDITOR]);
        $make = fn (User $u) => Task::create(['creator_id' => $this->me->id, 'assignee_id' => $u->id, 'project_id' => $project->id,
            'title' => 'X', 'status' => Task::TODO, 'planned_on' => $this->day(1)]);

        // Bỏ giao (PATCH assignee_id null)
        $mine = $make($this->me);
        $this->patchJson("/tasks/$mine->id", ['assignee_id' => null])->assertOk()->assertJson(['planned' => '']);

        // Gỡ thành viên (BR13)
        $theirs = $make($other);
        $this->deleteJson("/projects/$project->id/members/$other->id")->assertOk();
        $this->assertNull($theirs->fresh()->planned_on);

        // Khôi phục từ Trash khi người phụ trách đã rời dự án
        $project->members()->create(['user_id' => $other->id, 'role' => ProjectMember::EDITOR]);
        $trashed = $make($other);
        $this->deleteJson("/tasks/$trashed->id")->assertOk();
        $this->deleteJson("/projects/$project->id/members/$other->id")->assertOk();
        $trashed->restore();
        $this->assertSame([null, null], [$trashed->fresh()->assignee_id, $trashed->fresh()->planned_on]);
    }

    public function test_only_the_assignee_sets_or_clears_the_planned_day(): void
    {
        $other = User::factory()->create(['timezone' => 'Asia/Ho_Chi_Minh']);
        $project = $this->courseProject($this->me, 'Demo');
        $project->members()->create(['user_id' => $other->id, 'role' => ProjectMember::EDITOR]);
        $task = Task::create(['creator_id' => $this->me->id, 'assignee_id' => $other->id, 'project_id' => $project->id,
            'title' => 'Theirs', 'status' => Task::TODO, 'planned_on' => $this->day(1)]);

        // Tôi là Chủ dự án, sửa được việc nhưng không đổi kế hoạch ngày của người khác
        $this->patchJson("/tasks/$task->id", ['planned' => null])->assertJsonValidationErrors('planned');
        $this->patchJson("/tasks/$task->id", ['planned' => $this->day(2)])->assertJsonValidationErrors('planned');
        $this->patchJson("/tasks/$task->id", ['planned' => $this->day(1), 'title' => 'Renamed'])->assertOk(); // không đổi thì qua
        $this->assertSame($this->day(1), $task->fresh()->planned_on->toDateString());

        $this->actingAs($other)->patchJson("/tasks/$task->id", ['planned' => null])->assertOk()->assertJson(['planned' => '']);
    }

    /** G4 (2026-11-29): Planned là của người phụ trách, Estimate là của việc (mọi thành viên thấy, ai sửa được việc thì sửa được). */
    public function test_planned_belongs_to_the_assignee_and_estimate_to_the_task(): void
    {
        $other = User::factory()->create(['timezone' => 'Asia/Ho_Chi_Minh']);
        $project = $this->courseProject($this->me, 'Demo');
        $project->members()->create(['user_id' => $other->id, 'role' => ProjectMember::EDITOR]);
        $task = Task::create(['creator_id' => $this->me->id, 'assignee_id' => $other->id, 'project_id' => $project->id,
            'title' => 'Theirs', 'status' => Task::TODO, 'planned_on' => $this->day(1), 'estimate_minutes' => 45]);

        $this->getJson("/tasks/$task->id")->assertOk()->assertJson(['estimate' => 45, 'planned' => '']);
        $this->patchJson("/tasks/$task->id", ['planned' => $this->day(2)])->assertJsonValidationErrors('planned');
        $this->patchJson("/tasks/$task->id", ['estimate' => 30])->assertOk()->assertJson(['estimate' => 30]);
        $this->actingAs($other)->getJson("/tasks/$task->id")->assertJson(['estimate' => 30, 'planned' => $this->day(1)]);

        // Giao lại, bỏ giao: kế hoạch của người cũ mất, ước lượng ở lại với việc
        $this->actingAs($this->me)->patchJson("/tasks/$task->id", ['assignee_id' => $this->me->id])->assertOk()->assertJson(['estimate' => 30]);
        $this->assertNull($task->fresh()->planned_on);
        $this->patchJson("/tasks/$task->id", ['assignee_id' => null])->assertOk()->assertJson(['estimate' => 30]);
        $this->patchJson("/tasks/$task->id", ['estimate' => 60])->assertOk(); // việc chưa giao
    }

    public function test_estimate_stays_when_the_assignee_leaves_or_the_task_comes_back_from_trash(): void
    {
        $other = User::factory()->create();
        $project = $this->courseProject($this->me, 'Demo');
        $project->members()->create(['user_id' => $other->id, 'role' => ProjectMember::EDITOR]);
        $make = fn () => Task::create(['creator_id' => $this->me->id, 'assignee_id' => $other->id, 'project_id' => $project->id,
            'title' => 'Theirs', 'status' => Task::TODO, 'planned_on' => $this->day(1), 'estimate_minutes' => 45]);
        [$kept, $trashed] = [$make(), $make()];
        $batch = $this->deleteJson("/tasks/$trashed->id")->assertOk()->json('batch_id');

        app(MembershipService::class)->remove($project->members()->where('user_id', $other->id)->sole());
        $this->postJson("/undo/$batch")->assertOk();

        foreach ([$kept->fresh(), $trashed->fresh()] as $t) {
            $this->assertSame([null, null, 45], [$t->assignee_id, $t->planned_on, $t->estimate_minutes]);
        }
    }

    /** C2: Chủ dự án khóa cột Estimate; người bị khóa, người xem, người ngoài đều không sửa được qua mọi lối. */
    public function test_estimate_column_can_be_locked_like_the_due_date(): void
    {
        [$editor, $chosen, $viewer, $outsider] = User::factory()->count(4)->create()->all();
        $project = $this->courseProject($this->me, 'Demo');
        foreach ([[$editor, ProjectMember::EDITOR], [$chosen, ProjectMember::EDITOR], [$viewer, ProjectMember::VIEWER]] as [$u, $role]) {
            $project->members()->create(['user_id' => $u->id, 'role' => $role]);
        }
        $task = Task::create(['creator_id' => $this->me->id, 'project_id' => $project->id, 'assignee_id' => $editor->id, 'title' => 'T', 'status' => Task::TODO]);
        $this->patchJson("/tasks/$task->id", ['estimate' => 30])->assertOk();
        $this->travel(6)->minutes();
        $this->patchJson("/tasks/$task->id", ['estimate' => 45])->assertOk();
        $log = AuditLog::where('auditable_type', 'task')->where('auditable_id', $task->id)->where('action', 'updated')->latest('id')->first();
        $this->putJson("/projects/$project->id/columns/estimate/access", ['edit_access' => 'selected', 'editor_ids' => [$chosen->id]])->assertOk();

        $this->actingAs($editor)->patchJson("/tasks/$task->id", ['estimate' => 60])->assertJsonValidationErrors('estimate');
        $this->patchJson("/tasks/$task->id", ['estimate' => null])->assertJsonValidationErrors('estimate');
        $this->postJson("/audit-logs/$log->id/restore", ['key' => 'estimate_minutes', 'confirm' => true])->assertStatus(422);
        $this->postJson('/tasks', ['title' => 'New', 'project_id' => $project->id, 'estimate' => 60])->assertJsonValidationErrors('estimate');
        $this->patchJson("/tasks/$task->id", ['planned' => $this->day(1), 'estimate' => 45])->assertOk(); // giá trị không đổi: kế hoạch vẫn chạy
        $this->postJson("/tasks/$task->id/duplicate")->assertCreated()->assertJson(['estimate' => null]);
        $this->actingAs($viewer)->patchJson("/tasks/$task->id", ['estimate' => 60])->assertForbidden();
        $this->getJson("/tasks/$task->id")->assertJson(['estimate' => 45]);
        $this->actingAs($outsider)->patchJson("/tasks/$task->id", ['estimate' => 60])->assertForbidden();
        $this->getJson("/tasks/$task->id")->assertForbidden();

        $this->actingAs($chosen)->patchJson("/tasks/$task->id", ['estimate' => 60])->assertOk();
        $this->actingAs($this->me)->patchJson("/tasks/$task->id", ['estimate' => 75])->assertOk();

        // mốc không có ước lượng; bỏ mốc thì giá trị cũ hiện lại
        $this->patchJson("/tasks/$task->id", ['is_milestone' => true])->assertOk()->assertJson(['estimate' => null]);
        $this->patchJson("/tasks/$task->id", ['estimate' => 30])->assertJsonValidationErrors('estimate');
        $this->patchJson("/tasks/$task->id", ['is_milestone' => false])->assertOk()->assertJson(['estimate' => 75]);
    }

    public function test_a_time_block_cannot_be_in_the_past_or_on_top_of_another_block_of_the_task(): void
    {
        $task = Task::create(['creator_id' => $this->me->id, 'assignee_id' => $this->me->id, 'title' => 'Essay', 'status' => Task::TODO]);
        $post = fn ($s, $e) => $this->postJson('/time-blocks', ['task_id' => $task->id, 'start' => $s->toIso8601String(), 'end' => $e->toIso8601String()]);

        $post(now()->subHours(2), now()->subHour())->assertJsonValidationErrors('start');
        $start = now()->addDay()->startOfHour();
        $post($start, $start->copy()->addHour())->assertCreated();
        $post($start->copy()->addMinutes(30), $start->copy()->addMinutes(90))->assertJsonValidationErrors('start');
        $post($start->copy()->addHour(), $start->copy()->addHours(2))->assertCreated(); // nối tiếp: được
        $this->assertSame(2, TimeBlock::count());
    }

    public function test_time_blocks_must_end_before_the_due_date_except_for_overdue_tasks(): void
    {
        $this->me->update(['timezone' => 'UTC']);
        $due = now()->addDay()->setTime(12, 0);
        $task = Task::create(['creator_id' => $this->me->id, 'assignee_id' => $this->me->id, 'title' => 'Essay', 'status' => Task::TODO, 'due_at' => $due]);
        $post = fn (Task $t, $s, $e) => $this->postJson('/time-blocks', ['task_id' => $t->id, 'start' => $s->toIso8601String(), 'end' => $e->toIso8601String()]);

        $post($task, $due->copy()->subMinutes(30), $due->copy()->addMinutes(30))->assertJsonValidationErrors([
            'end' => 'This block ends after the due date ('.$due->format('M j').', 12:00). Plan it earlier or change the due date.']);
        $id = $post($task, $due->copy()->subHour(), $due)->assertCreated()->assertJsonMissingPath('warnings.0')->json('id'); // đúng giờ hạn: được
        $this->patchJson("/time-blocks/$id", ['start' => $due->toIso8601String(), 'end' => $due->copy()->addHour()->toIso8601String()])->assertJsonValidationErrors('end');

        // Hạn bị dời sớm hơn sau khi đã có khối: không chặn, khối mang cảnh báo late
        $this->patchJson("/tasks/$task->id", ['due' => $due->copy()->subHours(2)->format('Y-m-d\TH:i')])->assertOk();
        $this->assertSame(['late'], app(PlannerService::class)->warnings(TimeBlock::find($id)));

        // Việc đã quá hạn: xếp lại được, kèm late
        $late = Task::create(['creator_id' => $this->me->id, 'assignee_id' => $this->me->id, 'title' => 'Late', 'status' => Task::TODO, 'due_at' => now()->subHour()]);
        $post($late, now()->addDays(2), now()->addDays(2)->addHour())->assertCreated()->assertJsonPath('warnings', ['late']);
    }

    public function test_waiting_uses_the_estimate_and_the_planner_and_month_views_are_accepted(): void
    {
        $this->mine(['title' => 'Short', 'estimate' => 25]);
        $this->mine(['title' => 'Unknown']);

        $res = $this->get('/planner')->assertOk()->assertSee('data-board', false);
        $this->assertSame('planner', $res->viewData('cfg')['view']);
        $this->assertSame(['Short' => 25, 'Unknown' => 60], collect($res->viewData('waiting'))->pluck('mins', 'title')->all());
        $this->assertSame('month', $this->get('/schedule?view=month')->assertOk()->viewData('cfg')['view']);
        $this->get('/schedule?view=year')->assertSessionHasErrors('view');
    }
}
