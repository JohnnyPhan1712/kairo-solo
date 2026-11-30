<?php

namespace Tests\Feature\Planner;

use App\Models\Task;
use App\Models\User;
use App\Services\AuditService;
use App\Services\ProjectService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Link iCal của lịch kế hoạch (BR09.09, 2026-11-29): khối giờ và planned_on của chính chủ link. */
class PlanFeedTest extends TestCase
{
    use RefreshDatabase;

    private User $me;

    protected function setUp(): void
    {
        parent::setUp();
        $this->me = User::factory()->create(['timezone' => 'Asia/Ho_Chi_Minh']);
    }

    private function task(string $title, array $extra = [], ?User $who = null): Task
    {
        $who ??= $this->me;

        return Task::create(['creator_id' => $who->id, 'assignee_id' => $who->id, 'title' => $title, 'status' => Task::TODO, ...$extra]);
    }

    private function block(Task $task, int $days, ?User $who = null): void
    {
        $task->timeBlocks()->create(['user_id' => ($who ?? $this->me)->id, 'start_at' => now()->addDays($days), 'end_at' => now()->addDays($days)->addHour()]);
    }

    private function link(): string
    {
        $this->actingAs($this->me)->from('/settings/schedule?partial=1')->post('/settings/plan-calendar')->assertRedirect('/settings/schedule?partial=1')->assertSessionHas('status');

        return '/ical/'.$this->me->id.'/'.$this->me->fresh()->calendar_token.'.ics';
    }

    public function test_feed_has_blocks_and_open_planned_tasks_only(): void
    {
        $essay = $this->task('Essay', ['description' => 'secret notes']);
        $this->block($essay, 1);
        $this->block($this->task('Finished', ['status' => Task::DONE, 'completed_at' => now()]), -2);
        $this->task('Read chapter 3', ['planned_on' => now('Asia/Ho_Chi_Minh')->addDays(2)->toDateString()]);
        $this->task('Planned but done', ['status' => Task::DONE, 'completed_at' => now(), 'planned_on' => now()->toDateString()]);
        $this->block($this->task('Too far'), 120);
        $this->task('Only due', ['due_at' => now()->addDay()]);
        $gone = $this->task('Trashed');
        $this->block($gone, 3);
        app(AuditService::class)->batch(fn () => $gone->delete());
        $other = User::factory()->create();
        $this->block($this->task('Not mine', [], $other), 1, $other);

        $ics = $this->get($this->link())->assertOk()->assertHeader('Content-Type', 'text/calendar; charset=utf-8')
            ->assertCookieMissing(config('session.cookie'))->getContent();

        $this->assertStringStartsWith('BEGIN:VCALENDAR', $ics);
        $this->assertStringContainsString("SUMMARY:Essay\r\n", $ics);
        $this->assertStringContainsString('SUMMARY:✓ Finished', $ics);
        $this->assertStringContainsString('DTSTART;VALUE=DATE:'.now('Asia/Ho_Chi_Minh')->addDays(2)->format('Ymd'), $ics);
        $this->assertStringContainsString('UID:block-', $ics);
        $this->assertStringContainsString("?task=$essay->id", $ics);
        foreach (['Planned but done', 'Too far', 'Only due', 'Trashed', 'Not mine', 'secret notes'] as $left) {
            $this->assertStringNotContainsString($left, $ics);
        }
    }

    public function test_blocks_of_a_project_i_left_are_left_out(): void
    {
        $owner = User::factory()->create();
        $project = app(ProjectService::class)->create($owner, 'Team');
        $this->block($this->task('Team work', ['project_id' => $project->id]), 1); // không còn là thành viên

        $this->assertStringNotContainsString('Team work', $this->get($this->link())->getContent());
    }

    public function test_reset_kills_the_old_link_and_bad_links_get_404(): void
    {
        $this->get('/ical/'.$this->me->id.'/'.str_repeat('a', 40).'.ics')->assertNotFound(); // chưa tạo link
        $old = $this->link();
        $this->assertNotSame($this->me->fresh()->calendar_token, DB::table('users')->where('id', $this->me->id)->value('calendar_token')); // mã hóa khi lưu

        $new = $this->link();
        $this->get($old)->assertNotFound();
        $this->get($new)->assertOk();
        $this->get(str_replace('/'.$this->me->id.'/', '/'.User::factory()->create()->id.'/', $new))->assertNotFound(); // token của người khác

        $this->me->forceFill(['is_locked' => true])->save();
        $this->get($new)->assertNotFound();
    }

    public function test_schedule_page_shows_the_link_only_after_it_is_created(): void
    {
        $this->actingAs($this->me)->get('/settings/schedule?partial=1')->assertOk()->assertSee('Create link')->assertDontSee('/ical/');
        $link = $this->link();
        $this->actingAs($this->me->fresh())->get('/settings/schedule?partial=1')->assertSee(url($link))->assertSee('Reset link');
    }
}
