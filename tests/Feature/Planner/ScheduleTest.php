<?php

namespace Tests\Feature\Planner;

use App\Models\CalendarSource;
use App\Models\Project;
use App\Models\Task;
use App\Models\TimeBlock;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Schedule và khối giờ: UC06.01–UC06.03 (BR06.02–BR06.04, BR06.05). */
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
        $essay->timeBlocks()->create(['user_id' => $this->me->id, 'start_at' => now()->addHour(), 'end_at' => now()->addHours(2)]);
        $source = CalendarSource::create(['user_id' => $this->me->id, 'name' => 'Timetable', 'url' => 'https://x.test/a.ics']);
        $source->events()->create(['uid' => 'u1', 'title' => 'Lecture', 'start_at' => now()->addDay(), 'end_at' => now()->addDay()->addHours(2)]);
        // NFR07: chỉ nạp sự kiện trong khung ngày như khối giờ (30 ngày trước, 90 ngày sau)
        $source->events()->create(['uid' => 'u2', 'title' => 'Old lecture', 'start_at' => now()->subDays(60), 'end_at' => now()->subDays(60)->addHour()]);
        $source->events()->create(['uid' => 'u3', 'title' => 'Far lecture', 'start_at' => now()->addDays(120), 'end_at' => null]);

        $view = $this->get('/schedule?view=week')->assertOk()->assertSee('data-planner', false)->viewData('cfg');
        $this->assertSame(['Essay'], collect($this->get('/schedule')->viewData('waiting'))->pluck('title')->all()); // FR27
        $this->assertSame('week', $view['view']);
        $kinds = collect($view['events'])->map(fn ($e) => [$e['extendedProps']['kind'], $e['title']])->all();
        $this->assertEqualsCanonicalizing([['block', 'Essay'], ['busy', 'Lecture']], $kinds);
    }

    /** Khối giờ và việc chờ tô theo màu dự án đã chọn, kể cả màu 7–16 (bảng 16 màu như Asana). */
    public function test_blocks_and_waiting_tasks_use_the_project_color(): void
    {
        $task = $this->task(['project_id' => Project::create(['name' => 'Blue one', 'color' => 12])->id]);
        $task->timeBlocks()->create(['user_id' => $this->me->id, 'start_at' => now()->addHour(), 'end_at' => now()->addHours(2)]);

        $this->assertSame([12], collect($this->get('/schedule')->viewData('waiting'))->pluck('route')->all());
        $this->assertSame(12, collect($this->get('/schedule')->viewData('cfg')['events'])->first()['extendedProps']['route']);
        $this->getJson('/time-blocks?from='.now()->subDay()->toDateString().'&to='.now()->addDays(2)->toDateString())->assertJsonPath('0.extendedProps.route', 12);
    }

    /**
     * Phần F (2026-11-05): hạn kiểu Moodle (DTEND = DTSTART hoặc không có DTEND) nằm ở hàng Due kèm giờ, không thành khối 1 giờ,
     * không nới lưới tới 00:00, không làm khối giờ báo chồng lấn; sự kiện có độ dài gửi kèm địa điểm, tên môn, link an toàn.
     */
    public function test_calendar_deadlines_go_to_the_due_row_with_their_details(): void
    {
        $this->me->update(['timezone' => 'Asia/Ho_Chi_Minh']);
        $source = CalendarSource::create(['user_id' => $this->me->id, 'name' => 'UIT Courses', 'url' => 'https://x.test/a.ics']);
        $midnight = now('Asia/Ho_Chi_Minh')->addDays(2)->startOfDay()->utc();
        $source->events()->create(['uid' => 'sap', 'title' => 'SAP is due', 'start_at' => $midnight, 'end_at' => $midnight, 'categories' => 'IS254.Q12']);
        $source->events()->create(['uid' => 'data', 'title' => 'Dataset is due', 'start_at' => $midnight, 'end_at' => null]);
        $lab = now('Asia/Ho_Chi_Minh')->addDays(3)->setTime(9, 0)->utc();
        $source->events()->create(['uid' => 'lab', 'title' => 'Lab', 'start_at' => $lab, 'end_at' => $lab->copy()->addHours(2),
            'location' => 'Room B1.10', 'categories' => 'IS207', 'url' => 'javascript:alert(1)']);

        $events = collect($this->get('/schedule?view=week')->assertOk()->viewData('cfg')['events'])->keyBy('title');
        foreach (['SAP is due', 'Dataset is due'] as $title) {
            $this->assertSame([true, $midnight->copy()->tz('Asia/Ho_Chi_Minh')->toDateString(), null, '00:00'],
                [$events[$title]['allDay'], $events[$title]['start'], $events[$title]['end'], $events[$title]['extendedProps']['at']]);
        }
        $this->assertSame('IS254.Q12', $events['SAP is due']['extendedProps']['course']);
        $this->assertSame([false, null, 'Room B1.10', 'IS207', null], [$events['Lab']['allDay'], $events['Lab']['extendedProps']['at'],
            $events['Lab']['extendedProps']['location'], $events['Lab']['extendedProps']['course'], $events['Lab']['extendedProps']['url']]);
        $this->me->update(['lunch_from' => '12:00', 'lunch_to' => '13:00']);
        $this->assertSame(['12:00', '13:00'], $this->get('/schedule')->viewData('cfg')['lunch']); // BR01.07: dải cả tuần
        $this->assertSame([true, false, false], [$events['SAP is due']['extendedProps']['point'], $events['Lab']['extendedProps']['point'], $events['Lab']['extendedProps']['hidden']]);

        // Sự kiện ẩn vẫn gửi xuống (client lọc) nhưng không còn là giờ bận
        $source->events()->where('uid', 'lab')->update(['hidden_at' => now()]);
        $this->assertTrue(collect($this->get('/schedule')->viewData('cfg')['events'])->firstWhere('title', 'Lab')['extendedProps']['hidden']);
        $study = $this->task(['title' => 'Study']);
        $this->block($study, $lab->toIso8601String(), $lab->copy()->addHour()->toIso8601String())->assertCreated()->assertJsonMissingPath('warnings.0');

        // Khối giờ phủ lúc 00:00 không báo chồng với một mốc hạn
        $essay = $this->task(['due_at' => now()->addDays(5)]);
        $this->me->update(['timezone' => 'UTC']);
        $this->block($essay, $midnight->copy()->subMinutes(30)->toIso8601String(), $midnight->copy()->addMinutes(30)->toIso8601String())
            ->assertCreated()->assertJsonMissingPath('warnings.0');
    }

    public function test_only_open_non_milestone_tasks_get_blocks_and_warnings_do_not_block(): void
    {
        $essay = $this->task(['due_at' => now()->addHours(3)]);
        $start = now()->addHours(2)->startOfHour();

        // BR06.04 (2026-11-07): kết thúc sau hạn bị chặn; việc đã quá hạn vẫn xếp được, kèm late; BR06.03: chồng khối chỉ cảnh báo
        $this->block($essay, $start->toIso8601String(), $start->copy()->addHours(2)->toIso8601String())->assertJsonValidationErrors('end');
        $this->block($essay, $start->toIso8601String(), $start->copy()->addHour()->toIso8601String())->assertCreated()->assertJsonMissingPath('warnings.0');
        $late = $this->task(['title' => 'Late', 'due_at' => now()->subHour()]);
        $this->block($late, $start->toIso8601String(), $start->copy()->addHours(2)->toIso8601String())->assertCreated()->assertJsonPath('warnings', ['overlap', 'late']);

        $this->block($essay, $start->toIso8601String(), $start->toIso8601String())->assertJsonValidationErrors('end'); // BR06.02
        foreach ([['is_milestone' => true], ['status' => Task::DONE], ['assignee_id' => null]] as $attrs) { // BR06.02: chỉ việc mình phụ trách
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
        $left = TimeBlock::sole(); // BR06.05: khối chưa bắt đầu bị xóa, khối đang chạy cắt về bây giờ (làm tròn 15 phút)
        $this->assertTrue($left->end_at->lte(now()->addMinutes(15)));
    }
}
