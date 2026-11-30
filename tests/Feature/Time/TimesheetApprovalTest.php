<?php

namespace Tests\Feature\Time;

use App\Models\InboxNotification;
use App\Models\Project;
use App\Models\ProjectMember;
use App\Models\Task;
use App\Models\TimeEntry;
use App\Models\TimesheetSubmission;
use App\Models\User;
use App\Services\InboxService;
use App\Services\ProjectService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Timesheets như Asana (2026-11-30): Billing, Description, General work on project, duyệt, dòng tự thêm, Export CSV (BR07.01, BR07.05). */
class TimesheetApprovalTest extends TestCase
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
        [$this->owner, $this->editor, $this->viewer] = User::factory()->count(3)->create(['timezone' => 'Asia/Ho_Chi_Minh'])->each->refresh()->all(); // refresh: nạp mặc định của cột như khi đăng nhập thật
        $this->project = app(ProjectService::class)->create($this->owner, 'Team');
        $this->project->update(['time_tracking' => true]);
        $this->project->members()->create(['user_id' => $this->editor->id, 'role' => ProjectMember::EDITOR]);
        $this->project->members()->create(['user_id' => $this->viewer->id, 'role' => ProjectMember::VIEWER]);
        $this->task = Task::create(['creator_id' => $this->owner->id, 'project_id' => $this->project->id, 'title' => 'Write', 'status' => Task::TODO]);
    }

    private function log(User $as, array $body = [], ?string $url = null)
    {
        return $this->actingAs($as)->postJson($url ?? "/tasks/{$this->task->id}/time", $body + ['minutes' => 30, 'date' => '2026-11-17']);
    }

    private function week(User $as, string $query = ''): array
    {
        return $this->actingAs($as)->getJson('/timesheets/'.self::WEEK.$query)->assertOk()->json();
    }

    private function decide(User $as, string $action, ?User $of = null, string $note = '')
    {
        return $this->actingAs($as)->postJson('/timesheets/'.self::WEEK.'/review', ['user' => ($of ?? $this->editor)->id, 'action' => $action, 'note' => $note]);
    }

    private function stateOf(): ?string
    {
        return TimesheetSubmission::where('user_id', $this->editor->id)->value('status');
    }

    public function test_an_entry_has_billing_and_a_description(): void
    {
        $this->log($this->editor, ['billable' => true, 'description' => '  Draft  '])->assertCreated()
            ->assertJsonPath('entries.0.billable', true)->assertJsonPath('entries.0.description', 'Draft');
        $id = TimeEntry::sole()->id;
        $this->patchJson("/time/$id", ['billable' => false, 'description' => ''])->assertOk();
        $this->assertSame([false, null], [TimeEntry::sole()->billable, TimeEntry::sole()->description]);
        $this->patchJson("/time/$id", ['minutes' => 40])->assertOk(); // không gửi Billing thì giữ nguyên
        $this->assertFalse(TimeEntry::sole()->billable);
        $this->patchJson("/time/$id", ['billable' => null])->assertOk();
        $this->assertNull(TimeEntry::sole()->billable); // Choose if billable
        $this->log($this->editor, ['description' => str_repeat('a', 501)])->assertUnprocessable()->assertJsonValidationErrors('description');
        $this->log($this->editor, ['billable' => 'maybe'])->assertUnprocessable();
    }

    public function test_general_work_on_project_logs_time_without_a_task(): void
    {
        $url = "/projects/{$this->project->id}/time";
        $this->log($this->editor, ['billable' => true], $url)->assertCreated();
        $this->log($this->viewer, [], $url)->assertForbidden();
        $this->log(User::factory()->create(), [], $url)->assertForbidden();
        $this->project->update(['time_tracking' => false]);
        $this->log($this->editor, [], $url)->assertForbidden();
        $this->project->update(['time_tracking' => true]);

        $entry = TimeEntry::sole();
        $this->assertSame([true, null, $this->project->id], [$entry->general, $entry->task_id, $entry->project_id]);
        $general = collect($this->week($this->editor)['projects'][0]['rows'])->firstWhere('kind', 'general');
        $this->assertSame(['General work on project', [30], true], [$general['title'], array_column($general['entries'], 'minutes'), $general['can_log']]);
        // không tính là giờ của việc đã xóa hoặc đã chuyển đi (Dashboard)
        $this->assertSame(0, $this->actingAs($this->owner)->getJson("/projects/{$this->project->id}/time")->json('elsewhere'));
    }

    public function test_submit_review_approve_reject_and_recall_like_asana(): void
    {
        $entry = TimeEntry::find($this->log($this->editor, ['billable' => true])->json('entries.0.id'));
        $this->actingAs($this->editor)->postJson('/timesheets/'.self::WEEK, ['note' => 'All done'])->assertOk()
            ->assertJson(['status' => 'submitted', 'note' => 'All done', 'locked' => true]);
        $this->assertSame('All done', InboxNotification::where('user_id', $this->owner->id)->where('type', 'timesheet_status')->sole()->data['excerpt']);
        $row = app(InboxService::class)->feed($this->owner)[0];
        $this->assertSame([$this->editor->name.' submitted their timesheet for the week of Nov 16', '/timesheets?week='.self::WEEK.'&user='.$this->editor->id],
            [$row['text'], $row['url']]);

        // In review: Chủ dự án sửa được, người nộp thì không
        $this->actingAs($this->owner)->patchJson("/time/$entry->id", ['minutes' => 45])->assertOk();
        $this->actingAs($this->editor)->patchJson("/time/$entry->id", ['minutes' => 50])->assertUnprocessable();

        $this->decide($this->viewer, 'approve')->assertForbidden();
        $this->decide($this->owner, 'recall')->assertUnprocessable(); // chưa duyệt
        $review = $this->decide($this->owner, 'approve')->assertOk()->json('people');
        $card = collect($review)->firstWhere('id', $this->editor->id);
        $this->assertSame(['approved', $this->owner->name, 45, 45], [$card['status'], $card['reviewed_by'], $card['projects'][0]['billable'], $card['projects'][0]['days'][1]]);

        // Approved: khóa cả hai bên, người nộp không thu hồi được
        $this->actingAs($this->owner)->patchJson("/time/$entry->id", ['minutes' => 20])->assertUnprocessable();
        $this->actingAs($this->editor)->deleteJson('/timesheets/'.self::WEEK)->assertUnprocessable();
        $this->assertFalse($this->week($this->owner, "?user={$this->editor->id}")['projects'][0]['rows'][1]['entries'][0]['can_update']);
        $this->assertSame('approved', InboxNotification::where('user_id', $this->editor->id)->latest('id')->first()->data['status']);

        $this->decide($this->owner, 'recall')->assertOk();
        $this->assertSame('submitted', $this->stateOf());
        $this->decide($this->owner, 'reject', note: 'Split the meeting time')->assertOk();
        $this->assertSame(['rejected', 'Split the meeting time'], [$this->stateOf(), $this->week($this->editor)['review_note']]);
        $this->assertSame($this->owner->name.' rejected your timesheet for the week of Nov 16', app(InboxService::class)->feed($this->editor)[0]['text']);

        // Rejected: người nộp sửa và nộp lại
        $this->actingAs($this->editor)->patchJson("/time/$entry->id", ['minutes' => 50])->assertOk();
        $this->actingAs($this->editor)->postJson('/timesheets/'.self::WEEK)->assertOk()->assertJsonPath('status', 'submitted')->assertJsonPath('review_note', null);
        $this->actingAs($this->editor)->deleteJson('/timesheets/'.self::WEEK)->assertOk()->assertJsonPath('status', null); // Recall submission
    }

    public function test_a_reviewer_can_submit_on_behalf_and_owners_review_themselves(): void
    {
        $this->log($this->editor);
        $this->decide($this->owner, 'submit', note: 'Forgot to submit')->assertOk();
        $sub = TimesheetSubmission::sole();
        $this->assertSame(['submitted', $this->owner->id, 'Forgot to submit'], [$sub->status, $sub->submitted_by, $sub->note]);
        $this->assertSame($this->owner->name, $this->week($this->editor)['submitted_by']);
        $this->assertSame($this->owner->name.' submitted your timesheet for the week of Nov 16', app(InboxService::class)->feed($this->editor)[0]['text']);
        $this->decide($this->owner, 'submit')->assertUnprocessable(); // đã nộp
        $this->assertSame(1, TimesheetSubmission::count());

        // Chủ dự án duyệt tuần của chính mình (không có người duyệt nào khác)
        $this->actingAs($this->owner)->postJson('/timesheets/'.self::WEEK)->assertOk();
        $this->decide($this->owner, 'approve', $this->owner)->assertOk();
        $this->assertSame('approved', TimesheetSubmission::where('user_id', $this->owner->id)->value('status'));
        $this->decide($this->editor, 'approve', $this->editor)->assertForbidden(); // không làm chủ dự án nào
    }

    public function test_a_reviewer_only_decides_weeks_with_time_on_their_projects(): void
    {
        $this->log($this->editor);
        $this->project->members()->where('user_id', $this->editor->id)->delete();
        $this->decide($this->owner, 'submit')->assertOk(); // tuần có giờ ở dự án mình
        $this->actingAs($this->owner)->postJson('/timesheets/2026-11-09/review', ['user' => $this->editor->id, 'action' => 'submit'])->assertForbidden();
        $json = $this->actingAs($this->owner)->getJson("/timesheets/2026-11-09?user={$this->editor->id}")->assertOk(); // vẫn xem được
        $this->assertFalse($json->json('reviewable'));
        $this->assertNotContains($this->editor->id, array_column($this->getJson('/timesheets/2026-11-09/review')->json('people'), 'id'));
        // đã rời dự án: Export không lộ tên dự án, tên việc
        $csv = $this->actingAs($this->editor)->get('/timesheets/export?scope=mine&from=2026-11-16&to=2026-11-22')->assertOk()->streamedContent();
        $this->assertStringContainsString('Projects you left', $csv);
        $this->assertStringNotContainsString('Team', $csv);
        $this->assertStringNotContainsString('Write', $csv);
    }

    public function test_recalling_a_rejection_saves_the_running_timer_first(): void
    {
        $this->log($this->editor);
        $this->actingAs($this->editor)->postJson('/timesheets/'.self::WEEK)->assertOk();
        $this->decide($this->owner, 'reject')->assertOk();
        $this->actingAs($this->editor)->postJson("/tasks/{$this->task->id}/timer")->assertOk();
        $this->travel(10)->minutes();
        $this->decide($this->owner, 'recall')->assertOk();
        $this->assertSame([30, 10], TimeEntry::orderBy('id')->pluck('minutes')->all());
        $this->assertNull($this->actingAs($this->editor)->getJson('/timer')->json('timer'));
    }

    public function test_deleting_general_work_undoes_whole_and_activity_hides_the_description(): void
    {
        $this->log($this->editor, ['billable' => true, 'description' => 'Secret plan'], "/projects/{$this->project->id}/time")->assertCreated();
        $id = TimeEntry::sole()->id;
        $this->patchJson("/time/$id", ['description' => 'Secret plan B'])->assertOk();
        $batch = $this->deleteJson("/time/$id")->assertOk()->json('batch_id');
        $this->assertStringNotContainsString('Secret', $this->actingAs($this->viewer)->getJson("/projects/{$this->project->id}/activity")->assertOk()->assertJsonPath('data.0.name', 'Team')->getContent());
        $this->actingAs($this->editor)->postJson("/undo/$batch")->assertOk();
        $this->assertSame([true, true, 'Secret plan B'], [TimeEntry::sole()->general, TimeEntry::sole()->billable, TimeEntry::sole()->description]);
    }

    public function test_rows_are_added_removed_copied_and_cleared_per_week(): void
    {
        $other = Task::create(['creator_id' => $this->owner->id, 'project_id' => $this->project->id, 'title' => 'Read', 'status' => Task::TODO]);
        $rows = fn (array $week) => collect($week['projects'])->mapWithKeys(fn ($g) => [$g['name'] => array_column(array_filter($g['rows'], fn ($r) => $r['kind'] === 'task'), 'title')])->all();
        $url = '/timesheets/'.self::WEEK.'/rows';

        $this->assertSame([], $this->week($this->editor)['projects']);
        $this->actingAs($this->editor)->postJson($url, ['project' => $this->project->id])->assertOk()->assertJsonPath('projects.0.name', 'Team');
        $this->assertSame(['Team' => ['Write']], $rows($this->actingAs($this->editor)->postJson($url, ['project' => $this->project->id, 'task' => $this->task->id])->assertOk()->json()));
        $this->actingAs($this->viewer)->postJson($url, ['project' => $this->project->id])->assertUnprocessable(); // chỉ xem
        $this->actingAs($this->editor)->postJson($url, ['project' => 'my'])->assertUnprocessable(); // chưa bật Time tracking của My tasks
        $this->actingAs($this->editor)->postJson($url, ['project' => $this->project->id, 'task' => 999999])->assertUnprocessable();

        $this->actingAs($this->editor)->deleteJson($url, ['project' => 999999])->assertUnprocessable();
        $this->actingAs($this->editor)->deleteJson($url, ['project' => $this->project->id, 'task' => 999999])->assertUnprocessable();
        $this->actingAs($this->editor)->postJson('/timesheets/'.self::WEEK.'/copy?project=999999')->assertForbidden();

        // Copy tasks sang tuần sau, rồi bỏ: dòng có giờ thì không bỏ được
        $next = '/timesheets/2026-11-23';
        $this->assertSame(['Team' => ['Write']], $rows($this->actingAs($this->editor)->postJson("$next/copy")->assertOk()->json()));
        $this->log($this->editor);
        $this->actingAs($this->editor)->deleteJson($url, ['project' => $this->project->id, 'task' => $this->task->id])->assertUnprocessable();
        $this->actingAs($this->editor)->postJson($url, ['project' => $this->project->id, 'task' => $other->id])->assertOk();
        $this->actingAs($this->editor)->deleteJson($url, ['project' => $this->project->id, 'task' => $other->id])->assertOk();
        $this->assertSame(['Team' => ['Write']], $rows($this->week($this->editor)));

        // Prepopulate: việc mình phụ trách tới hạn trong tuần tự vào; dòng đã bỏ không quay lại; Clear bỏ mọi dòng chưa có giờ; tắt thì không thêm
        $other->update(['assignee_id' => $this->editor->id, 'due_at' => '2026-11-19 05:00:00']);
        $plan = Task::create(['creator_id' => $this->owner->id, 'project_id' => $this->project->id, 'title' => 'Plan', 'status' => Task::TODO, 'assignee_id' => $this->editor->id, 'due_at' => '2026-11-19 05:00:00']);
        $this->assertSame(['Team' => ['Plan', 'Write']], $rows($this->week($this->editor)));
        $this->actingAs($this->editor)->postJson('/timesheets/'.self::WEEK.'/clear')->assertOk();
        $this->assertSame(['Team' => ['Write']], $rows($this->week($this->editor)));
        $this->actingAs($this->editor)->putJson('/timesheets/settings', ['prepopulate' => false])->assertNoContent();
        $plan->update(['due_at' => '2026-11-26 05:00:00']);
        $this->assertSame(['Team' => ['Write']], $rows($this->actingAs($this->editor)->getJson('/timesheets/2026-11-23')->json())); // Plan tới hạn tuần đó nhưng không tự vào
        $this->assertFalse($this->editor->fresh()->timesheet_prepopulate);

        // Tuần đã nộp: không đổi dòng
        $this->actingAs($this->editor)->postJson('/timesheets/'.self::WEEK)->assertOk();
        $this->actingAs($this->editor)->postJson($url, ['project' => $this->project->id, 'task' => $other->id])->assertUnprocessable();
    }

    public function test_export_csv_of_my_time_and_of_the_people_i_review(): void
    {
        $this->log($this->editor, ['billable' => true, 'description' => '=cmd']);
        $this->log($this->owner, ['minutes' => 90, 'date' => '2026-11-16']);
        $csv = fn (User $as, string $scope, string $to = '2026-11-22') => $this->actingAs($as)->get("/timesheets/export?scope=$scope&from=2026-11-16&to=$to");

        $mine = $csv($this->editor, 'mine')->assertOk()->assertHeader('Content-Type', 'text/csv; charset=UTF-8')->streamedContent();
        $lines = explode("\r\n", ltrim($mine, "\xEF\xBB\xBF"));
        $this->assertSame('Date,Person,Project,Task,Time,Minutes,Billable,Description,Status', $lines[0]);
        $this->assertSame('2026-11-17,'.$this->editor->name.",Team,Write,0h 30m,30,Billable,'=cmd,Not submitted", $lines[1]); // chống CSV injection
        $this->assertCount(2, $lines);

        $this->assertCount(3, explode("\r\n", $csv($this->owner, 'reviews')->assertOk()->streamedContent())); // cả mình và người mình duyệt
        $this->assertCount(1, explode("\r\n", $csv($this->editor, 'reviews')->assertOk()->streamedContent())); // không làm chủ dự án nào
        $this->actingAs($this->editor)->getJson('/timesheets/export?scope=mine&from=2026-11-16&to=2027-12-01')->assertUnprocessable();
        $this->actingAs($this->editor)->getJson('/timesheets/export?scope=all&from=2026-11-16&to=2026-11-22')->assertUnprocessable();
    }

    public function test_rows_change_under_the_same_lock_as_submit(): void
    {
        $locked = [];
        DB::listen(function ($q) use (&$locked) {
            if (str_contains($q->sql, 'for update') || str_contains($q->sql, '`timesheet_rows`')) {
                $locked[] = str_contains($q->sql, 'for update') ? 'lock' : 'rows';
            }
        });
        foreach (['', '/copy', '/clear'] as $i => $path) {
            $locked = [];
            $this->actingAs($this->editor)->postJson('/timesheets/'.self::WEEK.($path ?: '/rows'), $path ? [] : ['project' => $this->project->id, 'task' => $this->task->id])->assertOk();
            $this->assertSame('lock', $locked[0] ?? null, $path);
        }
    }

    public function test_the_reviewer_is_told_about_time_on_projects_they_do_not_own(): void
    {
        $this->log($this->editor);
        $seen = fn () => [collect($this->actingAs($this->owner)->getJson('/timesheets/'.self::WEEK.'/review')->json('people'))->firstWhere('id', $this->editor->id)['elsewhere'],
            $this->getJson('/timesheets/'.self::WEEK."?user={$this->editor->id}")->json('elsewhere')];
        $this->assertSame([false, false], $seen());
        $entry = TimeEntry::create(['user_id' => $this->editor->id, 'project_id' => null, 'minutes' => 10, 'spent_on' => self::WEEK]);
        $this->assertSame([false, false], $seen()); // giờ việc riêng: không báo
        $entry->update(['project_id' => app(ProjectService::class)->create($this->editor, 'Secret')->id]);
        $this->assertSame([true, true], $seen());
        $this->assertFalse($this->actingAs($this->editor)->getJson('/timesheets/'.self::WEEK)->json('elsewhere'));
    }

    public function test_a_rejected_week_is_still_reminded_and_counts_as_not_submitted(): void
    {
        $this->log($this->editor);
        TimesheetSubmission::create(['user_id' => $this->editor->id, 'week' => self::WEEK, 'status' => TimesheetSubmission::REJECTED, 'submitted_at' => now()]);
        $this->travelTo('2026-11-20 09:00:00');
        $this->artisan('notifications:send')->assertSuccessful();
        $this->assertSame(1, InboxNotification::where('user_id', $this->editor->id)->where('type', 'timesheet')->count());
    }
}
