<?php

namespace Tests\Feature\Time;

use App\Models\InboxNotification;
use App\Models\Project;
use App\Models\ProjectMember;
use App\Models\Task;
use App\Models\TimeEntry;
use App\Models\Timer;
use App\Models\User;
use App\Services\AuditService;
use App\Services\ProjectService;
use App\Services\TimerService;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Đồng hồ ghi giờ: UC07.02 (BR07.02). */
class TimerTest extends TestCase
{
    use RefreshDatabase;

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
        $this->project = app(ProjectService::class)->create($this->owner, 'Team');
        $this->project->update(['time_tracking' => true]);
        $this->project->members()->create(['user_id' => $this->editor->id, 'role' => ProjectMember::EDITOR]);
        $this->project->members()->create(['user_id' => $this->viewer->id, 'role' => ProjectMember::VIEWER]);
        $this->task = $this->makeTask('Write');
    }

    private function makeTask(string $title): Task
    {
        return Task::create(['creator_id' => $this->owner->id, 'project_id' => $this->project->id, 'title' => $title, 'status' => Task::TODO]);
    }

    private function start(?Task $task = null, ?User $as = null)
    {
        return $this->actingAs($as ?? $this->editor)->postJson('/tasks/'.($task ?? $this->task)->id.'/timer');
    }

    /** @return array<string, int> ngày => phút */
    private function logged(): array
    {
        return TimeEntry::orderBy('spent_on')->get()->mapWithKeys(fn ($e) => [$e->spent_on->toDateString() => $e->minutes])->all();
    }

    public function test_start_then_stop_logs_the_time_for_the_task(): void
    {
        $this->start()->assertOk()->assertJson(['timer' => ['task' => $this->task->id, 'title' => 'Write', 'url' => "/projects/{$this->project->id}?task={$this->task->id}"], 'stopped' => null]);
        $this->travel(17)->minutes();
        $this->getJson('/timer')->assertOk()->assertJson(['timer' => ['task' => $this->task->id, 'started_at' => '2026-11-18T05:00:00+00:00']]);
        $this->get('/my-tasks')->assertOk();
        $this->deleteJson('/timer')->assertOk()->assertExactJson(['timer' => null, 'stopped' => ['task' => $this->task->id, 'minutes' => 17, 'note' => null, 'actual' => 17]]);
        $this->assertSame(['2026-11-18' => 17], $this->logged());
        $this->deleteJson('/timer')->assertOk()->assertExactJson(['timer' => null, 'stopped' => null]);
        $this->assertSame(0, Timer::count());
    }

    public function test_starting_another_task_saves_the_first_and_the_same_task_keeps_running(): void
    {
        $other = $this->makeTask('Read');
        $this->start();
        $this->travel(5)->minutes();
        $this->start()->assertJson(['timer' => ['started_at' => '2026-11-18T05:00:00+00:00'], 'stopped' => null]);
        $this->start($other)->assertJson(['timer' => ['task' => $other->id], 'stopped' => ['task' => $this->task->id, 'minutes' => 5]]);
        $this->deleteJson('/timer?task='.$this->task->id)->assertJson(['timer' => ['task' => $other->id], 'stopped' => null]); // tab cũ không dừng nhầm
        $this->start($this->task, $this->owner)->assertOk(); // người khác có đồng hồ riêng
        $this->assertSame(2, Timer::count());
    }

    public function test_less_than_a_minute_is_not_saved(): void
    {
        $this->start();
        $this->travel(59)->seconds();
        $this->deleteJson('/timer')->assertJson(['stopped' => ['minutes' => 0, 'note' => null]]);
        $this->assertSame([], $this->logged());
    }

    public function test_only_people_who_can_log_time_can_start(): void
    {
        $this->start(null, $this->viewer)->assertForbidden();
        $this->start(null, User::factory()->create())->assertForbidden();
        $this->project->update(['time_tracking' => false]);
        $this->start()->assertForbidden();
        $this->assertSame(0, Timer::count());
    }

    public function test_time_is_split_at_local_midnight(): void
    {
        $this->travelTo('2026-11-18 16:30:30'); // 23:30:30 ở Việt Nam
        $this->start();
        $this->travelTo('2026-11-18 18:00:10'); // 01:00:10
        $this->deleteJson('/timer')->assertJson(['stopped' => ['minutes' => 89]]);
        $this->assertSame(['2026-11-18' => 29, '2026-11-19' => 60], $this->logged());
    }

    public function test_split(): void
    {
        $at = fn (string $t) => CarbonImmutable::parse($t, 'Asia/Ho_Chi_Minh');
        $this->assertSame([], TimerService::split($at('2026-11-18 10:00:00'), $at('2026-11-18 10:00:59')));
        $this->assertSame(['2026-11-19' => 1], TimerService::split($at('2026-11-18 23:59:30'), $at('2026-11-19 00:00:40')));
        $this->assertSame(['2026-11-18' => 1, '2026-11-19' => 1440, '2026-11-20' => 1], TimerService::split($at('2026-11-18 23:59:00'), $at('2026-11-20 00:01:00')));
    }

    public function test_a_forgotten_timer_stops_after_12_hours_and_tells_the_person(): void
    {
        $this->start();
        $this->travel(11)->hours();
        $this->artisan('notifications:send');
        $this->assertSame(1, Timer::count());
        $this->travel(3)->hours(); // bộ lập lịch chạy trễ vẫn chỉ lưu 12 giờ (12:00 tới 24:00)
        $this->artisan('notifications:send');
        $this->assertSame(0, Timer::count());
        $this->assertSame(['2026-11-18' => 720], $this->logged());
        $this->assertSame([[$this->editor->id, $this->task->id]], InboxNotification::where('type', 'timer')->get()->map(fn ($n) => [$n->user_id, $n->task_id])->all());
        $this->actingAs($this->editor)->get('/inbox')->assertOk()->assertSee('Your timer stopped after 12 hours');
    }

    public function test_a_day_never_passes_24_hours(): void
    {
        TimeEntry::create(['task_id' => $this->task->id, 'project_id' => $this->project->id, 'user_id' => $this->editor->id, 'minutes' => 1430, 'spent_on' => '2026-11-18']);
        $this->start();
        $this->travel(30)->minutes();
        $res = $this->deleteJson('/timer')->assertOk()->assertJson(['stopped' => ['minutes' => 10]]);
        $this->assertStringContainsString('24 hours', $res->json('stopped.note'));
    }

    public function test_submitting_the_week_stops_the_timer_first_and_locks_it(): void
    {
        $this->start();
        $this->travel(20)->minutes();
        $this->postJson('/timesheets/2026-11-09')->assertOk(); // tuần khác: không đụng tới
        $this->assertSame(1, Timer::count());
        $this->postJson('/timesheets/2026-11-16')->assertOk();
        $this->assertSame(0, Timer::count());
        $this->assertSame(['2026-11-18' => 20], $this->logged());
        $this->start()->assertUnprocessable();
        $this->deleteJson('/timesheets/2026-11-16');
        $this->start()->assertOk();
    }

    public function test_time_is_dropped_with_a_note_when_the_person_can_no_longer_log(): void
    {
        $this->start();
        $this->travel(10)->minutes();
        $this->project->members()->where('user_id', $this->editor->id)->delete();
        $this->getJson('/timer')->assertJson(['timer' => ['title' => 'Timer', 'url' => null]]);
        $res = $this->deleteJson('/timer')->assertJson(['timer' => null, 'stopped' => ['minutes' => 0, 'actual' => 0]]);
        $this->assertStringContainsString('not saved', $res->json('stopped.note'));
        $this->assertSame([], $this->logged());
    }

    public function test_a_deleted_task_still_keeps_the_time_counted(): void
    {
        $this->start();
        $this->travel(10)->minutes();
        app(AuditService::class)->batch(fn () => $this->task->delete());
        $this->deleteJson('/timer')->assertJson(['stopped' => ['minutes' => 10]]);
        $this->assertSame(['2026-11-18' => 10], $this->logged());
    }

    public function test_turning_off_my_tasks_time_tracking_saves_the_running_timer_first(): void
    {
        $this->editor->update(['time_tracking' => true]);
        $mine = Task::create(['creator_id' => $this->editor->id, 'assignee_id' => $this->editor->id, 'title' => 'Read', 'status' => Task::TODO]);
        $this->start($mine)->assertSuccessful();
        $this->travel(10)->minutes();
        $this->patchJson('/settings/display', ['time_tracking' => false])->assertOk();
        $this->assertNull(Timer::find($this->editor->id));
        $this->assertSame(['2026-11-18' => 10], $this->logged());
        $this->assertNull(TimeEntry::first()->project_id);
    }
}
