<?php

namespace Tests\Feature\Time;

use App\Models\InboxNotification;
use App\Models\Project;
use App\Models\ProjectMember;
use App\Models\Task;
use App\Models\TimeEntry;
use App\Models\TimesheetSubmission;
use App\Models\User;
use App\Services\ProjectService;
use App\Services\TimesheetService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Người duyệt timesheet do quản trị viên chỉ định (2026-11-30, BR07.05): xem cả tuần, dự án không tham gia chỉ có tên và số giờ. */
class TimesheetReviewerTest extends TestCase
{
    use RefreshDatabase;

    const WEEK = '2026-11-16';

    private User $owner;

    private User $editor;

    private User $boss;

    private User $admin;

    private Project $project;

    private Project $joint;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-11-18 05:00:00');
        [$this->owner, $this->editor, $this->boss, $this->admin] = User::factory()->count(4)->create(['timezone' => 'Asia/Ho_Chi_Minh'])->each->refresh()->all();
        $this->admin->forceFill(['role' => 'admin'])->save();
        $this->editor->update(['time_tracking' => true]);
        $this->project = $this->team('Secret team');
        $this->joint = $this->team('Joint');
        $this->joint->members()->create(['user_id' => $this->boss->id, 'role' => ProjectMember::VIEWER]);
        $this->log($this->project, 'Hidden task', 30, 'Hidden words');
        $this->log($this->joint, 'Shared task', 20, 'Shared words');
        $this->log(null, 'Private task', 10, 'Private words');
        TimeEntry::create(['project_id' => $this->project->id, 'user_id' => $this->editor->id, 'minutes' => 5, 'spent_on' => '2026-11-17', 'general' => true, 'billable' => true]);
    }

    private function team(string $name): Project
    {
        $project = app(ProjectService::class)->create($this->owner, $name);
        $project->update(['time_tracking' => true]);
        $project->members()->create(['user_id' => $this->editor->id, 'role' => ProjectMember::EDITOR]);

        return $project;
    }

    private function log(?Project $project, string $title, int $minutes, string $note): void
    {
        $task = Task::create(['creator_id' => $this->editor->id, 'assignee_id' => $this->editor->id, 'project_id' => $project?->id, 'title' => $title, 'status' => Task::TODO]);
        TimeEntry::create(['task_id' => $task->id, 'project_id' => $project?->id, 'user_id' => $this->editor->id, 'minutes' => $minutes, 'spent_on' => '2026-11-17', 'description' => $note]);
    }

    private function assign(?User $reviewer = null, ?User $of = null): void
    {
        $this->actingAs($this->admin)->put('/admin/users/'.($of ?? $this->editor)->id.'/reviewer', ['reviewer_id' => $reviewer?->id])->assertRedirect()->assertSessionHasNoErrors();
    }

    private function decide(User $as, string $action)
    {
        return $this->actingAs($as)->postJson('/timesheets/'.self::WEEK.'/review', ['user' => $this->editor->id, 'action' => $action]);
    }

    private function card(User $as): ?array
    {
        return collect($this->actingAs($as)->getJson('/timesheets/'.self::WEEK.'/review')->assertOk()->json('people'))->firstWhere('id', $this->editor->id);
    }

    public function test_only_an_admin_assigns_another_active_account(): void
    {
        $url = "/admin/users/{$this->editor->id}/reviewer";
        $this->actingAs($this->owner)->put($url, ['reviewer_id' => $this->owner->id])->assertForbidden();
        $this->boss->forceFill(['is_locked' => true])->save();
        foreach ([$this->editor->id, $this->boss->id, 999999, 'x'] as $bad) {
            $this->actingAs($this->admin)->put($url, ['reviewer_id' => $bad])->assertSessionHasErrors('reviewer_id');
        }
        $this->assertNull($this->editor->fresh()->timesheet_reviewer_id);
        $this->actingAs($this->editor)->patch('/profile', ['name' => 'E', 'email' => $this->editor->email, 'timesheet_reviewer_id' => $this->owner->id]);
        $this->assertNull($this->editor->fresh()->timesheet_reviewer_id);

        $this->assign($this->owner);
        $this->assertDatabaseHas('audit_logs', ['auditable_type' => 'user', 'auditable_id' => $this->editor->id, 'user_id' => $this->admin->id, 'action' => 'updated']);
        $this->get('/admin/users')->assertOk()->assertSee('Timesheet reviewer of '.$this->editor->name.': '.$this->owner->name);
    }

    public function test_the_reviewer_sees_the_whole_week_but_only_hours_where_they_are_not_a_member(): void
    {
        $this->actingAs($this->boss)->getJson('/timesheets/'.self::WEEK.'?user='.$this->editor->id)->assertForbidden();
        $this->get('/inbox')->assertDontSee('href="/timesheets"', false);
        $this->assign($this->boss);
        $this->actingAs($this->boss)->get('/inbox')->assertSee('/timesheets');
        $this->get('/timesheets')->assertOk();

        $res = $this->getJson('/timesheets/'.self::WEEK.'?user='.$this->editor->id)->assertOk();
        foreach (['Hidden task', 'Hidden words', 'Private task', 'Private words', 'General work'] as $secret) {
            $this->assertStringNotContainsString($secret, (string) json_encode(collect($res->json('projects'))->where('name', '!=', 'Joint')), $secret);
        }
        $groups = collect($res->json('projects'))->keyBy('name');
        $this->assertSame(['Joint', 'My tasks', 'Secret team'], $groups->keys()->sort()->values()->all());
        $this->assertSame([true, true, false], [$res->json('full'), $res->json('reviewable'), $res->json('elsewhere')]);
        $secret = $groups['Secret team'];
        $this->assertSame([null, ['hidden'], ['Time on this project']], [$secret['url'], array_column($secret['rows'], 'kind'), array_column($secret['rows'], 'title')]);
        $this->assertSame([30, 5], array_column($secret['rows'][0]['entries'], 'minutes'));
        $this->assertSame([null, null], array_column($secret['rows'][0]['entries'], 'description'));
        $this->assertSame([false, false], array_column($secret['rows'][0]['entries'], 'can_update'));
        $this->assertSame(['Time on personal tasks'], array_column($groups['My tasks']['rows'], 'title'));
        $shared = collect($groups['Joint']['rows'])->firstWhere('kind', 'task'); // dự án mình là thành viên: như thành viên khác
        $this->assertSame(['Shared task', 'Shared words'], [$shared['title'], $shared['entries'][0]['description']]);

        $card = $this->card($this->boss);
        $this->assertSame([true, false, 65], [$card['can_review'], $card['elsewhere'], array_sum(array_map(fn ($p) => array_sum($p['days']), $card['projects']))]);
        $this->assertSame(['Joint' => true, 'My tasks' => false, 'Secret team' => false], collect($card['projects'])->mapWithKeys(fn ($p) => [$p['name'] => (bool) $p['url']])->sortKeys()->all());

        $csv = $this->get('/timesheets/export?scope=reviews&from=2026-11-16&to=2026-11-22')->assertOk()->streamedContent();
        foreach (['Secret team', 'Shared task', 'Shared words', 'My tasks'] as $has) {
            $this->assertStringContainsString($has, $csv);
        }
        foreach (['Hidden', 'Private', 'General work'] as $no) {
            $this->assertStringNotContainsString($no, $csv);
        }
        // quyền ở dự án không đổi
        $this->get("/projects/{$this->project->id}")->assertForbidden();
        $this->getJson('/tasks/'.Task::where('title', 'Hidden task')->value('id'))->assertForbidden();
        $this->patchJson('/time/'.TimeEntry::where('description', 'Hidden words')->value('id'), ['minutes' => 1])->assertForbidden();

        $this->editor->update(['time_tracking' => false]); // tắt Time tracking của My tasks: giờ việc riêng không hiện, như với chính người đó
        $this->assertStringNotContainsString('My tasks', $this->getJson('/timesheets/'.self::WEEK.'?user='.$this->editor->id)->getContent());
    }

    public function test_only_the_assigned_reviewer_decides_and_gets_the_notice(): void
    {
        $this->assign($this->boss);
        $this->actingAs($this->editor)->postJson('/timesheets/'.self::WEEK, ['note' => 'For the boss'])->assertOk();
        $this->assertSame([$this->boss->id], InboxNotification::where('type', 'timesheet_status')->pluck('user_id')->all());

        $this->decide($this->owner, 'approve')->assertForbidden(); // Chủ dự án xem như cũ, không duyệt
        $card = $this->card($this->owner);
        $this->assertSame([false, 'submitted', false], [$card['can_review'], $card['status'], $card['elsewhere']]);
        $this->assertSame(['Joint', 'Secret team'], collect($card['projects'])->pluck('name')->sort()->values()->all());
        $week = $this->getJson('/timesheets/'.self::WEEK.'?user='.$this->editor->id)->assertOk()->json();
        $this->assertSame([false, null, null], [$week['reviewable'], $week['note'], $card['note']]); // ghi chú cho người duyệt
        $this->assertSame('For the boss', $this->card($this->boss)['note']);
        $this->decide($this->admin, 'approve')->assertForbidden();

        $this->decide($this->boss, 'approve')->assertOk();
        $this->assertSame(['approved', $this->boss->id], array_values(TimesheetSubmission::sole()->only(['status', 'reviewed_by'])));
        $this->decide($this->boss, 'recall')->assertOk();

        // đổi người lúc In review: người mới duyệt, người cũ thôi xem
        $other = User::factory()->create();
        $this->assign($other);
        $this->decide($this->boss, 'approve')->assertForbidden();
        $this->getJson('/timesheets/'.self::WEEK.'?user='.$this->editor->id)->assertForbidden();
        $this->assertNull($this->card($this->boss));
        $this->decide($other, 'reject')->assertOk();
        $this->decide($other, 'submit')->assertOk();

        // người duyệt bị khóa: quay về Chủ dự án; mở lại thì lại là người đó
        $other->forceFill(['is_locked' => true])->save();
        $this->decide($this->owner, 'approve')->assertOk();
        $this->assertContains($this->owner->id, app(TimesheetService::class)->reviewers($this->editor, self::WEEK));
        $other->forceFill(['is_locked' => false])->save();
        $this->decide($this->owner, 'recall')->assertForbidden();

        $this->assign(null);
        $this->decide($this->owner, 'recall')->assertOk();
    }

    public function test_an_owner_with_a_reviewer_no_longer_approves_their_own_week(): void
    {
        $self = fn (string $action) => $this->actingAs($this->owner)->postJson('/timesheets/'.self::WEEK.'/review', ['user' => $this->owner->id, 'action' => $action]);
        $self('submit')->assertOk();
        $this->assign($this->boss, $this->owner);
        $self('approve')->assertForbidden();
        $me = collect($this->getJson('/timesheets/'.self::WEEK.'/review')->json('people'))->firstWhere('me', true);
        $this->assertFalse($me['can_review']);
    }
}
