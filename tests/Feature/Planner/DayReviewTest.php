<?php

namespace Tests\Feature\Planner;

use App\Models\Task;
use App\Models\User;
use App\Services\DayReviewService;
use App\Services\ProjectService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/** Đợt 22: popup bắt đầu ngày, một lần mỗi ngày; Today, Missed, Due soon (3 ngày, chưa kế hoạch), Inbox. */
class DayReviewTest extends TestCase
{
    use RefreshDatabase;

    public function test_groups_and_once_a_day(): void
    {
        Carbon::setTestNow(Carbon::parse('2026-11-16 09:00', 'Asia/Ho_Chi_Minh')->utc());
        $me = User::factory()->create(['timezone' => 'Asia/Ho_Chi_Minh']);
        $other = User::factory()->create();
        $project = app(ProjectService::class)->create($other, 'Team');
        $project->members()->create(['user_id' => $me->id, 'role' => 'editor']);
        $make = fn (string $title, array $a = []) => Task::create($a + ['creator_id' => $me->id, 'assignee_id' => $me->id, 'title' => $title, 'status' => Task::TODO]);
        $at = fn (string $s) => Carbon::parse($s, 'Asia/Ho_Chi_Minh')->utc();

        $make('Due today', ['due_at' => $at('2026-11-16 23:59:59')]);
        $make('Planned today', ['planned_on' => '2026-11-16']);
        $missed = $make('Missed');
        $missed->timeBlocks()->create(['user_id' => $me->id, 'start_at' => $at('2026-11-14 08:00'), 'end_at' => $at('2026-11-14 09:00')]);
        $make('Soon', ['due_at' => $at('2026-11-18 23:59:59')]);
        $make('Soon but planned', ['due_at' => $at('2026-11-18 23:59:59'), 'planned_on' => '2026-11-17']);
        $make('Too far', ['due_at' => $at('2026-11-20 23:59:59')]);
        $make('Overdue', ['due_at' => $at('2026-11-10 23:59:59')]);
        $make('Done', ['due_at' => $at('2026-11-16 12:00'), 'status' => Task::DONE]);
        Task::create(['project_id' => $project->id, 'creator_id' => $other->id, 'assignee_id' => $me->id, 'title' => 'Assigned to me', 'status' => Task::PENDING]);

        $data = app(DayReviewService::class)->claim($me);
        $titles = fn (string $k) => array_column($data['groups'][$k], 'title');
        $this->assertEqualsCanonicalizing(['Due today', 'Planned today'], $titles('today'));
        $this->assertSame(['Missed'], $titles('missed'));
        $this->assertSame(['Soon'], $titles('soon'));
        $this->assertSame(['Assigned to me'], $titles('inbox'));
        $this->assertSame('accept', $data['groups']['inbox'][0]['action']);
        $this->assertSame(['2026-11-16', '2026-11-17'], [$data['today'], $data['tomorrow']]);

        // đã hiện hôm nay: trang sau không có popup; sang ngày mới thì có lại
        $this->assertNull(app(DayReviewService::class)->claim($me->fresh()));
        $this->actingAs($me->fresh())->get('/inbox')->assertOk()->assertDontSee('dayReview(', false);
        Carbon::setTestNow(Carbon::parse('2026-11-17 08:00', 'Asia/Ho_Chi_Minh')->utc());
        $this->actingAs($me->fresh())->get('/inbox')->assertOk()->assertSee('dayReview(', false);
        $this->actingAs($me->fresh())->get('/inbox')->assertDontSee('dayReview(', false);
    }

    public function test_nothing_to_show_means_no_popup(): void
    {
        $me = User::factory()->create();
        $this->actingAs($me)->get('/inbox')->assertOk()->assertDontSee('dayReview(', false);
    }

    /** Công tắc day_review (Settings › Notifications): tắt thì claim trả null và không đổi day_review_on; tắt từ popup qua route Settings. */
    public function test_switch_off_means_no_popup_and_popup_can_turn_it_off(): void
    {
        $me = User::factory()->create(['day_review' => false]);
        Task::create(['creator_id' => $me->id, 'assignee_id' => $me->id, 'title' => 'Planned today', 'status' => Task::TODO, 'planned_on' => now()->tz($me->timezone)->toDateString()]);
        $this->assertNull(app(DayReviewService::class)->claim($me));
        $this->assertNull($me->fresh()->day_review_on);
        $this->actingAs($me)->get('/inbox')->assertOk()->assertDontSee('dayReview(', false);

        // bật lại ở Settings thì popup hiện
        $this->patchJson('/settings/notifications', ['day_review' => true])->assertOk();
        $this->assertTrue($me->fresh()->day_review);
        $this->get('/inbox')->assertOk()->assertSee('dayReview(', false)->assertSee("Don't show this again", false);

        // nút "Don't show this again" gọi cùng route, chỉ gửi day_review
        $this->patchJson('/settings/notifications', ['day_review' => false])->assertOk();
        $this->assertFalse($me->fresh()->day_review);
        $this->patchJson('/settings/notifications', ['day_review' => 'maybe'])->assertJsonValidationErrors('day_review');
    }
}
