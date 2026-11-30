<?php

namespace Tests\Feature\Time;

use App\Models\InboxNotification;
use App\Models\Project;
use App\Models\ProjectMember;
use App\Models\Task;
use App\Models\TimeEntry;
use App\Models\TimesheetSubmission;
use App\Models\User;
use App\Services\AuditService;
use App\Services\InboxService;
use App\Services\MembershipService;
use App\Services\ProjectService;
use App\Services\TimeEntryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Timesheet tuần: UC07.04 (BR07.05). */
class TimesheetTest extends TestCase
{
    use RefreshDatabase;

    const WEEK = '2026-11-16';

    private User $owner;

    private User $editor;

    private User $viewer;

    private Project $project;

    private Task $task;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-11-18 05:00:00'); // trưa thứ Tư ở Việt Nam
        [$this->owner, $this->editor, $this->viewer] = User::factory()->count(3)->create(['timezone' => 'Asia/Ho_Chi_Minh'])->all();
        $this->project = $this->makeProject('Team');
        $this->task = $this->makeTask('Write');
    }

    private function makeProject(string $name, ?User $owner = null): Project
    {
        $project = app(ProjectService::class)->create($owner ?? $this->owner, $name);
        $project->update(['time_tracking' => true]);
        foreach ([[$this->editor, ProjectMember::EDITOR], [$this->viewer, ProjectMember::VIEWER]] as [$user, $role]) {
            $project->members()->firstOrCreate(['user_id' => $user->id], ['role' => $role]);
        }

        return $project;
    }

    private function makeTask(string $title, array $a = []): Task
    {
        return Task::create($a + ['creator_id' => $this->owner->id, 'project_id' => $this->project->id, 'title' => $title, 'status' => Task::TODO]);
    }

    private function entry(array $a = []): TimeEntry
    {
        return TimeEntry::create($a + ['task_id' => $this->task->id, 'project_id' => $this->project->id, 'user_id' => $this->editor->id, 'minutes' => 60, 'spent_on' => '2026-11-17']);
    }

    private function week(User $as, ?User $of = null, string $week = self::WEEK): array
    {
        return $this->actingAs($as)->getJson("/timesheets/$week".($of ? "?user=$of->id" : ''))->assertOk()->json();
    }

    /** @return list<string> */
    private function titles(array $week): array
    {
        return collect($week['projects'])->flatMap(fn ($p) => array_column(array_filter($p['rows'], fn ($r) => $r['kind'] !== 'general'), 'title'))->values()->all();
    }

    /** Dòng của nhóm theo tên (mỗi dự án bật Time tracking có thêm dòng General work on project ở đầu). */
    private function row(array $week, string $title, int $group = 0): array
    {
        return collect($week['projects'][$group]['rows'])->firstWhere('title', $title);
    }

    private function submit(?User $user = null, string $week = self::WEEK): void
    {
        $this->actingAs($user ?? $this->editor)->postJson("/timesheets/$week")->assertOk();
    }

    public function test_my_week_has_my_time_and_the_tasks_due_or_planned_in_it(): void
    {
        $mine = fn (string $title, array $a = []) => $this->makeTask($title, $a + ['assignee_id' => $this->editor->id]);
        $mine('Due Sunday', ['due_at' => '2026-11-22 16:59:59']);
        $mine('Due next Monday', ['due_at' => '2026-11-22 17:00:00']);
        $mine('Planned', ['planned_on' => '2026-11-18']);
        $mine('No date');
        $mine('Milestone', ['due_at' => '2026-11-18 05:00:00', 'is_milestone' => true]);
        $this->makeTask('Not mine', ['assignee_id' => $this->owner->id, 'due_at' => '2026-11-18 05:00:00']);
        $this->entry(['minutes' => 30]);
        $this->entry(['minutes' => 45]);
        $this->entry(['spent_on' => '2026-11-15']); // Chủ nhật tuần trước
        $this->entry(['user_id' => $this->owner->id]);

        $week = $this->week($this->editor, null, '2026-11-20'); // ngày nào của tuần cũng được
        $this->assertSame([self::WEEK, '2026-11-18', null, true], [$week['week'], $week['today'], $week['submitted_at'], $week['own']]);
        $this->assertSame(['2026-11-16', '2026-11-22'], [$week['days'][0], $week['days'][6]]);
        $this->assertSame(['Due Sunday', 'Milestone', 'Planned', 'Write'], $this->titles($week));
        $row = $this->row($week, 'Write');
        $this->assertSame([30, 45], array_column($row['entries'], 'minutes'));
        $this->assertTrue($row['can_log'] && $row['entries'][0]['can_update']);
    }

    public function test_only_open_projects_with_time_tracking_are_in_the_week(): void
    {
        $off = $this->makeProject('Off');
        $this->entry(['project_id' => $off->id, 'task_id' => null]);
        $off->update(['time_tracking' => false]);
        $archived = $this->makeProject('Archived');
        $this->entry(['project_id' => $archived->id, 'task_id' => null]);
        $archived->update(['archived_at' => now()]);
        $trashed = $this->makeProject('Trashed');
        $this->entry(['project_id' => $trashed->id, 'task_id' => null]);
        app(ProjectService::class)->delete($trashed);

        $week = $this->week($this->editor);
        $this->assertSame(['Archived'], array_column($week['projects'], 'name'));
        $this->assertFalse($this->row($week, 'Deleted or moved tasks')['entries'][0]['can_update']);
        $this->assertFalse($this->row($week, 'General work on project')['can_log']); // dự án lưu trữ: không ghi thêm
    }

    public function test_time_on_a_project_i_left_stays_without_any_name(): void
    {
        $this->entry();
        app(MembershipService::class)->remove($this->project->members()->where('user_id', $this->editor->id)->sole());

        $body = $this->actingAs($this->editor)->getJson('/timesheets/'.self::WEEK)->assertOk();
        $this->assertSame([null, 'Projects you left'], [$body->json('projects.0.id'), $body->json('projects.0.name')]);
        $this->assertSame([60, false], [$body->json('projects.0.rows.0.entries.0.minutes'), $body->json('projects.0.rows.0.entries.0.can_update')]);
        $body->assertDontSee('Team')->assertDontSee('Write');
    }

    public function test_deleted_and_moved_tasks_share_one_row_without_a_title(): void
    {
        $this->entry(['minutes' => 10]);
        $secret = $this->makeTask('Secret move');
        $this->entry(['task_id' => $secret->id, 'minutes' => 20]);
        $other = app(ProjectService::class)->create($this->owner, 'Hidden');
        $secret->update(['project_id' => $other->id]);
        app(AuditService::class)->batch(fn () => $this->task->delete());

        $body = $this->actingAs($this->editor)->getJson('/timesheets/'.self::WEEK)->assertOk()->assertDontSee('Secret move')->assertDontSee('Hidden');
        $row = $this->row($body->json(), 'Deleted or moved tasks');
        $this->assertSame([10, 20], array_column($row['entries'], 'minutes'));
        $this->assertFalse($row['can_log']);
    }

    public function test_an_owner_sees_only_the_time_on_their_projects(): void
    {
        $this->entry();
        $boss = User::factory()->create();
        $private = $this->makeProject('Private', $boss);
        $this->entry(['project_id' => $private->id, 'task_id' => null, 'minutes' => 200]);
        $this->makeTask('Planned', ['assignee_id' => $this->editor->id, 'planned_on' => '2026-11-18']);
        $this->submit();

        $body = $this->actingAs($this->owner)->getJson('/timesheets/'.self::WEEK."?user={$this->editor->id}")->assertOk()->assertDontSee('Private');
        $this->assertSame(['Write'], $this->titles($body->json())); // kế hoạch riêng của người khác không lộ
        $this->assertNotNull($body->json('submitted_at'));
        $this->assertFalse($body->json('own') || $this->row($body->json(), 'Write')['can_log']);
        $this->assertTrue($this->row($body->json(), 'Write')['entries'][0]['can_update']); // Chủ dự án vẫn sửa được khi đang In review
    }

    public function test_strangers_and_non_owners_cannot_open_the_week_of_others(): void
    {
        $this->entry();
        $stranger = User::factory()->create();
        app(ProjectService::class)->create($stranger, 'Mine')->update(['time_tracking' => true]);
        foreach ([[$this->viewer, $this->editor], [$this->editor, $this->owner], [$stranger, $this->editor], [$this->owner, $this->viewer]] as [$as, $of]) {
            $this->actingAs($as)->getJson('/timesheets/'.self::WEEK."?user=$of->id")->assertForbidden();
        }
        $this->getJson('/timesheets/'.self::WEEK.'?user=999999')->assertForbidden();
        $this->project->update(['time_tracking' => false]);
        $this->actingAs($this->owner)->getJson('/timesheets/'.self::WEEK."?user={$this->editor->id}")->assertForbidden();
        foreach (['nope', '2026-13-40', '1999-01-01'] as $bad) {
            $this->getJson("/timesheets/$bad")->assertNotFound();
        }
    }

    public function test_a_submitted_week_locks_its_own_person_everywhere_until_recalled(): void
    {
        $entry = $this->entry();
        $later = $this->entry(['spent_on' => '2026-11-15']);
        $this->submit();
        $this->assertFalse($this->row($this->week($this->editor), 'Write')['can_log']);

        $log = fn (string $day) => $this->actingAs($this->editor)->postJson("/tasks/{$this->task->id}/time", ['minutes' => 5, 'date' => $day]);
        $log('2026-11-16')->assertUnprocessable();
        $log('2026-11-15')->assertCreated(); // tuần trước chưa nộp
        $this->patchJson("/time/$entry->id", ['minutes' => 5])->assertUnprocessable();
        $this->patchJson("/time/$entry->id", ['date' => '2026-11-15'])->assertUnprocessable(); // ngày cũ bị khóa
        $this->patchJson("/time/$later->id", ['date' => '2026-11-16'])->assertUnprocessable(); // ngày mới bị khóa
        $this->deleteJson("/time/$entry->id")->assertUnprocessable();
        $this->assertSame([false, true, true], array_column($this->getJson("/tasks/{$this->task->id}/time")->json('entries'), 'can_update'));
        $this->assertSame(60, $entry->fresh()->minutes);

        // người khác ghi bình thường; Chủ dự án sửa được giờ của người đã nộp
        $this->actingAs($this->owner)->postJson("/tasks/{$this->task->id}/time", ['minutes' => 5, 'date' => '2026-11-16'])->assertCreated();
        $this->patchJson("/time/$entry->id", ['minutes' => 50])->assertOk();

        $this->actingAs($this->editor)->deleteJson('/timesheets/'.self::WEEK)->assertOk()->assertJson(['submitted_at' => null]);
        $this->patchJson("/time/$entry->id", ['minutes' => 5])->assertOk();
    }

    public function test_undo_cannot_bring_time_back_into_a_submitted_week(): void
    {
        $batch = $this->actingAs($this->editor)->deleteJson('/time/'.$this->entry()->id)->assertOk()->json('batch_id');
        $this->submit();
        $this->postJson("/undo/$batch")->assertUnprocessable();
        $this->assertSame(0, TimeEntry::count());
    }

    public function test_an_owner_is_locked_by_their_own_timesheet_only(): void
    {
        $this->submit($this->owner);
        $this->actingAs($this->owner)->postJson("/tasks/{$this->task->id}/time", ['minutes' => 5])->assertUnprocessable();
        $this->actingAs($this->editor)->postJson("/tasks/{$this->task->id}/time", ['minutes' => 5])->assertCreated();
    }

    public function test_empty_and_past_weeks_can_be_submitted_twice_is_fine_future_ones_cannot(): void
    {
        $this->submit(null, '2026-11-02');
        $at = TimesheetSubmission::sole()->submitted_at;
        $this->travel(1)->hours();
        $this->submit(null, '2026-11-04'); // cùng tuần
        $this->assertTrue($at->equalTo(TimesheetSubmission::sole()->submitted_at));
        $this->actingAs($this->editor)->postJson('/timesheets/2026-11-23')->assertUnprocessable();
        $this->travelTo('2026-11-22 17:30:00'); // đã thứ Hai ở Việt Nam
        $this->postJson('/timesheets/2026-11-23')->assertOk();
        $this->deleteJson('/timesheets/2026-11-09')->assertOk(); // chưa nộp mà thu hồi: không sao
    }

    /** @return list<string> tuần đã nhắc */
    private function reminded(?User $user = null): array
    {
        $this->artisan('notifications:send')->assertSuccessful();

        return InboxNotification::where('type', 'timesheet')->where('user_id', ($user ?? $this->editor)->id)->orderBy('id')->get()->map(fn ($n) => $n->data['week'])->all();
    }

    public function test_people_with_work_are_reminded_once_a_week_from_friday_16_local_time(): void
    {
        $this->makeTask('Mine', ['assignee_id' => $this->editor->id]);
        $this->travelTo('2026-11-20 08:59:00'); // thứ Sáu 15:59 ở Việt Nam
        $this->assertSame([], $this->reminded());
        $this->travelTo('2026-11-20 09:00:00');
        $this->assertSame([self::WEEK], $this->reminded());
        $this->travelTo('2026-11-22 16:59:00');
        $this->assertSame([self::WEEK], $this->reminded());
        $this->travelTo('2026-11-22 17:00:00'); // thứ Hai
        $this->assertSame([self::WEEK], $this->reminded());
        $this->travelTo('2026-11-27 09:00:00');
        $this->assertSame([self::WEEK, '2026-11-23'], $this->reminded());
        $this->assertSame([[], []], [$this->reminded($this->owner), $this->reminded($this->viewer)]); // không có việc, hoặc chỉ xem

        $row = app(InboxService::class)->feed($this->editor)[0];
        $this->assertSame(['Timesheet', '/timesheets?week=2026-11-23', 'Submit your timesheet for the week of Nov 23'], [$row['title'], $row['url'], $row['text']]);
    }

    public function test_each_person_picks_the_reminder_day_and_time(): void
    {
        $this->makeTask('Mine', ['assignee_id' => $this->editor->id]);
        $this->actingAs($this->editor)->patchJson('/settings/notifications', ['timesheet_remind_day' => 4, 'timesheet_remind_at' => '09:30'])->assertOk();
        $this->actingAs($this->editor)->patchJson('/settings/notifications', ['timesheet_remind_day' => 8])->assertUnprocessable();
        $this->travelTo('2026-11-19 02:29:00'); // thứ Năm 9:29 ở Việt Nam
        $this->assertSame([], $this->reminded());
        $this->travelTo('2026-11-19 02:30:00');
        $this->assertSame([self::WEEK], $this->reminded());
    }

    public function test_the_reminder_follows_the_timezone_of_the_person(): void
    {
        $this->editor->update(['timezone' => 'America/New_York']);
        $this->entry();
        $this->travelTo('2026-11-20 20:59:00');
        $this->assertSame([], $this->reminded());
        $this->travelTo('2026-11-23 04:59:00'); // còn Chủ nhật 23:59 ở New York
        $this->assertSame([self::WEEK], $this->reminded());
    }

    public function test_no_reminder_when_submitted_turned_off_paused_or_nothing_to_do(): void
    {
        $task = $this->makeTask('Mine', ['assignee_id' => $this->editor->id]);
        $this->travelTo('2026-11-20 10:00:00');
        $this->submit();
        $this->assertSame([], $this->reminded());
        TimesheetSubmission::query()->delete();
        $this->actingAs($this->editor)->patchJson('/settings/notifications', ['timesheet_reminder' => false])->assertOk();
        $this->assertSame([], $this->reminded());
        $this->editor->update(['timesheet_reminder' => true, 'notify_paused_until' => now()->addHour()]);
        $this->assertSame([], $this->reminded());
        $this->editor->update(['notify_paused_until' => null]);
        $this->project->update(['time_tracking' => false]);
        $this->assertSame([], $this->reminded());
        $this->project->update(['time_tracking' => true]);
        $task->update(['status' => Task::DONE]);
        $this->assertSame([], $this->reminded());
        $this->entry();
        $this->assertSame([self::WEEK], $this->reminded()); // đã ghi giờ trong tuần
    }

    public function test_the_page_and_the_sidebar_item_are_for_people_who_can_log_time(): void
    {
        foreach ([[$this->owner, true], [$this->editor, true], [$this->viewer, false]] as [$user, $shown]) {
            $this->assertSame($shown, isset($user->navItems()['timesheets']));
            $this->actingAs($user)->get('/timesheets?week=nope&user[]=x')->assertOk();
        }
        $nav = fn (User $u) => array_map(fn ($k) => ['key' => $k, 'on' => true], array_keys($u->navItems()));
        $this->actingAs($this->viewer)->patchJson('/settings/navigation', ['nav' => $nav($this->viewer)])->assertOk();
        $this->patchJson('/settings/navigation', ['nav' => $nav($this->owner)])->assertUnprocessable();
        $this->actingAs($this->owner)->patchJson('/settings/navigation', ['nav' => $nav($this->owner)])->assertOk();
        $this->project->update(['archived_at' => now()]);
        $this->assertFalse(isset($this->owner->navItems()['timesheets']));
    }

    public function test_add_task_finds_only_tasks_that_take_time(): void
    {
        $off = app(ProjectService::class)->create($this->owner, 'Off');
        $this->makeTask('Write off', ['project_id' => $off->id]);
        $this->makeTask('Write milestone', ['is_milestone' => true]);
        $titles = fn (User $as) => $this->actingAs($as)->getJson('/search?type=tasks&time=1&q=Write')->assertOk()->json('tasks.*.title');
        $this->assertSame(['Write milestone', 'Write'], $titles($this->owner));
        $this->assertSame([], $titles($this->viewer));
    }

    public function test_the_dashboard_tells_only_owners_who_submitted_the_last_due_week(): void
    {
        $this->submit();
        $status = fn (User $as) => app(TimeEntryService::class)->summary($this->project, $as, 'all')['timesheet'];
        $this->assertEquals(['week' => '2026-11-09', 'people' => [$this->owner->id, $this->editor->id], 'status' => (object) []], $status($this->owner)); // Viewer không có giờ: không có timesheet
        $this->assertNull($status($this->editor));
        $this->travelTo('2026-11-20 08:59:00'); // thứ Sáu 15:59
        $this->assertSame('2026-11-09', $status($this->owner)['week']);
        $this->travelTo('2026-11-20 09:00:00');
        $this->assertEquals([self::WEEK, (object) [$this->editor->id => 'submitted']], [$status($this->owner)['week'], $status($this->owner)['status']]);
    }

    public function test_project_tab_is_my_own_week_in_that_project(): void
    {
        $other = $this->makeProject('Other');
        $this->entry();
        $this->entry(['project_id' => $other->id, 'task_id' => null]);
        $this->entry(['user_id' => $this->owner->id]);

        $j = $this->actingAs($this->editor)->getJson('/timesheets/2026-11-18?project='.$this->project->id)->assertOk()->json();
        $this->assertSame(['Team'], array_column($j['projects'], 'name'));
        $this->assertSame([60], array_column($this->row($j, 'Write')['entries'], 'minutes')); // không có giờ của Chủ dự án

        $this->actingAs($this->owner)->getJson("/timesheets/2026-11-18?project={$this->project->id}&user={$this->editor->id}")->assertForbidden();
        $this->actingAs(User::factory()->create())->getJson('/timesheets/2026-11-18?project='.$this->project->id)->assertForbidden();
    }

    public function test_my_tasks_time_tracking_logs_time_on_any_task_i_am_assigned(): void
    {
        $off = $this->makeProject('Off');
        $off->update(['time_tracking' => false]);
        $task = Task::create(['creator_id' => $this->owner->id, 'project_id' => $off->id, 'title' => 'Spec', 'status' => Task::TODO, 'assignee_id' => $this->editor->id]);
        $private = Task::create(['creator_id' => $this->editor->id, 'title' => 'Read', 'status' => Task::TODO, 'assignee_id' => $this->editor->id, 'planned_on' => '2026-11-17']);

        // Tắt: không ghi được ở dự án đang tắt, việc riêng; không có trang Timesheets
        $this->actingAs($this->editor)->postJson("/tasks/$task->id/time", ['minutes' => 30])->assertForbidden();
        $this->actingAs($this->editor)->postJson("/tasks/$private->id/time", ['minutes' => 30])->assertForbidden();

        $this->editor->update(['time_tracking' => true]);
        $this->entry(['task_id' => $task->id, 'project_id' => $off->id, 'user_id' => $this->owner->id, 'minutes' => 20]); // ghi lúc dự án còn bật: dự án tắt thì mình chỉ thấy giờ mình
        $this->actingAs($this->editor)->postJson("/tasks/$task->id/time", ['minutes' => 30])->assertCreated()->assertJsonPath('actual', 30)->assertJsonCount(1, 'entries');
        $this->actingAs($this->editor)->postJson("/tasks/$private->id/time", ['minutes' => 45])->assertCreated()->assertJsonPath('actual', 45);
        $this->assertNull(TimeEntry::where('task_id', $private->id)->value('project_id'));
        // Việc không phụ trách ở dự án tắt: không; người khác trong dự án tắt không thấy giờ
        $this->actingAs($this->owner)->postJson("/tasks/$task->id/time", ['minutes' => 30])->assertForbidden();
        $this->actingAs($this->owner)->getJson("/tasks/$task->id/time")->assertForbidden();

        $week = $this->week($this->editor);
        $this->assertSame(['My tasks', 'Off'], collect($week['projects'])->pluck('name')->sort()->values()->all());
        $mine = collect($week['projects'])->firstWhere('name', 'My tasks');
        $this->assertSame(['my', 'Read', [45], true], [$mine['id'], $mine['rows'][0]['title'], array_column($mine['rows'][0]['entries'], 'minutes'), $mine['rows'][0]['can_log']]); // My tasks: không có General work

        // Tắt lại: giờ vẫn còn nhưng ẩn, như tắt ở dự án
        $this->editor->update(['time_tracking' => false]);
        $this->assertSame([], $this->week($this->editor)['projects']);
        $this->assertSame(1, TimeEntry::where('task_id', $private->id)->count());

        // Việc riêng đã sang người khác (qua dự án rồi về việc riêng): người cũ không thấy tên, người mới không cộng giờ người cũ
        $this->editor->update(['time_tracking' => true]);
        $this->owner->update(['time_tracking' => true]);
        $private->update(['assignee_id' => $this->owner->id, 'creator_id' => $this->owner->id]);
        $mine = collect($this->week($this->editor)['projects'])->firstWhere('name', 'My tasks');
        $this->assertSame('Deleted or moved tasks', $mine['rows'][0]['title']);
        $this->actingAs($this->owner)->postJson("/tasks/$private->id/time", ['minutes' => 5])->assertCreated()->assertJsonPath('actual', 5);
    }

    public function test_time_review_shows_each_person_on_my_projects_by_day(): void
    {
        $this->entry(['minutes' => 30, 'spent_on' => '2026-11-16']);
        $this->entry(['minutes' => 15, 'spent_on' => '2026-11-16']);
        TimesheetSubmission::create(['user_id' => $this->editor->id, 'week' => self::WEEK, 'submitted_at' => now()]);

        $j = $this->actingAs($this->owner)->getJson('/timesheets/2026-11-18/review')->assertOk()->json();
        $editor = collect($j['people'])->firstWhere('id', $this->editor->id);
        $this->assertSame([self::WEEK, 'submitted', 'Team', [45, 0, 0, 0, 0, 0, 0]], [$j['week'], $editor['status'], $editor['projects'][0]['name'], $editor['projects'][0]['days']]);
        $this->assertTrue(collect($j['people'])->firstWhere('id', $this->owner->id)['me']); // Chủ dự án duyệt cả tuần của mình
        $this->assertSame([], $this->actingAs($this->editor)->getJson('/timesheets/2026-11-18/review')->json('people')); // không làm chủ dự án nào
    }
}
