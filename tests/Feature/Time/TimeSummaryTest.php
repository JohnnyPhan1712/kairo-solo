<?php

namespace Tests\Feature\Time;

use App\Models\Project;
use App\Models\ProjectMember;
use App\Models\Task;
use App\Models\TimeEntry;
use App\Models\User;
use App\Services\ProjectService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Khối Time của Dashboard: UC08.01 (BR08.01, BR07.01). */
class TimeSummaryTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private User $editor;

    private User $viewer;

    private Project $project;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-11-18 05:00:00'); // thứ Tư 12:00 ở Việt Nam
        [$this->owner, $this->editor, $this->viewer] = User::factory()->count(3)->create(['timezone' => 'Asia/Ho_Chi_Minh'])->all();
        $this->project = app(ProjectService::class)->create($this->owner, 'Team');
        $this->project->members()->create(['user_id' => $this->editor->id, 'role' => ProjectMember::EDITOR]);
        $this->project->members()->create(['user_id' => $this->viewer->id, 'role' => ProjectMember::VIEWER]);
        $this->project->update(['time_tracking' => true]);
    }

    private function task(array $a = []): Task
    {
        return Task::create($a + ['creator_id' => $this->owner->id, 'project_id' => $this->project->id, 'title' => 'T', 'status' => Task::TODO]);
    }

    private function log(?Task $task, User $user, int $minutes, string $day, ?Project $project = null): void
    {
        TimeEntry::create(['task_id' => $task?->id, 'project_id' => ($project ?? $this->project)->id, 'user_id' => $user->id, 'minutes' => $minutes, 'spent_on' => $day]);
    }

    /** id → [actual, estimated] */
    private function people(array $json): array
    {
        return collect($json['people'])->mapWithKeys(fn ($p) => [$p['id'] ?? 0 => [$p['actual'], $p['estimated']]])->all();
    }

    public function test_hours_and_estimates_per_member_and_week(): void
    {
        $gone = User::factory()->create(); // đã rời dự án
        $a = $this->task(['assignee_id' => $this->editor->id, 'estimate_minutes' => 120]);
        $this->task(['assignee_id' => $this->editor->id, 'estimate_minutes' => 30, 'parent_id' => $a->id, 'status' => Task::DONE]); // việc con, đã xong vẫn tính
        $this->task(['estimate_minutes' => 60]); // chưa giao
        $this->task(['assignee_id' => $this->editor->id, 'estimate_minutes' => 15, 'is_milestone' => true]); // milestone cũng tính
        $trashed = $this->task(['assignee_id' => $this->editor->id, 'estimate_minutes' => 500]);
        $moved = $this->task();

        $this->log($a, $this->editor, 60, '2026-11-18');
        $this->log($a, $this->owner, 30, '2026-11-16'); // thứ Hai tuần này
        $this->log($a, $this->editor, 15, '2026-11-15'); // Chủ nhật tuần trước
        $this->log(null, $gone, 45, '2026-10-30');
        $this->log($trashed, $this->editor, 10, '2026-11-01');
        $this->log($moved, $this->editor, 5, '2026-11-02');
        $other = app(ProjectService::class)->create($this->owner, 'Other');
        $moved->update(['project_id' => $other->id]);
        $this->log($moved, $this->owner, 600, '2026-11-18', $other); // dự án khác không lẫn vào
        $this->actingAs($this->owner)->deleteJson("/tasks/$trashed->id")->assertOk();

        $url = "/projects/{$this->project->id}/time";
        $all = $this->actingAs($this->viewer)->getJson($url)->assertOk()->json();
        $this->assertEquals([$this->editor->id => [90, 165], $this->owner->id => [30, 0], $gone->id => [45, 0], 0 => [0, 60]], $this->people($all));
        $this->assertSame([165, 225, 60], [$all['actual'], $all['estimated'], $all['elsewhere']]);
        $this->assertSame([true], collect($all['people'])->where('former', true)->pluck('former')->values()->all());
        $this->assertCount(8, $all['weeks']);
        $this->assertSame([['day' => '2026-11-09', 'minutes' => 15], ['day' => '2026-11-16', 'minutes' => 90]], array_slice($all['weeks'], -2));
        $this->assertSame(array_sum(array_column($all['weeks'], 'minutes')), 165);
        $this->assertStringNotContainsString('rate', json_encode($all));

        // Kỳ: Estimate không có ngày nên không có
        $this->assertEquals([$this->editor->id => [60, null], $this->owner->id => [30, null]], $this->people($this->getJson("$url?period=week")->json()));
        $this->assertEquals([$this->editor->id => [90, null], $this->owner->id => [30, null]], $this->people($this->getJson("$url?period=month")->json()));
        $this->getJson("$url?period=year")->assertJsonValidationErrors('period');
    }

    public function test_only_members_see_the_hours_and_only_while_time_tracking_is_on(): void
    {
        $url = "/projects/{$this->project->id}/time";
        $this->actingAs(User::factory()->create())->getJson($url)->assertForbidden();
        $this->project->update(['time_tracking' => false]);
        $this->actingAs($this->owner)->getJson($url)->assertForbidden();
        $this->project->update(['time_tracking' => true, 'archived_at' => now()]);
        $this->actingAs($this->viewer)->getJson($url)->assertOk();
    }

    public function test_my_hours_per_day_count_my_own_time_in_projects_with_time_tracking(): void
    {
        $off = app(ProjectService::class)->create($this->owner, 'Off');
        $this->log($this->task(), $this->owner, 30, '2026-11-18');
        $this->log($this->task(), $this->owner, 30, '2026-11-18');
        $this->log($this->task(), $this->owner, 20, '2026-11-05'); // ngày đầu của 14 ngày
        $this->log($this->task(), $this->owner, 20, '2026-11-04');
        $this->log($this->task(), $this->editor, 99, '2026-11-18');
        $this->log($this->task(['project_id' => $off->id]), $this->owner, 99, '2026-11-18', $off);

        $days = $this->actingAs($this->owner)->getJson('/time/daily')->assertOk()->json();
        $this->assertCount(14, $days);
        $this->assertSame([['day' => '2026-11-05', 'minutes' => 20], ['day' => '2026-11-18', 'minutes' => 60]], [$days[0], $days[13]]);
        $this->assertSame(80, array_sum(array_column($days, 'minutes')));
    }
}
