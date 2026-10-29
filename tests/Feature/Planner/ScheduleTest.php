<?php

namespace Tests\Feature\Planner;

use App\Models\CalendarSource;
use App\Models\Task;
use App\Models\TimeBlock;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Schedule và khối giờ: UC22–UC24 (BR17–BR19, BR22). */
class ScheduleTest extends TestCase
{
    use RefreshDatabase;

    private User $me;

    protected function setUp(): void
    {
        parent::setUp();
        $this->me = User::factory()->create(['timezone' => 'UTC']);
        $this->actingAs($this->me);
    }

    private function task(array $attrs = []): Task
    {
        return Task::create($attrs + ['creator_id' => $this->me->id, 'assignee_id' => $this->me->id, 'title' => 'Essay', 'status' => Task::TODO]);
    }

    private function block(Task $task, string $start, string $end)
    {
        return $this->postJson('/time-blocks', ['task_id' => $task->id, 'start' => $start, 'end' => $end]);
    }

    public function test_schedule_shows_waiting_tasks_blocks_and_busy_events(): void
    {
        $essay = $this->task(['due_at' => now()->addDays(2)]);
        $this->task(['title' => 'Demo day', 'is_milestone' => true]);
        $this->task(['title' => 'Done one', 'status' => Task::DONE]);
        $this->task(['title' => 'From Moodle', 'status' => Task::INBOX]);
        $essay->timeBlocks()->create(['user_id' => $this->me->id, 'start_at' => now()->addHour(), 'end_at' => now()->addHours(2)]);
        $source = CalendarSource::create(['user_id' => $this->me->id, 'name' => 'Timetable', 'url' => 'https://x.test/a.ics']);
        $source->events()->create(['uid' => 'u1', 'title' => 'Lecture', 'start_at' => now()->addDay(), 'end_at' => now()->addDay()->addHours(2)]);

        $view = $this->get('/schedule?view=week')->assertOk()->assertSee('data-planner', false)->viewData('cfg');
        $this->assertSame(['Essay'], collect($this->get('/schedule')->viewData('waiting'))->pluck('title')->all()); // FR24
        $this->assertSame('week', $view['view']);
        $kinds = collect($view['events'])->map(fn ($e) => [$e['extendedProps']['kind'], $e['title']])->all();
        $this->assertEqualsCanonicalizing([['block', 'Essay'], ['busy', 'Lecture']], $kinds);
    }

    public function test_only_open_non_milestone_tasks_get_blocks_and_warnings_do_not_block(): void
    {
        $essay = $this->task(['due_at' => now()->addHours(3)]);
        $start = now()->addHours(2)->startOfHour();

        // BR19: kết thúc sau hạn vẫn lưu, kèm cảnh báo; BR18: chồng khối khác cũng vậy
        $this->block($essay, $start->toIso8601String(), $start->copy()->addHours(2)->toIso8601String())->assertCreated()->assertJson(['warnings' => ['late']]);
        $this->block($essay, $start->toIso8601String(), $start->copy()->addHour()->toIso8601String())->assertCreated()->assertJsonPath('warnings.0', 'overlap');

        $this->block($essay, $start->toIso8601String(), $start->toIso8601String())->assertJsonValidationErrors('end'); // BR17
        foreach ([['is_milestone' => true], ['status' => Task::DONE], ['status' => Task::INBOX]] as $attrs) {
            $this->block($this->task($attrs), $start->toIso8601String(), $start->copy()->addHour()->toIso8601String())->assertJsonValidationErrors('task_id');
        }
        $theirs = Task::create(['creator_id' => ($other = User::factory()->create())->id, 'assignee_id' => $other->id, 'title' => 'X', 'status' => Task::TODO]);
        $this->block($theirs, $start->toIso8601String(), $start->copy()->addHour()->toIso8601String())->assertForbidden();
    }

    public function test_owner_moves_and_deletes_blocks_with_undo(): void
    {
        $id = $this->block($this->task(), now()->addHour()->toIso8601String(), now()->addHours(2)->toIso8601String())->json('id');
        $later = now()->addDay()->startOfHour();
        $this->patchJson("/time-blocks/$id", ['start' => $later->toIso8601String(), 'end' => $later->copy()->addMinutes(90)->toIso8601String()])->assertOk();
        $this->assertSame(90, (int) TimeBlock::find($id)->start_at->diffInMinutes(TimeBlock::find($id)->end_at));
        $this->patchJson("/time-blocks/$id", ['start' => $later->toIso8601String(), 'end' => $later->copy()->subHour()->toIso8601String()])->assertJsonValidationErrors('end');

        $this->actingAs(User::factory()->create())->deleteJson("/time-blocks/$id")->assertForbidden();
        $batch = $this->actingAs($this->me)->deleteJson("/time-blocks/$id")->assertOk()->json('batch_id');
        $this->assertSame(0, TimeBlock::count());
        $this->postJson("/undo/$batch")->assertOk();
        $this->assertSame(1, TimeBlock::count());
        $this->getJson('/time-blocks?from='.now()->toDateString().'&to='.now()->addDays(3)->toDateString())->assertJsonCount(1);
    }

    public function test_completing_a_task_gives_back_its_planned_time(): void
    {
        $task = $this->task();
        $this->block($task, now()->subMinutes(30)->toIso8601String(), now()->addMinutes(90)->toIso8601String());
        $this->block($task, now()->addDay()->toIso8601String(), now()->addDay()->addHour()->toIso8601String());

        $this->patchJson("/tasks/$task->id/status", ['action' => 'complete'])->assertOk();
        $left = TimeBlock::sole(); // BR22: khối chưa bắt đầu bị xóa, khối đang chạy cắt về bây giờ (làm tròn 15 phút)
        $this->assertTrue($left->end_at->lte(now()->addMinutes(15)));
    }
}
