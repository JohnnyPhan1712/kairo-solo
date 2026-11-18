<?php

namespace Tests\Feature\Tasks;

use App\Models\AuditLog;
use App\Models\Field;
use App\Models\Project;
use App\Models\ProjectMember;
use App\Models\Task;
use App\Models\TimeBlock;
use App\Models\User;
use App\Services\ProjectService;
use App\Services\TaskService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Module việc và Inbox: UC04–UC10, BR01–BR08, BR28. */
class TaskTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;
    private User $editor;
    private User $viewer;
    private Project $project;

    protected function setUp(): void
    {
        parent::setUp();
        [$this->owner, $this->editor, $this->viewer] = User::factory()->count(3)->create()->all();
        $this->project = $this->courseProject($this->owner, 'Demo');
        $this->project->members()->createMany([
            ['user_id' => $this->editor->id, 'role' => ProjectMember::EDITOR],
            ['user_id' => $this->viewer->id, 'role' => ProjectMember::VIEWER],
        ]);
    }

    private function section(Project|User $owner): Field
    {
        return $owner->fields()->where('system_key', Field::SECTION)->sole();
    }

    private function projectTask(array $attrs = []): Task
    {
        $this->actingAs($this->editor)->postJson('/tasks', $attrs + ['title' => 'T', 'project_id' => $this->project->id])->assertCreated();

        return Task::latest('id')->first();
    }

    public function test_add_task_puts_it_in_todo_in_the_right_place(): void
    {
        $this->actingAs($this->editor)->postJson('/tasks', ['title' => 'Mine'])->assertCreated()
            ->assertJson(['status' => 'todo', 'project' => null, 'assignee' => ['id' => $this->editor->id]]);
        $mine = Task::latest('id')->first();
        $this->assertSame($this->section($this->editor)->options[0]['id'], $mine->field_values[$this->section($this->editor)->id]);

        $review = $this->section($this->project)->options[2]['id'];
        $task = $this->projectTask(['field_values' => [$this->section($this->project)->id => $review]]);
        $this->assertSame([null, Task::TODO, $review], [$task->assignee_id, $task->status, $task->field_values[$this->section($this->project)->id]]);

        $this->actingAs($this->viewer)->postJson('/tasks', ['title' => 'x', 'project_id' => $this->project->id])->assertForbidden();
        $this->actingAs($this->editor)->postJson('/tasks', ['title' => str_repeat('a', 256)])->assertJsonValidationErrors('title');
    }

    public function test_subtasks_are_one_level_and_assigned_to_members_only(): void
    {
        $task = $this->projectTask();
        $this->postJson('/tasks', ['title' => 's', 'parent_id' => $task->id, 'assignee_id' => User::factory()->create()->id])
            ->assertJsonValidationErrors('assignee_id');
        $this->postJson('/tasks', ['title' => 's', 'parent_id' => $task->id, 'assignee_id' => $this->owner->id])->assertCreated();
        $sub = Task::latest('id')->first();
        $this->assertSame([$this->project->id, Task::PENDING], [$sub->project_id, $sub->status]); // giao người khác: Pending (BR03, Đợt 5)
        $this->postJson('/tasks', ['title' => 'mine', 'parent_id' => $task->id, 'assignee_id' => $this->editor->id])->assertCreated();
        $mine = Task::latest('id')->first();
        $this->assertSame(Task::TODO, $mine->status); // tự nhận: vào My tasks ngay
        $this->assertNotNull($mine->my_position);
        $this->postJson('/tasks', ['title' => 's2', 'parent_id' => $sub->id])->assertJsonValidationErrors('parent_id');
    }

    /** Đợt 5: việc con giao cho người khác vào Inbox (Pending), nhận rồi thì ở My tasks kèm việc cha (breadcrumb). */
    public function test_subtasks_go_through_inbox_into_my_tasks_with_their_parent(): void
    {
        $task = $this->projectTask();
        $this->postJson('/tasks', ['title' => 'Sub for owner', 'parent_id' => $task->id, 'assignee_id' => $this->owner->id])->assertCreated();
        $sub = Task::latest('id')->first();
        $this->actingAs($this->owner)->get('/inbox')->assertOk()->assertSee('Sub for owner');
        $this->assertFalse(collect($this->getJson('/my-tasks')->json('tasks'))->contains('id', $sub->id));

        $this->patchJson("/tasks/$sub->id/status", ['action' => 'accept'])->assertOk();
        $tasks = collect($this->getJson('/my-tasks')->json('tasks'));
        $this->assertSame(['id' => $task->id, 'title' => $task->title], $tasks->firstWhere('id', $sub->id)['parent']);
        $this->assertTrue($tasks->contains('id', $task->id)); // việc cha đi kèm để mở bằng breadcrumb
        $this->getJson("/tasks/$task->id")->assertJsonPath('subtasks.0.comments', 0);
    }

    public function test_start_date_rules_follow_the_users_timezone(): void
    {
        $this->editor->update(['timezone' => 'Asia/Ho_Chi_Minh']);
        $task = $this->projectTask();
        $url = "/tasks/$task->id";

        $this->patchJson($url, ['start_date' => '2026-11-01'])->assertJsonValidationErrors('start_date');
        $this->patchJson($url, ['due' => '2026-11-01'])->assertJson(['due' => '2026-11-01']);
        $this->assertSame('2026-11-01 16:59:59', $task->fresh()->due_at->toDateTimeString()); // 23:59:59 giờ VN
        $this->patchJson($url, ['start_date' => '2026-11-02'])->assertJsonValidationErrors('start_date');
        $this->patchJson($url, ['start_date' => '2026-11-01'])->assertJson(['start' => '']); // trùng ngày hạn: tự bỏ

        $this->patchJson($url, ['due' => '2026-11-03T06:00', 'start_date' => '2026-10-30'])->assertJson(['due' => '2026-11-03T06:00', 'start' => '2026-10-30']);
        $this->patchJson($url, ['due' => '2026-10-29'])->assertJson(['start' => '']); // hạn dời lên trước ngày bắt đầu
        $this->patchJson($url, ['due' => '2026-11-03', 'start_date' => '2026-11-01'])->assertOk();
        $this->patchJson($url, ['is_milestone' => true])->assertJson(['start' => '', 'is_milestone' => true]); // BR07
    }

    public function test_assigning_someone_else_makes_it_pending_until_they_respond(): void
    {
        $task = $this->projectTask();
        $this->patchJson("/tasks/$task->id", ['assignee_id' => $this->owner->id])->assertJson(['status' => 'pending', 'pending' => true]);

        $this->actingAs($this->owner)->getJson('/inbox')->assertJsonPath('0.id', $task->id)->assertJsonPath('0.from', $this->editor->name);
        $this->patchJson("/tasks/$task->id/status", ['action' => 'accept'])->assertJson(['status' => 'todo', 'pending' => false]);
        $ownerSection = $this->section($this->owner);
        $this->assertArrayHasKey($ownerSection->id, $task->fresh()->field_values);

        // Giao lại: khối giờ chưa bắt đầu và section riêng của người cũ bị bỏ, việc về Pending với người mới
        $this->owner->timeBlocks()->createMany([
            ['task_id' => $task->id, 'start_at' => now()->addDay(), 'end_at' => now()->addDay()->addHour()],
            ['task_id' => $task->id, 'start_at' => now()->subDay(), 'end_at' => now()->subDay()->addHour()],
        ]);
        $this->patchJson("/tasks/$task->id", ['assignee_id' => $this->editor->id])->assertJson(['pending' => true]);
        $this->assertCount(1, $task->timeBlocks()->get());
        $this->assertArrayNotHasKey($ownerSection->id, $task->fresh()->field_values);

        $this->actingAs($this->owner)->patchJson("/tasks/$task->id/status", ['action' => 'decline'])->assertForbidden();
        $this->actingAs($this->editor)->patchJson("/tasks/$task->id/status", ['action' => 'decline'])
            ->assertJson(['status' => 'todo', 'assignee' => null]);

        $this->patchJson("/tasks/$task->id", ['assignee_id' => $this->editor->id])->assertJson(['status' => 'todo']); // tự nhận
    }

    public function test_moving_to_another_project_resets_what_no_longer_fits(): void
    {
        $other = app(ProjectService::class)->create($this->editor, 'Other');
        $task = $this->projectTask(['field_values' => [$this->project->fields()->where('system_key', Field::POINTS)->sole()->id => 3]]);
        $blocker = $this->projectTask();
        $this->postJson("/tasks/$task->id/dependencies", ['blocked_by_id' => $blocker->id])->assertCreated();
        $this->postJson('/tasks', ['title' => 's', 'parent_id' => $task->id, 'assignee_id' => $this->owner->id]);
        $this->patchJson("/tasks/$task->id", ['assignee_id' => $this->owner->id]); // Chủ dự án này không thuộc dự án Other

        $this->patchJson("/tasks/$task->id", ['project_id' => $other->id])->assertOk()
            ->assertJson(['project' => ['id' => $other->id], 'assignee' => ['id' => $this->editor->id], 'status' => 'todo', 'blocked_by' => []]);
        $task->refresh();
        $this->assertSame([$this->section($other)->id], array_values(array_diff(array_keys($task->field_values), [$this->section($this->editor)->id])));
        $this->assertNull($task->subtasks()->first()->assignee_id);
        $this->assertSame($other->id, $task->subtasks()->first()->project_id);

        $this->actingAs($this->viewer)->patchJson("/tasks/$task->id", ['project_id' => $this->project->id])->assertForbidden();
    }

    public function test_completing_gives_back_unused_time(): void
    {
        $this->travelTo(now()->setTime(10, 7));
        $task = $this->projectTask(['title' => 'T']);
        $this->patchJson("/tasks/$task->id", ['assignee_id' => $this->editor->id]);
        $blocks = $this->editor->timeBlocks();
        $running = $blocks->create(['task_id' => $task->id, 'start_at' => now()->setTime(9, 0), 'end_at' => now()->setTime(12, 0)]);
        $blocks->create(['task_id' => $task->id, 'start_at' => now()->setTime(14, 0), 'end_at' => now()->setTime(15, 0)]);

        $this->patchJson("/tasks/$task->id/status", ['action' => 'complete'])->assertJson(['status' => 'done']);
        $this->assertSame(['10:15'], $task->timeBlocks()->get()->map(fn ($b) => $b->end_at->format('H:i'))->all());
        $this->assertNotNull($task->fresh()->completed_at);
        $this->patchJson("/tasks/$task->id/status", ['action' => 'reopen'])->assertJson(['status' => 'todo', 'completed_at' => null]);
    }

    public function test_sorting_the_inbox(): void
    {
        $item = Task::create(['creator_id' => $this->editor->id, 'assignee_id' => $this->editor->id, 'title' => 'From email', 'status' => Task::INBOX, 'source' => 'email']);
        $this->actingAs($this->editor)->patchJson("/tasks/$item->id/status", ['action' => 'complete'])->assertJsonValidationErrors('status');
        $this->getJson('/inbox?source=email')->assertJsonCount(1);
        $this->get('/inbox')->assertOk()->assertSee('From email');

        $this->patchJson("/tasks/$item->id/status", ['action' => 'convert'])->assertJson(['status' => 'todo']);
        $this->assertArrayHasKey($this->section($this->editor)->id, $item->fresh()->field_values);

        // Gán dự án cho mục Inbox: sang todo, vào section đầu của dự án và của My tasks (UC10 3a)
        $other = Task::create(['creator_id' => $this->editor->id, 'assignee_id' => $this->editor->id, 'title' => 'ics', 'status' => Task::INBOX]);
        $this->patchJson("/tasks/$other->id", ['project_id' => $this->project->id])->assertJson(['status' => 'todo']);
        $this->assertEqualsCanonicalizing([$this->section($this->project)->id, $this->section($this->editor)->id], array_keys($other->fresh()->field_values));
        $this->getJson('/inbox')->assertJsonCount(0);
    }

    /** Mục 21.1–21.4, 21.6: bốn cột, nút kép Convert theo dự án, dự phòng "Calendar", trạng thái rỗng có Inbox address. */
    /** Đợt 4: Now bar ở mọi view; trang không có panel riêng chỉ mang khối giờ chưa hết và việc của chúng. */
    public function test_now_bar_data_on_pages_without_a_task_panel(): void
    {
        // Đợt 26: không có khối nào vẫn có dữ liệu và panel việc (mở việc từ ngăn Schedule ngay tại trang)
        $this->actingAs($this->editor)->get('/inbox')->assertOk()->assertSee('window.taskState', false);

        $soon = Task::create(['creator_id' => $this->editor->id, 'assignee_id' => $this->editor->id, 'title' => 'Write report', 'status' => Task::TODO]);
        $old = Task::create(['creator_id' => $this->editor->id, 'assignee_id' => $this->editor->id, 'title' => 'Old block', 'status' => Task::TODO]);
        TimeBlock::create(['user_id' => $this->editor->id, 'task_id' => $soon->id, 'start_at' => now()->addHour(), 'end_at' => now()->addHours(2)]);
        TimeBlock::create(['user_id' => $this->editor->id, 'task_id' => $old->id, 'start_at' => now()->subHours(3), 'end_at' => now()->subHours(2)]);

        foreach (['/inbox', '/projects'] as $url) {
            $this->get($url)->assertOk()->assertSee('window.taskState', false)->assertSee('Write report')->assertDontSee('Old block');
        }
        // Đợt 25: phần thân trong hộp Settings không có khung trang, nên không có Now bar
        $this->get('/profile?partial=1')->assertOk()->assertDontSee('window.taskState', false)->assertDontSee('<html', false);
    }

    public function test_inbox_page_layout(): void
    {
        $this->actingAs($this->editor)->get('/inbox')->assertOk()
            ->assertSee('You are all caught up')->assertSee('Manage notifications')->assertSee("open-settings', 'email'", false)->assertDontSee('Forward a deadline email');

        Task::create(['creator_id' => $this->editor->id, 'assignee_id' => $this->editor->id, 'title' => 'Mail item', 'status' => Task::INBOX, 'source' => 'email', 'description' => 'Body']);
        $this->projectTask(['assignee_id' => $this->owner->id]); // Pending của người khác: không hiện ở Inbox của mình
        $html = $this->get('/inbox')->assertOk()->assertSee('Convert to Demo')->assertSee('aria-expanded', false)->getContent();
        $this->assertStringNotContainsString('<select', strstr(strstr($html, '<main'), '</main>', true)); // phần Inbox, không tính hộp + Create của thanh trên
        // Đợt 12: một cột kiểu Asana, không bảng, không ô tìm riêng (dùng ô tìm trên thanh trên)
        $this->assertSame(0, preg_match_all('/<th[\s>]/', $html));
        $this->assertStringNotContainsString('Search inbox', $html);
        $this->assertStringContainsString('max-w-[800px]', $html);
    }

    /** Mục 21.10: nhóm hạn theo múi giờ trong Profile; mỗi nhóm một tiêu đề (data-group) cộng các dòng của nhóm. */
    public function test_inbox_due_groups_follow_the_profile_timezone(): void
    {
        $tz = 'Pacific/Kiritimati'; // UTC+14: "hôm nay" khác ngày UTC phần lớn thời gian
        $this->editor->update(['timezone' => $tz]);
        $ts = app(TaskService::class);
        foreach (['Late' => now()->subHour()->second(0), 'Today' => $ts->parseDue(now($tz)->toDateString(), $tz), 'None' => null] as $title => $due) {
            Task::create(['creator_id' => $this->editor->id, 'assignee_id' => $this->editor->id, 'title' => $title, 'status' => Task::INBOX, 'source' => 'email', 'due_at' => $due]);
        }
        $html = $this->actingAs($this->editor)->get('/inbox')->assertOk()->getContent();
        foreach ([0 => 2, 1 => 2, 2 => 1, 3 => 1, 4 => 2] as $group => $count) {
            $this->assertSame($count, substr_count($html, "data-group=\"$group\""), "group $group");
        }
    }

    /** Mục 21.5: một giao dịch, một lô, một Undo; Pending và mục không phải của mình bị bỏ qua kèm lý do. */
    public function test_inbox_bulk_actions(): void
    {
        $mk = fn ($title, $user = null) => Task::create(['creator_id' => ($user ?? $this->editor)->id, 'assignee_id' => ($user ?? $this->editor)->id, 'title' => $title, 'status' => Task::INBOX, 'source' => 'email'])->id;
        [$a, $b, $c] = [$mk('A'), $mk('B'), $mk('C')];
        $theirs = $mk('Theirs', $this->owner);
        $this->actingAs($this->owner);
        $pending = $this->postJson('/tasks', ['title' => 'Given', 'project_id' => $this->project->id])->json('id');
        $this->patchJson("/tasks/$pending", ['assignee_id' => $this->editor->id])->assertJson(['pending' => true]);

        $this->actingAs($this->editor)->postJson('/inbox/bulk', ['ids' => [$a, $b, $pending, $theirs], 'action' => 'delete'])->assertOk()
            ->assertJson(['done' => [$a, $b], 'skipped' => [['id' => $pending], ['id' => $theirs]]]);
        $this->postJson('/inbox/bulk', ['ids' => [$a], 'action' => 'delete'])->assertOk()->assertJson(['done' => [], 'skipped' => [['id' => $a]]]);
        $this->assertSoftDeleted(Task::withTrashed()->find($b));
        $this->assertSame(Task::INBOX, Task::find($theirs)->status);
        $this->assertSame(Task::PENDING, Task::find($pending)->status); // BR03: chỉ Accept/Decline

        // Một Undo trả lại cả hai
        $batch = AuditLog::where('auditable_type', 'task')->where('auditable_id', $a)->where('action', 'deleted')->value('batch_id');
        $this->assertSame($batch, AuditLog::where('auditable_id', $b)->where('action', 'deleted')->value('batch_id'));
        $this->postJson("/undo/$batch")->assertOk();
        $this->assertSame(['A', 'B', 'C', 'Given'], collect($this->getJson('/inbox')->json())->pluck('title')->sort()->values()->all());

        // Convert: vào My tasks hoặc một dự án mình Biên tập; dự án chỉ xem thì cả lô bị từ chối, không đổi gì
        $this->postJson('/inbox/bulk', ['ids' => [$a], 'action' => 'convert'])->assertOk()->assertJson(['done' => [$a]]);
        $this->assertSame(Task::TODO, Task::find($a)->status);
        $this->postJson('/inbox/bulk', ['ids' => [$b, $c], 'action' => 'convert', 'project_id' => $this->project->id])->assertOk();
        $this->assertSame([$this->project->id, $this->project->id], [Task::find($b)->project_id, Task::find($c)->project_id]);

        $readonly = $this->courseProject($this->owner, 'Read only');
        $readonly->members()->create(['user_id' => $this->editor->id, 'role' => ProjectMember::VIEWER]);
        [$d, $e] = [$mk('D'), $mk('E')];
        $this->postJson('/inbox/bulk', ['ids' => [$d, $e], 'action' => 'convert', 'project_id' => $readonly->id])->assertJsonValidationErrors('project_id');
        $this->assertSame([Task::INBOX, Task::INBOX], [Task::find($d)->status, Task::find($e)->status]);
        $this->postJson('/inbox/bulk', ['ids' => [], 'action' => 'delete'])->assertJsonValidationErrors('ids');
        $this->postJson('/inbox/bulk', ['ids' => range(1, 501), 'action' => 'delete'])->assertJsonValidationErrors('ids');
        $this->postJson('/inbox/bulk', ['ids' => [$d, $d], 'action' => 'delete'])->assertJsonValidationErrors('ids.0');
        $this->postJson('/inbox/bulk', ['ids' => [$d], 'action' => 'archive'])->assertJsonValidationErrors('action');
    }

    public function test_delete_rules_and_undo(): void
    {
        $task = $this->projectTask();
        $this->actingAs($this->owner);
        $own = $this->postJson('/tasks', ['title' => 'Owner task', 'project_id' => $this->project->id])->json('id');
        $this->actingAs($this->editor)->deleteJson("/tasks/$own")->assertForbidden(); // BR14: Biên tập chỉ xóa việc mình tạo

        $batch = $this->deleteJson("/tasks/$task->id")->assertOk()->json('batch_id');
        $this->assertSoftDeleted($task);
        $this->postJson("/undo/$batch")->assertOk();
        $this->assertNotSoftDeleted($task);
    }

    public function test_dependencies_reject_loops_duplicates_and_other_projects(): void
    {
        [$a, $b, $c] = [$this->projectTask(), $this->projectTask(), $this->projectTask()];
        $link = fn ($t, $by) => $this->postJson("/tasks/$t->id/dependencies", ['blocked_by_id' => $by->id]);
        $link($a, $b)->assertCreated()->assertJson(['blocked' => true]);
        $link($b, $c)->assertCreated();
        $link($c, $a)->assertJsonValidationErrors('blocked_by_id'); // vòng gián tiếp
        $link($b, $a)->assertJsonValidationErrors('blocked_by_id'); // nối ngược
        $link($a, $a)->assertJsonValidationErrors('blocked_by_id');
        $mine = Task::create(['creator_id' => $this->editor->id, 'assignee_id' => $this->editor->id, 'title' => 'p', 'status' => Task::TODO]);
        $link($a, $mine)->assertJsonValidationErrors('blocked_by_id');

        $this->deleteJson("/tasks/$a->id/dependencies/$b->id")->assertJson(['blocked_by' => []]);
    }

    public function test_personal_tasks_and_private_fields_stay_private(): void
    {
        $mine = Task::create(['creator_id' => $this->owner->id, 'assignee_id' => $this->owner->id, 'title' => 'p', 'status' => Task::TODO]);
        $this->actingAs($this->editor)->getJson("/tasks/$mine->id")->assertForbidden();

        $task = $this->projectTask();
        $this->patchJson("/tasks/$task->id", ['assignee_id' => $this->editor->id]);
        $this->actingAs($this->viewer)->getJson("/tasks/$task->id")->assertOk()
            ->assertJsonMissingPath('field_values.'.$this->section($this->editor)->id)
            ->assertJsonPath('can.update', false);
        // Không ghi được vào field cá nhân của người khác
        $this->actingAs($this->owner)->patchJson("/tasks/$task->id", ['field_values' => [$this->section($this->editor)->id => 'x']])
            ->assertJsonValidationErrors('field_values.'.$this->section($this->editor)->id);
    }
    /** BR22: position chung của dự án (Biên tập trở lên), my_position riêng người phụ trách; không ghi nhật ký (BR39). */
    public function test_custom_order_positions_follow_br42(): void
    {
        $task = $this->projectTask();
        $this->patchJson("/tasks/$task->id", ['assignee_id' => $this->owner->id])->assertOk();
        $this->actingAs($this->owner)->patchJson("/tasks/$task->id/status", ['action' => 'accept'])->assertOk();
        $mine = $task->fresh()->my_position;
        $before = $task->auditLogs()->count();

        $this->actingAs($this->editor)->patchJson("/tasks/$task->id", ['position' => 7, 'my_position' => 9])->assertOk();
        $this->assertEquals([7, $mine], [$task->fresh()->position, $task->fresh()->my_position]); // my_position chỉ của người phụ trách
        $this->actingAs($this->owner)->patchJson("/tasks/$task->id", ['my_position' => 3])->assertOk();
        $this->assertEquals(3, $task->fresh()->my_position);
        $this->actingAs($this->viewer)->patchJson("/tasks/$task->id", ['position' => 1])->assertForbidden();

        $this->assertEquals([7, $before], [$task->fresh()->position, $task->auditLogs()->count()]);
    }

    /** BR02: việc không quay lại inbox, kể cả qua Restore value của History. */
    public function test_restore_value_cannot_send_a_task_back_to_inbox(): void
    {
        $task = $this->projectTask();
        $this->patchJson("/tasks/$task->id", ['assignee_id' => $this->owner->id])->assertOk(); // giao người khác: Pending
        $this->actingAs($this->owner)->patchJson("/tasks/$task->id/status", ['action' => 'accept'])->assertOk();
        $log = $task->auditLogs()->where('action', 'updated')->latest('id')->get()->first(fn ($l) => ($l->old_values['status'] ?? null) === Task::PENDING);
        $this->assertNotNull($log);

        $this->postJson("/audit-logs/$log->id/restore", ['key' => 'status', 'confirm' => true])->assertUnprocessable();
        $this->assertSame(Task::TODO, $task->fresh()->status);
    }

    /** Chốt 2026-10-31: đưa việc ra khỏi dự án (về Only me, sang dự án khác) như quyền xóa (BR14): người tạo hoặc Chủ dự án. */
    public function test_only_the_creator_or_the_owner_can_move_a_task_out_of_the_project(): void
    {
        $byOwner = Task::create(['creator_id' => $this->owner->id, 'project_id' => $this->project->id, 'title' => 'Owner made', 'status' => Task::TODO]);
        $other = app(ProjectService::class)->create($this->editor, 'Other');

        foreach ([null, $other->id] as $to) {
            $this->actingAs($this->editor)->patchJson("/tasks/$byOwner->id", ['project_id' => $to])->assertJsonValidationErrors('project_id');
        }
        $this->assertSame($this->project->id, $byOwner->fresh()->project_id);
        $this->patchJson("/tasks/$byOwner->id", ['title' => 'Still editable'])->assertOk(); // sửa khác vẫn được

        $mine = $this->projectTask(); // Biên tập tạo: chuyển được
        $this->actingAs($this->editor)->patchJson("/tasks/$mine->id", ['project_id' => $other->id])->assertOk();
        $this->actingAs($this->owner)->patchJson("/tasks/$byOwner->id", ['project_id' => null])->assertOk();
    }

    /** Rà soát L2: việc cha về Only me thì việc con rời người phụ trách cũ như việc cha: mất khối giờ, kế hoạch, không còn Pending. */
    public function test_moving_a_parent_to_only_me_frees_its_subtasks_from_their_old_assignee(): void
    {
        $parent = Task::create(['creator_id' => $this->owner->id, 'project_id' => $this->project->id, 'title' => 'Parent', 'status' => Task::TODO]);
        $sub = fn (array $a) => Task::create($a + ['creator_id' => $this->owner->id, 'project_id' => $this->project->id, 'parent_id' => $parent->id,
            'assignee_id' => $this->editor->id, 'title' => 'Sub']);
        $pending = $sub(['status' => Task::PENDING]);
        $planned = $sub(['status' => Task::TODO, 'planned_on' => now()->addDay()->toDateString(), 'estimate_minutes' => 30]);
        TimeBlock::create(['user_id' => $this->editor->id, 'task_id' => $planned->id, 'start_at' => now()->addHour(), 'end_at' => now()->addHours(2)]);

        $this->actingAs($this->owner)->patchJson("/tasks/$parent->id", ['project_id' => null])->assertOk();

        $this->assertSame(0, TimeBlock::where('user_id', $this->editor->id)->count());
        foreach ([$pending->fresh(), $planned->fresh()] as $t) {
            $this->assertSame([null, $this->owner->id, Task::TODO, null, null], [$t->project_id, $t->assignee_id, $t->status, $t->planned_on, $t->estimate_minutes]);
        }
    }

    /** Chốt 2026-10-31: không giao việc cho thành viên Chỉ xem (khớp BR18 của Import). */
    public function test_viewers_cannot_be_given_tasks_or_subtasks(): void
    {
        $task = $this->projectTask();
        $this->actingAs($this->editor)->patchJson("/tasks/$task->id", ['assignee_id' => $this->viewer->id])->assertJsonValidationErrors('assignee_id');
        $this->postJson('/tasks', ['title' => 'Sub', 'parent_id' => $task->id, 'assignee_id' => $this->viewer->id])->assertJsonValidationErrors('assignee_id');
        $this->assertNull($task->fresh()->assignee_id);
        $this->patchJson("/tasks/$task->id", ['assignee_id' => $this->owner->id])->assertOk();

        // Giao diện bỏ Viewer khỏi danh sách chọn người (store.assignable đọc viewers)
        $state = app(\App\Services\MyTasksService::class)->state($this->editor, $this->project);
        $this->assertEquals([$this->viewer->name], collect($state['projects'])->firstWhere('code', (string) $this->project->id)['viewers']->all());
    }

    /** Mục #13 (2026-11-08): nhân bản việc kèm việc con (1 cấp) và giá trị field; Viewer không nhân bản việc dự án. */
    public function test_duplicating_a_task_copies_fields_and_subtasks(): void
    {
        $points = $this->project->fields()->where('system_key', Field::POINTS)->sole();
        $task = $this->projectTask(['title' => 'Lab 3', 'description' => 'Read spec', 'due' => '2026-11-20', 'field_values' => [$points->id => 5]]);
        $task->update(['assignee_id' => $this->editor->id, 'estimate_minutes' => 45]); // ước lượng là của người phụ trách (Đợt 17)
        $this->postJson('/tasks', ['title' => 'Part A', 'parent_id' => $task->id, 'due' => '2026-11-18'])->assertCreated();

        $this->actingAs($this->viewer)->postJson("/tasks/$task->id/duplicate")->assertForbidden();
        $res = $this->actingAs($this->editor)->postJson("/tasks/$task->id/duplicate")->assertCreated()
            ->assertJsonPath('title', 'Lab 3 (copy)')
            ->assertJsonPath('estimate', 45)
            ->assertJsonPath('subtasks.0.title', 'Part A');
        $copy = Task::findOrFail($res->json('id'));
        $this->assertSame(5, $copy->field_values[$points->id]);
    }

    /** Rà soát L4: nhân bản không vượt Field access (cột Due, field bị khóa); việc con tự nhận vào My tasks như khi tạo. */
    public function test_duplicating_respects_field_access_and_puts_own_subtasks_in_my_tasks(): void
    {
        $points = $this->project->fields()->where('system_key', Field::POINTS)->sole();
        $task = $this->actingAs($this->owner)->projectTaskBy($this->owner, ['title' => 'Lab', 'due' => '2026-11-20', 'field_values' => [$points->id => 5]]);
        $task->update(['assignee_id' => $this->editor->id]);
        $this->postJson('/tasks', ['title' => 'Part', 'parent_id' => $task->id, 'assignee_id' => $this->editor->id, 'due' => '2026-11-18'])->assertCreated();
        $this->project->update(['column_access' => ['due' => ['access' => 'owner', 'editors' => []]]]);
        $points->update(['edit_access' => 'owner']);

        $id = $this->actingAs($this->editor)->postJson("/tasks/$task->id/duplicate")->assertCreated()->json('id');
        $copy = Task::findOrFail($id);
        $this->assertNull($copy->due_at);
        $this->assertArrayNotHasKey($points->id, $copy->field_values ?? []);
        $sub = $copy->subtasks()->sole();
        $this->assertSame($this->editor->id, $sub->assignee_id);
        $this->assertNull($sub->due_at);
        $this->assertSame($this->section($this->editor)->options[0]['id'], $sub->field_values[$this->section($this->editor)->id] ?? null);
    }

    private function projectTaskBy(User $user, array $attrs): Task
    {
        $this->actingAs($user)->postJson('/tasks', $attrs + ['title' => 'T', 'project_id' => $this->project->id])->assertCreated();

        return Task::latest('id')->first();
    }
}
