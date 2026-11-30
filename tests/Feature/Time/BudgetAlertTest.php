<?php

namespace Tests\Feature\Time;

use App\Models\InboxNotification;
use App\Models\Project;
use App\Models\ProjectBudget;
use App\Models\ProjectMember;
use App\Models\ProjectRate;
use App\Models\Task;
use App\Models\TimeEntry;
use App\Models\User;
use App\Services\BudgetService;
use App\Services\InboxService;
use App\Services\ProjectService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Cảnh báo budget ở Inbox của Chủ dự án (C9, BR07.04). */
class BudgetAlertTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private User $editor;

    private Project $project;

    private Task $task;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-11-18 05:00:00');
        [$this->owner, $this->editor] = User::factory()->count(2)->create()->all();
        $this->project = app(ProjectService::class)->create($this->owner, 'Team');
        $this->project->members()->create(['user_id' => $this->editor->id, 'role' => ProjectMember::EDITOR]);
        $this->project->update(['time_tracking' => true]);
        $this->task = Task::create(['creator_id' => $this->owner->id, 'project_id' => $this->project->id, 'title' => 'T', 'status' => Task::TODO]);
        ProjectBudget::create(['project_id' => $this->project->id, 'enabled' => true, 'amount' => 1000]);
        ProjectRate::create(['project_id' => $this->project->id, 'user_id' => $this->editor->id, 'rate' => 100]);
    }

    private function log(int $hours): void
    {
        TimeEntry::create(['task_id' => $this->task->id, 'project_id' => $this->project->id, 'user_id' => $this->editor->id, 'minutes' => $hours * 60, 'spent_on' => '2026-11-0'.random_int(1, 9)]);
    }

    /** Chạy như bộ lập lịch, trả các mức đã báo cho Chủ dự án. */
    private function alerted(): array
    {
        $this->artisan('notifications:send')->assertSuccessful();

        return InboxNotification::where('type', 'budget')->where('user_id', $this->owner->id)->orderBy('id')->get()->map(fn ($n) => $n->data['percent'])->all();
    }

    public function test_each_level_is_announced_once_to_owners_only(): void
    {
        $this->log(7);
        $this->assertSame([], $this->alerted());
        $this->log(1); // 800 = đúng 80%
        $this->assertSame([80], $this->alerted());
        $this->assertSame([80], $this->alerted());
        $this->log(2); // 1000 = đúng 100%
        $this->assertSame([80, 100], $this->alerted());
        $this->log(5);
        $this->assertSame([80, 100], $this->alerted());
        $this->assertSame(0, InboxNotification::where('type', 'budget')->where('user_id', $this->editor->id)->count());

        $row = app(InboxService::class)->feed($this->owner)[0];
        $this->assertSame(['Team', "/projects/{$this->project->id}?view=dashboard", 'The cost of logged time reached 100% of the budget'], [$row['title'], $row['url'], $row['text']]);
    }

    public function test_jumping_past_both_levels_announces_only_the_last(): void
    {
        $this->log(12);
        $this->assertSame([100], $this->alerted());
    }

    public function test_a_new_budget_or_level_starts_again_other_changes_do_not(): void
    {
        $this->log(9);
        $this->assertSame([80], $this->alerted());
        $put = fn (array $data) => $this->actingAs($this->owner)->putJson("/projects/{$this->project->id}/budget", $data)->assertOk();
        $put(['rates' => [$this->editor->id => 95], 'amount' => 1000, 'alert_percent' => 80, 'currency' => 'USD']);
        $this->assertSame([80], $this->alerted());
        $put(['alert_percent' => 85]);
        $this->assertSame([80, 85], $this->alerted());
        $put(['amount' => 2000]);
        $this->assertSame([80, 85], $this->alerted());
        $put(['amount' => 800]);
        $this->assertSame([80, 85, 100], $this->alerted());
    }

    public function test_a_time_budget_is_announced_on_its_own_hours_and_switching_starts_again(): void
    {
        $this->log(9); // 900 = 90% của budget tiền
        $this->assertSame([80], $this->alerted());
        $put = fn (array $data) => $this->actingAs($this->owner)->putJson("/projects/{$this->project->id}/budget", $data)->assertOk();
        $put(['minutes' => 1200]); // số của kiểu không dùng: không tính lại
        $this->assertSame([80], $this->alerted());
        $put(['kind' => 'time']); // 540 phút = 45%
        $this->assertSame([80], $this->alerted());
        $this->log(7); // 960 = đúng 80%
        $this->assertSame([80, 80], $this->alerted());
        $this->assertSame('Logged time reached 80% of the budget', app(InboxService::class)->feed($this->owner)[0]['text']);
        $this->log(4);
        $this->assertSame([80, 80, 100], $this->alerted());
        $put(['minutes' => null]);
        $this->assertSame([80, 80, 100], $this->alerted());
        $put(['kind' => 'cost']);
        $this->assertSame([80, 80, 100, 100], $this->alerted());
    }

    public function test_only_included_time_counts_towards_the_alert(): void
    {
        $this->actingAs($this->owner)->putJson("/projects/{$this->project->id}/budget", ['entries' => 'billable'])->assertOk();
        $this->log(12);
        $this->assertSame([], $this->alerted());
        TimeEntry::query()->update(['billable' => true]);
        $this->assertSame([100], $this->alerted());
        $this->putJson("/projects/{$this->project->id}/budget", ['entries' => 'all'])->assertOk(); // đổi giờ được tính: báo lại từ đầu
        $this->assertSame([100, 100], $this->alerted());
    }

    public function test_nothing_is_announced_while_it_is_off_archived_deleted_or_without_an_amount(): void
    {
        $this->log(12);
        $budget = ProjectBudget::find($this->project->id);
        foreach ([fn () => $this->project->update(['time_tracking' => false]), fn () => $this->project->update(['time_tracking' => true, 'archived_at' => now()]),
            fn () => $this->project->update(['archived_at' => null]) && $budget->update(['enabled' => false]), fn () => $budget->update(['enabled' => true, 'amount' => null]),
            fn () => $budget->update(['amount' => 1000]) && app(ProjectService::class)->delete($this->project)] as $state) {
            $state();
            $this->assertSame([], $this->alerted());
        }
    }

    public function test_pause_does_not_lose_it_and_a_locked_owner_gets_nothing(): void
    {
        $this->owner->update(['notify_paused_until' => now()->addDay()]);
        $this->log(9);
        $this->assertSame([80], $this->alerted());
        $this->owner->forceFill(['is_locked' => true])->save();
        $this->log(3);
        $this->assertSame([80], $this->alerted());
        $this->owner->forceFill(['is_locked' => false])->save(); // mở khóa: mức chưa ai nhận thì báo tiếp
        $this->assertSame([80, 100], $this->alerted());
    }

    public function test_two_runs_at_once_do_not_announce_twice(): void
    {
        $this->log(9);
        // lần chạy kia giành trước ngay sau khi lần này đọc
        $service = app(BudgetService::class);
        $done = false;
        ProjectBudget::retrieved(function () use (&$done, $service) {
            if (! $done) {
                $done = true;
                $service->alerts();
            }
        });
        $service->alerts();
        $this->assertSame(1, InboxNotification::where('type', 'budget')->count());
    }

    public function test_someone_who_is_no_longer_owner_stops_seeing_the_line(): void
    {
        $this->log(9);
        $this->alerted();
        $this->assertCount(1, app(InboxService::class)->feed($this->owner));
        $this->actingAs($this->owner)->getJson('/inbox/peek')->assertJson(['count' => 1, 'last' => ['title' => 'Team']]);
        $this->project->members()->where('user_id', $this->owner->id)->update(['role' => ProjectMember::EDITOR]);
        $this->assertSame([], app(InboxService::class)->feed($this->owner));
        $this->getJson('/inbox/peek')->assertJson(['count' => 0, 'last' => null]);
    }
}
