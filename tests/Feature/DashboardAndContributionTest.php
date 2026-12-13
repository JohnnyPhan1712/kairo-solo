<?php

namespace Tests\Feature;

use App\Models\Field;
use App\Models\Project;
use App\Models\ProjectMember;
use App\Models\Task;
use App\Models\TimeBlock;
use App\Models\User;
use App\Services\MembershipService;
use App\Services\ProjectService;
use App\Services\TaskService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Timeline, Dashboard và Đóng góp thành viên (UC02.06, UC04.01, UC08.01, UC08.02; BR02.06, BR02.10, BR02.11, BR08.01, BR13.13, BR08.02). */
class DashboardAndContributionTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private User $editor;

    private User $viewer;

    private User $outsider;

    private Project $project;

    protected function setUp(): void
    {
        parent::setUp();
        [$this->owner, $this->editor, $this->viewer, $this->outsider] = User::factory()->count(4)->create([
            'timezone' => 'Asia/Ho_Chi_Minh',
        ])->all();
        $this->project = app(ProjectService::class)->create($this->owner, '=Project Alpha');
        $this->project->members()->createMany([
            ['user_id' => $this->editor->id, 'role' => ProjectMember::EDITOR],
            ['user_id' => $this->viewer->id, 'role' => ProjectMember::VIEWER],
        ]);
    }

    public function test_my_tasks_dashboard_computes_overdue_due_soon_missed_blocks_with_subtasks_and_without_milestones_or_archived_projects(): void
    {
        $this->actingAs($this->editor);
        $now = now();

        // 1. Quá hạn (Overdue)
        $overdue = $this->project->tasks()->create([
            'creator_id' => $this->editor->id,
            'assignee_id' => $this->editor->id,
            'title' => 'Overdue task',
            'status' => Task::TODO,
            'due_at' => $now->copy()->subDays(2),
        ]);

        // 2. Sắp đến hạn trong 7 ngày tới (Due in next 7 days) + có khối giờ đã qua mà chưa xong (Missed time blocks)
        $dueSoonAndMissed = $this->project->tasks()->create([
            'creator_id' => $this->editor->id,
            'assignee_id' => $this->editor->id,
            'title' => 'Due soon and missed block',
            'status' => Task::TODO,
            'due_at' => $now->copy()->addDays(3),
        ]);
        TimeBlock::create([
            'user_id' => $this->editor->id,
            'task_id' => $dueSoonAndMissed->id,
            'start_at' => $now->copy()->subHours(3),
            'end_at' => $now->copy()->subHours(2),
        ]);

        // 3. Hoàn thành trong 7 ngày gần nhất (Completed in last 7 days)
        $doneRecent = $this->project->tasks()->create([
            'creator_id' => $this->editor->id,
            'assignee_id' => $this->editor->id,
            'title' => 'Done recently',
            'status' => Task::DONE,
            'completed_at' => $now->copy()->subDays(2),
        ]);

        // 4. Các mục phải bị loại khỏi thẻ đếm (BR08.01): milestone, hoàn thành quá 7 ngày, dự án lưu trữ; việc con giao cho mình thì đếm
        $sub = $this->project->tasks()->create([
            'creator_id' => $this->editor->id,
            'assignee_id' => $this->editor->id,
            'parent_id' => $overdue->id,
            'title' => 'Subtask of mine counts',
            'status' => Task::TODO,
            'due_at' => $now->copy()->subDay(),
        ]);
        $this->project->tasks()->create([
            'creator_id' => $this->editor->id,
            'assignee_id' => $this->editor->id,
            'title' => 'Milestone should not count',
            'status' => Task::TODO,
            'is_milestone' => true,
            'due_at' => $now->copy()->subDay(),
        ]);
        $this->project->tasks()->create([
            'creator_id' => $this->editor->id,
            'assignee_id' => $this->editor->id,
            'title' => 'Done 10 days ago',
            'status' => Task::DONE,
            'completed_at' => $now->copy()->subDays(10),
        ]);

        $archived = app(ProjectService::class)->create($this->editor, 'Archived');
        $archived->tasks()->create(['creator_id' => $this->editor->id, 'assignee_id' => $this->editor->id, 'title' => 'Archived overdue', 'status' => Task::TODO, 'due_at' => $now->copy()->subDay()]);
        $archivedDone = $archived->tasks()->create(['creator_id' => $this->editor->id, 'assignee_id' => $this->editor->id, 'title' => 'Archived done', 'status' => Task::DONE, 'completed_at' => $now->copy()->subDay()]);
        $archived->update(['archived_at' => $now]);

        $this->get('/dashboard')->assertRedirect('/my-tasks?view=dashboard'); // mở bằng trình duyệt: sang tab Dashboard, không hiện JSON
        $this->get("/dashboard?project={$this->project->id}")->assertRedirect("/projects/{$this->project->id}?view=dashboard");
        $res = $this->getJson('/dashboard')->assertOk()->json('cards');
        $this->assertSame([$overdue->id, $sub->id], $res['overdue']);
        $this->assertSame([$dueSoonAndMissed->id], $res['due_soon']);
        $this->assertSame([$dueSoonAndMissed->id], $res['missed_blocks']);
        $this->assertSame([$doneRecent->id, $archivedDone->id], $res['completed_7d']);
    }

    public function test_my_tasks_dashboard_and_state_return_overall_project_progress_and_due_dates(): void
    {
        $projects = app(ProjectService::class);
        $this->project->update(['due_date' => '2026-12-20', 'status' => 'on_track']);

        // Dự án sắp đến hạn trước, người dùng không được giao việc nào nhưng vẫn hiện tiến độ tổng thể cả dự án
        $early = $projects->create($this->owner, 'Beta Release');
        $early->members()->create(['user_id' => $this->editor->id, 'role' => ProjectMember::EDITOR]);
        $early->update(['due_date' => '2026-12-10', 'status' => 'at_risk']);

        // Hai dự án không có hạn để kiểm tra xếp sau dự án có hạn và sắp theo tên không phân biệt hoa thường
        $noDateZ = $projects->create($this->editor, 'zeta');
        $noDateA = $projects->create($this->editor, 'Alpha Empty');

        // Dự án đã lưu trữ phải bị loại khỏi dashboard.projects (nhưng vẫn có trong state.projects với archived = true)
        $archived = $projects->create($this->editor, 'Archived Project');
        $archived->update(['due_date' => '2026-12-01', 'archived_at' => now()]);
        $archived->tasks()->create(['creator_id' => $this->editor->id, 'title' => 'Archived task', 'status' => Task::TODO]);

        // Dự án Alpha ($this->project): 1 việc xong của owner, 1 việc xong của editor, 1 việc mở chưa giao (tổng 2/3 = 67%),
        // kèm 1 việc con xong, 1 mốc xong và 1 việc đã xóa mềm (đều không tính vào tiến độ tổng thể)
        $pTop = $this->project->tasks()->create(['creator_id' => $this->owner->id, 'assignee_id' => $this->owner->id, 'title' => 'Owner done', 'status' => Task::DONE]);
        $this->project->tasks()->create(['creator_id' => $this->editor->id, 'assignee_id' => $this->editor->id, 'title' => 'Editor done', 'status' => Task::DONE]);
        $this->project->tasks()->create(['creator_id' => $this->owner->id, 'title' => 'Unassigned open', 'status' => Task::TODO]);
        $this->project->tasks()->create(['creator_id' => $this->editor->id, 'parent_id' => $pTop->id, 'title' => 'Subtask excluded', 'status' => Task::DONE]);
        $this->project->tasks()->create(['creator_id' => $this->editor->id, 'title' => 'Milestone excluded', 'is_milestone' => true, 'status' => Task::DONE]);
        $deleted = $this->project->tasks()->create(['creator_id' => $this->editor->id, 'title' => 'Deleted excluded', 'status' => Task::TODO]);
        app(TaskService::class)->delete($deleted);

        // Dự án Beta ($early): chỉ toàn việc của owner (editor có 0 việc) -> 1/2 = 50%
        $early->tasks()->create(['creator_id' => $this->owner->id, 'assignee_id' => $this->owner->id, 'title' => 'Team done', 'status' => Task::DONE]);
        $early->tasks()->create(['creator_id' => $this->owner->id, 'assignee_id' => $this->owner->id, 'title' => 'Team open', 'status' => Task::TODO]);

        // Dự án zeta: 1/1 = 100%, status complete
        $noDateZ->update(['status' => 'complete']);
        $noDateZ->tasks()->create(['creator_id' => $this->editor->id, 'title' => 'Done solo', 'status' => Task::DONE]);

        $this->actingAs($this->editor);

        $dash = $this->getJson('/dashboard')->assertOk()->json();
        $this->assertSame(
            [$early->id, $this->project->id, $noDateA->id, $noDateZ->id],
            array_column($dash['projects'], 'id'),
        );
        $this->assertSame([
            ['id' => $early->id, 'name' => 'Beta Release', 'status' => 'at_risk', 'due_date' => '2026-12-10', 'done' => 1, 'total' => 2, 'pct' => 50],
            ['id' => $this->project->id, 'name' => '=Project Alpha', 'status' => 'on_track', 'due_date' => '2026-12-20', 'done' => 2, 'total' => 3, 'pct' => 67],
            ['id' => $noDateA->id, 'name' => 'Alpha Empty', 'status' => null, 'due_date' => null, 'done' => 0, 'total' => 0, 'pct' => 0],
            ['id' => $noDateZ->id, 'name' => 'zeta', 'status' => 'complete', 'due_date' => null, 'done' => 1, 'total' => 1, 'pct' => 100],
        ], $dash['projects']);

        // GET /my-tasks JSON (MyTasksService::state) có due, status, tasksDone, tasksTotal khớp CSDL
        $stateProjects = collect($this->getJson('/my-tasks')->assertOk()->json('projects'))->keyBy('code');
        $this->assertSame('on_track', $stateProjects[(string) $this->project->id]['status']);
        $this->assertSame('2026-12-20', $stateProjects[(string) $this->project->id]['due']);
        $this->assertSame(2, $stateProjects[(string) $this->project->id]['tasksDone']);
        $this->assertSame(3, $stateProjects[(string) $this->project->id]['tasksTotal']);

        $this->assertSame('at_risk', $stateProjects[(string) $early->id]['status']);
        $this->assertSame('2026-12-10', $stateProjects[(string) $early->id]['due']);
        $this->assertSame(1, $stateProjects[(string) $early->id]['tasksDone']);
        $this->assertSame(2, $stateProjects[(string) $early->id]['tasksTotal']);

        $this->assertNull($stateProjects[(string) $noDateA->id]['due']);
        $this->assertSame(0, $stateProjects[(string) $noDateA->id]['tasksDone']);
        $this->assertSame(0, $stateProjects[(string) $noDateA->id]['tasksTotal']);

        $this->assertTrue($stateProjects[(string) $archived->id]['archived']);
        $this->assertSame('2026-12-01', $stateProjects[(string) $archived->id]['due']);
        $this->assertSame(0, $stateProjects[(string) $archived->id]['tasksDone']);
        $this->assertSame(1, $stateProjects[(string) $archived->id]['tasksTotal']);
    }

    public function test_project_dashboard_and_contribution_counts_updates_comments_story_points_and_former_members(): void
    {
        $spField = $this->project->fields()->where('system_key', Field::POINTS)->sole();
        $tasks = app(TaskService::class);

        // Editor tạo 1 việc hoàn thành (5 SP) và 1 việc quá hạn (3 SP); hai lần sửa tiêu đề liền nhau gộp 5 phút (BR15.01)
        $this->actingAs($this->editor);
        $doneTask = $tasks->create($this->editor, [
            'project_id' => $this->project->id,
            'title' => 'Done feature',
            'due' => now()->subDays(2)->toDateString(),
            'field_values' => [$spField->id => 5],
        ]);
        $tasks->update($doneTask, $this->editor, ['assignee_id' => $this->editor->id]);
        $tasks->setStatus($doneTask, $this->editor, 'complete');
        $tasks->update($doneTask, $this->editor, ['title' => 'Done feature v2']);
        $tasks->update($doneTask, $this->editor, ['title' => 'Done feature v3']); // Gộp vào lần sửa v2

        $overdueTask = $tasks->create($this->editor, [
            'project_id' => $this->project->id,
            'title' => 'Overdue feature',
            'due' => now()->subDay()->toDateString(),
            'field_values' => [$spField->id => 3],
        ]);
        $tasks->update($overdueTask, $this->editor, ['assignee_id' => $this->editor->id]);

        // Milestone hoàn thành không được tính vào bảng đóng góp hay thẻ đếm (BR08.01, BR08.02)
        $milestone = $tasks->create($this->editor, [
            'project_id' => $this->project->id,
            'title' => 'Release milestone',
            'is_milestone' => true,
            'due' => now()->toDateString(),
        ]);
        $tasks->setStatus($milestone, $this->editor, 'complete');

        // Editor viết 1 bình luận vào việc, 1 tin nhắn dự án, và 1 bình luận rồi xóa mềm (bình luận xóa mềm không tính)
        $this->postJson("/tasks/{$doneTask->id}/comments", ['body' => 'Task comment'])->assertCreated();
        $deletedComment = $this->postJson("/tasks/{$doneTask->id}/comments", ['body' => 'To delete'])->assertCreated()->json('id');
        $this->deleteJson("/comments/$deletedComment")->assertOk();
        $msgId = $this->postJson("/projects/{$this->project->id}/messages", ['title' => 'Update', 'body' => 'Project message'])->assertCreated()->json('id');

        // Owner trả lời tin nhắn, tạo 1 Page, rồi giao lại việc đã xong cho một cựu thành viên khác để kiểm tra dòng former
        $this->actingAs($this->owner);
        $this->postJson("/messages/$msgId/comments", ['body' => 'Reply to message'])->assertCreated();
        $this->postJson('/pages', ['project_id' => $this->project->id, 'title' => 'Project Spec'])->assertCreated();

        // Owner xóa Editor khỏi dự án -> việc đang giao về Unassigned (BR03.01), nhưng Editor vẫn hiện ở bảng kèm (former member) (BR08.02)
        app(MembershipService::class)->remove($this->project->members()->where('user_id', $this->editor->id)->sole());

        // Viewer được phép xem Dashboard dự án, xuất báo cáo đóng góp và lọc Activity của cựu thành viên
        $this->actingAs($this->viewer);
        $dash = $this->getJson("/dashboard?project={$this->project->id}")->assertOk()->json();
        $this->assertSame([$doneTask->id], $dash['cards']['completed']);
        $this->assertSame([$overdueTask->id], $dash['cards']['incomplete']);
        $this->assertSame([$overdueTask->id], $dash['cards']['overdue']);
        $this->assertCount(2, $dash['cards']['total']);
        $this->assertTrue($dash['contribution']['points']);

        $byUser = collect($dash['contribution']['rows'])->keyBy('name');
        $editorRow = $byUser[$this->editor->name];
        $this->assertTrue($editorRow['former']);
        $this->assertGreaterThanOrEqual(4, $editorRow['updates']);
        $this->assertSame(2, $editorRow['comments']); // 1 live task comment + 1 live project message

        $ownerRow = $byUser[$this->owner->name];
        $this->assertFalse($ownerRow['former']);
        $this->assertSame(1, $ownerRow['comments']); // 1 reply on message

        // Việc chưa giao sau khi Editor rời dự án nằm ở dòng Unassigned (name === '') và tổng SP hoàn thành = 5
        $unassignedRow = $byUser[''];
        $this->assertSame(2, $unassignedRow['assigned']);
        $this->assertSame(1, $unassignedRow['done']);
        $this->assertSame(5, $unassignedRow['points']);
        $this->assertSame(8, $dash['contribution']['total']['total_points']);

        // Lọc Activity của cựu thành viên (UC08.02 bước 3 -> UC15.03 1a)
        $this->getJson("/projects/{$this->project->id}/activity?user={$this->editor->id}")
            ->assertOk()
            ->assertJsonFragment(['name' => $this->editor->name]);
    }

    /** BR08.02: Contribution tính cả việc con theo người phụ trách của nó (không tính mốc); các thẻ vẫn chỉ đếm việc cấp trên. */
    public function test_contribution_counts_subtasks_for_their_own_assignee(): void
    {
        $sp = $this->project->fields()->where('system_key', Field::POINTS)->sole();
        $tasks = app(TaskService::class);
        $make = fn (array $data) => $tasks->create($this->owner, $data + ['project_id' => $this->project->id]);
        $top = $make(['title' => 'Top', 'assignee_id' => $this->owner->id, 'field_values' => [$sp->id => 5]]);
        $sub = $make(['title' => 'Sub', 'parent_id' => $top->id, 'assignee_id' => $this->editor->id, 'field_values' => [$sp->id => 3]]);
        $make(['title' => 'Other sub', 'parent_id' => $top->id]);
        $tasks->update($top, $this->owner, ['assignee_id' => $this->owner->id]);
        $tasks->update($sub, $this->owner, ['assignee_id' => $this->editor->id]);
        $tasks->setStatus($sub, $this->owner, 'complete');

        $dash = $this->actingAs($this->viewer)->getJson("/dashboard?project={$this->project->id}")->assertOk()->json();
        $rows = collect($dash['contribution']['rows'])->keyBy('name');
        $this->assertSame([1, 1, 3, 3, 38], [$rows[$this->editor->name]['assigned'], $rows[$this->editor->name]['done'], $rows[$this->editor->name]['points'], $rows[$this->editor->name]['total_points'], $rows[$this->editor->name]['share']]);
        $this->assertSame([1, 0, 5], [$rows[$this->owner->name]['assigned'], $rows[$this->owner->name]['done'], $rows[$this->owner->name]['total_points']]);
        $this->assertSame(1, $rows['']['assigned']);
        $this->assertSame([3, 1, 8], [$dash['contribution']['total']['assigned'], $dash['contribution']['total']['done'], $dash['contribution']['total']['total_points']]);
        $this->assertSame([[$top->id], []], [$dash['cards']['total'], $dash['cards']['completed']]);
    }

    public function test_export_contribution_as_pdf_html_and_csv_with_formula_escaping_and_permissions(): void
    {
        // Đặt tên thành viên bắt đầu bằng dấu '=' để kiểm thử chống CSV formula injection (BR13.13)
        $this->editor->update(['name' => '=SUM(A1:A2)']);

        $this->actingAs($this->viewer);

        // Bản in PDF (HTML server-rendered) có tên dự án, người xuất, câu chú thích log hệ thống
        $this->get("/projects/{$this->project->id}/contribution/export?format=pdf")
            ->assertOk()
            ->assertSee('=Project Alpha')
            ->assertSee($this->viewer->name)
            ->assertSee("Figures are calculated from the system's activity log.", false);

        // Bản CSV có BOM UTF-8, thoát công thức bằng dấu nháy đơn và có dòng Total
        $csv = $this->get("/projects/{$this->project->id}/contribution/export?format=csv")
            ->assertOk()
            ->assertHeader('Content-Type', 'text/csv; charset=UTF-8')
            ->getContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $csv);
        $this->assertStringContainsString("'=SUM(A1:A2)", $csv);
        $this->assertStringContainsString('Total,', $csv);

        // Người ngoài dự án bị chặn 403
        $this->actingAs($this->outsider);
        $this->getJson("/dashboard?project={$this->project->id}")->assertForbidden();
        $this->get("/projects/{$this->project->id}/contribution/export?format=pdf")->assertForbidden();
        $this->get("/projects/{$this->project->id}/contribution/export?format=csv")->assertForbidden();
    }

    public function test_timeline_dates_milestone_invariant_and_dependency_cycle_detection(): void
    {
        $this->actingAs($this->editor);
        $a = $this->project->tasks()->create(['creator_id' => $this->editor->id, 'title' => 'Task A', 'status' => Task::TODO]);
        $b = $this->project->tasks()->create(['creator_id' => $this->editor->id, 'title' => 'Task B', 'status' => Task::TODO]);

        // Kéo thả thanh thời gian cập nhật start_date / due (UC04.01) và từ chối start_date > due (BR02.06)
        $this->patchJson("/tasks/{$a->id}", ['start_date' => '2026-04-10', 'due' => '2026-04-08'])
            ->assertUnprocessable();
        $this->patchJson("/tasks/{$a->id}", ['start_date' => '2026-04-08', 'due' => '2026-04-12'])
            ->assertOk();

        // Bật Cột mốc (Milestone) tự xóa start_date và khối giờ tương lai (BR02.10)
        $this->patchJson("/tasks/{$a->id}", ['is_milestone' => true])->assertOk();
        $a->refresh();
        $this->assertTrue($a->is_milestone);
        $this->assertNull($a->start_date);

        // Nối phụ thuộc A chờ B rồi B chờ A bị chặn vòng lặp (UC02.06, BR02.11); Viewer không được sửa
        $this->postJson("/tasks/{$a->id}/dependencies", ['blocked_by_id' => $b->id])->assertCreated();
        $this->postJson("/tasks/{$b->id}/dependencies", ['blocked_by_id' => $a->id])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('blocked_by_id');

        $this->actingAs($this->viewer);
        $this->deleteJson("/tasks/{$a->id}/dependencies/{$b->id}")->assertForbidden();
    }
}
