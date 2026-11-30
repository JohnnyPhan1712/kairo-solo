<?php

namespace Tests\Feature\Tasks;

use App\Models\Field;
use App\Models\InboxNotification;
use App\Models\Project;
use App\Models\ProjectMember;
use App\Models\Task;
use App\Models\TimeBlock;
use App\Models\User;
use App\Services\MyTasksService;
use App\Services\ProjectService;
use App\Services\TaskService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Module việc và Inbox: UC02.01, UC02.03–UC02.06, UC02.08–UC02.09, BR02.01–BR02.03, BR02.05–BR02.06, BR02.09–BR02.11, BR06.05. */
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
        $this->assertSame([$this->project->id, Task::TODO], [$sub->project_id, $sub->status]); // giao người khác: todo, vào My tasks của họ (BR02.03, 2026-11-19)
        $this->assertNotNull($sub->my_position);
        $this->postJson('/tasks', ['title' => 'mine', 'parent_id' => $task->id, 'assignee_id' => $this->editor->id])->assertCreated();
        $mine = Task::latest('id')->first();
        $this->assertSame(Task::TODO, $mine->status); // tự nhận: vào My tasks ngay
        $this->assertNotNull($mine->my_position);
        $this->postJson('/tasks', ['title' => 's2', 'parent_id' => $sub->id])->assertJsonValidationErrors('parent_id');
    }

    /** Đợt 5, 2026-11-19: việc con giao cho người khác vào thẳng My tasks của họ kèm việc cha (breadcrumb), Inbox có dòng assigned. */
    public function test_assigned_subtasks_land_in_my_tasks_with_their_parent(): void
    {
        $task = $this->projectTask();
        $this->postJson('/tasks', ['title' => 'Sub for owner', 'parent_id' => $task->id, 'assignee_id' => $this->owner->id])->assertCreated();
        $sub = Task::latest('id')->first();
        $this->actingAs($this->owner)->get('/inbox')->assertOk()->assertSee('Sub for owner');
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
        $this->patchJson($url, ['is_milestone' => true])->assertJson(['start' => '', 'is_milestone' => true]); // BR02.10
    }

    /** BR02.03 (2026-11-19): giao người khác là todo, vào My tasks của họ ngay; giao lại thì phần của người cũ bị bỏ. */
    public function test_assigning_someone_else_puts_it_in_their_my_tasks(): void
    {
        $task = $this->projectTask();
        $this->patchJson("/tasks/$task->id", ['assignee_id' => $this->owner->id])->assertJson(['status' => 'todo'])->assertJsonMissingPath('pending');
        $ownerSection = $this->section($this->owner);
        $this->assertArrayHasKey($ownerSection->id, $task->fresh()->field_values);
        $this->patchJson("/tasks/$task->id/status", ['action' => 'accept'])->assertJsonValidationErrors('action');
        $this->patchJson("/tasks/$task->id/status", ['action' => 'decline'])->assertJsonValidationErrors('action');

        // Giao lại: khối giờ chưa bắt đầu và section riêng của người cũ bị bỏ, người mới nhận ở cuối My tasks của họ
        $this->owner->timeBlocks()->createMany([
            ['task_id' => $task->id, 'start_at' => now()->addDay(), 'end_at' => now()->addDay()->addHour()],
            ['task_id' => $task->id, 'start_at' => now()->subDay(), 'end_at' => now()->subDay()->addHour()],
        ]);
        $this->patchJson("/tasks/$task->id", ['assignee_id' => $this->editor->id])->assertJson(['status' => 'todo']);
        $this->assertCount(1, $task->timeBlocks()->get());
        $this->assertArrayNotHasKey($ownerSection->id, $task->fresh()->field_values);
        $this->assertArrayHasKey($this->section($this->editor)->id, $task->fresh()->field_values);
    }

    public function test_two_edits_of_different_fields_from_a_stale_copy_keep_both_values(): void
    {
        $points = $this->project->fields()->where('system_key', Field::POINTS)->sole();
        $task = $this->projectTask();
        $section = $task->field_values[$this->section($this->project)->id];
        [$a, $b] = [$task->fresh(), $task->fresh()];

        app(TaskService::class)->update($a, $this->editor, ['field_values' => [$points->id => 5]]);
        app(TaskService::class)->update($b, $this->editor, ['field_values' => [$this->section($this->project)->id => $section]]);

        $this->assertSame(5, $task->fresh()->field_values[$points->id]);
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

        $mail = Task::create(['creator_id' => $this->editor->id, 'assignee_id' => $this->editor->id, 'title' => 'Mail item', 'status' => Task::TODO, 'source' => 'email', 'description' => 'Body']);
        InboxNotification::send($this->editor->id, 'email_task', $mail);
        // 2026-11-19: mọi dòng một kiểu, không còn Convert, Accept/Decline, chọn nhiều, Needs action; ⋯ chỉ Mark as unread/read
        $html = $this->get('/inbox')->assertOk()->assertSee('Mail item')->assertSee('aria-expanded', false)->getContent();
        $main = strstr(strstr($html, '<main'), '</main>', true);
        foreach (['Convert to', 'Needs action', 'Accept', 'items selected'] as $gone) {
            $this->assertStringNotContainsString($gone, $main);
        }
        $this->assertStringNotContainsString('<select', strstr(strstr($html, '<main'), '</main>', true)); // phần Inbox, không tính hộp + Create của thanh trên
        // Đợt 12: một cột kiểu Asana, không bảng, không ô tìm riêng (dùng ô tìm trên thanh trên)
        $this->assertSame(0, preg_match_all('/<th[\s>]/', $html));
        $this->assertStringNotContainsString('Search inbox', $html);
        $this->assertStringContainsString('max-w-[800px]', $html);
    }

    /** 2026-11-19 (như Asana): nhóm Today / Past 7 days / Earlier theo lúc đến, tính theo múi giờ Profile. */
    public function test_inbox_groups_follow_the_profile_timezone(): void
    {
        $tz = 'Pacific/Kiritimati'; // UTC+14: "hôm nay" khác ngày UTC phần lớn thời gian
        $this->editor->update(['timezone' => $tz]);
        foreach (['Now' => now(), 'Start of today' => now($tz)->startOfDay(), 'Yesterday' => now($tz)->startOfDay()->subMinute(), 'Old' => now()->subDays(9)] as $title => $at) {
            $t = Task::create(['creator_id' => $this->editor->id, 'assignee_id' => $this->editor->id, 'title' => $title, 'status' => Task::TODO, 'source' => 'email']);
            InboxNotification::send($this->editor->id, 'email_task', $t);
            InboxNotification::where('task_id', $t->id)->update(['created_at' => $at->utc()]);
        }
        $rows = collect($this->actingAs($this->editor)->get('/inbox')->assertOk()->viewData('rows'))->pluck('group', 'title');
        $this->assertEquals(['Now' => 0, 'Start of today' => 0, 'Yesterday' => 1, 'Old' => 2], $rows->all());
    }

    public function test_delete_rules_and_undo(): void
    {
        $task = $this->projectTask();
        $this->actingAs($this->owner);
        $own = $this->postJson('/tasks', ['title' => 'Owner task', 'project_id' => $this->project->id])->json('id');
        $this->actingAs($this->viewer)->deleteJson("/tasks/$own")->assertForbidden();
        // Chốt 2026-11-24, như Asana: Biên tập xóa được cả việc người khác tạo
        $this->actingAs($this->editor)->deleteJson("/tasks/$own")->assertOk();
        $this->assertSoftDeleted('tasks', ['id' => $own]);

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

    /** BR03.02: position chung của dự án (Biên tập trở lên), my_position riêng người phụ trách; không ghi nhật ký (BR12.01). */
    public function test_custom_order_positions_follow_drag(): void
    {
        $task = $this->projectTask();
        $this->patchJson("/tasks/$task->id", ['assignee_id' => $this->owner->id])->assertOk();
        $mine = $task->fresh()->my_position;
        $before = $task->auditLogs()->count();

        $this->actingAs($this->editor)->patchJson("/tasks/$task->id", ['position' => 7, 'my_position' => 9])->assertOk();
        $this->assertEquals([7, $mine], [$task->fresh()->position, $task->fresh()->my_position]); // my_position chỉ của người phụ trách
        $this->actingAs($this->owner)->patchJson("/tasks/$task->id", ['my_position' => 3])->assertOk();
        $this->assertEquals(3, $task->fresh()->my_position);
        $this->actingAs($this->viewer)->patchJson("/tasks/$task->id", ['position' => 1])->assertForbidden();

        $this->assertEquals([7, $before], [$task->fresh()->position, $task->auditLogs()->count()]);
    }

    /** BR02.02 (2026-11-19): nhật ký cũ còn trạng thái pending; Restore value đưa về todo, không ghi lại trạng thái đã bỏ. */
    public function test_restoring_an_old_pending_status_gives_todo(): void
    {
        $task = $this->projectTask();
        $this->patchJson("/tasks/$task->id/status", ['action' => 'complete'])->assertOk();
        $log = $task->auditLogs()->latest('id')->get()->first(fn ($l) => isset($l->old_values['status']));
        DB::table('audit_logs')->where('id', $log->id) // như nhật ký trước 2026-11-19 (BR12.01: model không cho sửa)
            ->update(['old_values' => json_encode(['status' => 'pending'] + $log->old_values)]);
        $log->refresh();
        $this->postJson("/audit-logs/$log->id/restore", ['key' => 'status', 'confirm' => true])->assertOk();
        $this->assertSame(Task::TODO, $task->fresh()->status);
    }

    /** Chốt 2026-10-31 (giữ ở 2026-11-24): đưa việc ra khỏi dự án (về Only me, sang dự án khác) chỉ người tạo hoặc Chủ dự án. */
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

    /** Rà soát L2: việc cha về Only me thì việc con rời người phụ trách cũ như việc cha: mất khối giờ, kế hoạch. */
    public function test_moving_a_parent_to_only_me_frees_its_subtasks_from_their_old_assignee(): void
    {
        $parent = Task::create(['creator_id' => $this->owner->id, 'project_id' => $this->project->id, 'title' => 'Parent', 'status' => Task::TODO]);
        $sub = fn (array $a) => Task::create($a + ['creator_id' => $this->owner->id, 'project_id' => $this->project->id, 'parent_id' => $parent->id,
            'assignee_id' => $this->editor->id, 'title' => 'Sub']);
        $plain = $sub(['status' => Task::TODO]);
        $planned = $sub(['status' => Task::TODO, 'planned_on' => now()->addDay()->toDateString(), 'estimate_minutes' => 30]);
        TimeBlock::create(['user_id' => $this->editor->id, 'task_id' => $planned->id, 'start_at' => now()->addHour(), 'end_at' => now()->addHours(2)]);

        $this->actingAs($this->owner)->patchJson("/tasks/$parent->id", ['project_id' => null])->assertOk();

        $this->assertSame(0, TimeBlock::where('user_id', $this->editor->id)->count());
        foreach ([[null, $plain->fresh()], [30, $planned->fresh()]] as [$estimate, $t]) {
            $this->assertSame([null, $this->owner->id, Task::TODO, null, $estimate], [$t->project_id, $t->assignee_id, $t->status, $t->planned_on, $t->estimate_minutes]);
        }
    }

    /** Chốt 2026-10-31: không giao việc cho thành viên Chỉ xem (khớp BR04.09 của Import). */
    public function test_viewers_cannot_be_given_tasks_or_subtasks(): void
    {
        $task = $this->projectTask();
        $this->actingAs($this->editor)->patchJson("/tasks/$task->id", ['assignee_id' => $this->viewer->id])->assertJsonValidationErrors('assignee_id');
        $this->postJson('/tasks', ['title' => 'Sub', 'parent_id' => $task->id, 'assignee_id' => $this->viewer->id])->assertJsonValidationErrors('assignee_id');
        $this->assertNull($task->fresh()->assignee_id);
        $this->patchJson("/tasks/$task->id", ['assignee_id' => $this->owner->id])->assertOk();

        // Giao diện bỏ Viewer khỏi danh sách chọn người (store.assignable đọc viewers)
        $state = app(MyTasksService::class)->state($this->editor, $this->project);
        $this->assertEquals([$this->viewer->name], collect($state['projects'])->firstWhere('code', (string) $this->project->id)['readers']->all());
    }

    /** Mục #13 (2026-11-08): nhân bản việc kèm việc con (1 cấp) và giá trị field; Viewer không nhân bản việc dự án. */
    public function test_duplicating_a_task_copies_fields_and_subtasks(): void
    {
        $points = $this->project->fields()->where('system_key', Field::POINTS)->sole();
        $task = $this->projectTask(['title' => 'Lab 3', 'description' => 'Read spec', 'due' => '2026-11-20', 'field_values' => [$points->id => 5]]);
        $task->update(['assignee_id' => $this->editor->id, 'estimate_minutes' => 45]);
        $this->postJson('/tasks', ['title' => 'Part A', 'parent_id' => $task->id, 'due' => '2026-11-18', 'estimate' => 15])->assertCreated();

        $this->actingAs($this->viewer)->postJson("/tasks/$task->id/duplicate")->assertForbidden();
        $res = $this->actingAs($this->editor)->postJson("/tasks/$task->id/duplicate")->assertCreated()
            ->assertJsonPath('title', 'Lab 3 (copy)')
            ->assertJsonPath('estimate', 45)
            ->assertJsonPath('subtasks.0.title', 'Part A');
        $copy = Task::findOrFail($res->json('id'));
        $this->assertSame(5, $copy->field_values[$points->id]);
        $this->assertSame(15, $copy->subtasks()->sole()->estimate_minutes);

        // Người khác nhân bản: bản sao chưa giao ai, ước lượng là của việc nên vẫn mang theo (D11)
        $other = Task::findOrFail($this->actingAs($this->owner)->postJson("/tasks/$task->id/duplicate")->assertCreated()->json('id'));
        $this->assertNull($other->assignee_id);
        $this->assertSame(45, $other->estimate_minutes);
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
