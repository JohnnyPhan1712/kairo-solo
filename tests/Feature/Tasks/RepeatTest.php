<?php

namespace Tests\Feature\Tasks;

use App\Models\Task;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Đợt 9: giờ bắt đầu lưu ở máy chủ, việc lặp lại kiểu Asana (BR02.06 sửa). */
class RepeatTest extends TestCase
{
    use RefreshDatabase;

    private User $me;

    protected function setUp(): void
    {
        parent::setUp();
        $this->me = User::factory()->create(['timezone' => 'Asia/Ho_Chi_Minh']);
        $this->actingAs($this->me);
    }

    private function task(array $attrs): array
    {
        return $this->postJson('/tasks', $attrs + ['title' => 'Weekly report'])->assertCreated()->json();
    }

    public function test_start_time_is_saved_and_dropped_with_the_start_date(): void
    {
        $t = $this->task(['due' => '2026-11-20T17:00', 'start_date' => '2026-11-18T09:30']);
        $this->assertSame('2026-11-18T09:30', $t['start']);
        $this->patchJson("/tasks/{$t['id']}", ['start_date' => '2026-11-18'])->assertJson(['start' => '2026-11-18']);
        $this->patchJson("/tasks/{$t['id']}", ['start_date' => '2026-11-17T08:00'])->assertJson(['start' => '2026-11-17T08:00']);
        $this->patchJson("/tasks/{$t['id']}", ['due' => null])->assertJson(['start' => '', 'due' => '']);
        $this->assertNull(Task::find($t['id'])->start_time);
    }

    public function test_repeat_needs_a_due_date_and_works_on_subtasks(): void
    {
        $t = $this->task([]);
        $this->patchJson("/tasks/{$t['id']}", ['repeat' => 'weekly:5'])->assertJsonValidationErrors('repeat');
        foreach (['hourly', 'weekly', 'weekly:7', 'periodic:0', 'weekdays'] as $bad) {
            $this->patchJson("/tasks/{$t['id']}", ['due' => '2026-11-20', 'repeat' => $bad])->assertJsonValidationErrors('repeat');
        }
        $this->patchJson("/tasks/{$t['id']}", ['due' => '2026-11-20', 'repeat' => 'weekly:0,1,2,3,4,5,6'])->assertJson(['repeat' => 'weekly:0,1,2,3,4,5,6']);
        $this->patchJson("/tasks/{$t['id']}", ['due' => null])->assertJson(['repeat' => '']); // bỏ hạn thì bỏ lặp

        $sub = $this->postJson('/tasks', ['title' => 'Sub', 'parent_id' => $t['id'], 'due' => '2026-11-20'])->assertCreated()->json();
        // việc con lặp được như việc thường: xong thì có việc con mới cùng việc cha, hạn dời
        $this->patchJson("/tasks/{$sub['id']}", ['repeat' => 'daily'])->assertJson(['repeat' => 'daily']);
        $next = $this->patchJson("/tasks/{$sub['id']}/status", ['action' => 'complete'])->assertOk()->json('next');
        $this->assertSame([$t['id'], '2026-11-21', 'todo', 'daily'], [$next['parent_id'], $next['due'], $next['status'], $next['repeat']]);
    }

    public function test_completing_a_repeating_task_creates_the_next_one(): void
    {
        $t = $this->task(['due' => '2026-11-20T17:00', 'start_date' => '2026-11-18T09:00', 'repeat' => 'weekly:5']);
        $this->postJson('/tasks', ['title' => 'Step', 'parent_id' => $t['id']])->assertCreated();

        $res = $this->patchJson("/tasks/{$t['id']}/status", ['action' => 'complete'])->assertOk();

        $this->assertSame('2026-11-27T17:00', $res->json('next.due')); // giao diện thêm ngay lần kế tiếp
        $done = Task::find($t['id']);
        $this->assertSame([Task::DONE, null], [$done->status, $done->repeat]); // việc đã xong thôi lặp
        $next = Task::whereNull('parent_id')->latest('id')->first();
        $this->assertNotSame($done->id, $next->id);
        $this->getJson("/tasks/{$next->id}")->assertJson([
            'title' => 'Weekly report', 'status' => 'todo', 'due' => '2026-11-27T17:00', 'start' => '2026-11-25T09:00', 'repeat' => 'weekly:5',
            'assignee' => ['id' => $this->me->id],
        ]);
        $this->assertSame(1, $next->subtasks()->count());
    }

    public function test_repeat_kinds_move_the_due_date(): void
    {
        // 2026-11-20 là thứ Sáu; hạn cả ngày giữ là cả ngày. weekly:1,3 = thứ Hai, thứ Tư; periodic tính từ ngày xong
        $this->travelTo(Carbon::parse('2026-11-22 10:00', 'Asia/Ho_Chi_Minh'));
        foreach (['daily' => '2026-11-21', 'weekly:1,3' => '2026-11-23', 'weekly:5' => '2026-11-27', 'monthly' => '2026-12-20', 'yearly' => '2027-11-20', 'periodic:3' => '2026-11-25'] as $kind => $due) {
            $t = $this->task(['due' => '2026-11-20', 'repeat' => $kind]);
            $this->patchJson("/tasks/{$t['id']}/status", ['action' => 'complete'])->assertOk();
            $this->assertSame($due, Task::where('repeat', $kind)->sole()->due_at->tz('Asia/Ho_Chi_Minh')->toDateString(), $kind);
            $this->assertSame('59', Task::where('repeat', $kind)->sole()->due_at->format('s'), $kind);
        }
    }

    public function test_schedule_embed_renders_without_the_app_frame(): void
    {
        $this->get('/schedule?view=day&embed=1')->assertOk()->assertSee('data-planner', false)->assertDontSee('aria-label="Primary"', false);
        $this->get('/my-tasks')->assertOk()->assertSee('id="day-panel"', false);
        $this->get('/schedule')->assertOk()->assertSee('id="day-panel"', false); // có cả ở trang Schedule (phủ lên)
    }
}
