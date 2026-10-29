<?php

namespace Tests\Feature\Account;

use App\Models\ProjectInvitation;
use App\Models\Task;
use App\Models\TimeBlock;
use App\Models\User;
use App\Services\MembershipService;
use App\Services\ProjectService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

/** Hướng dẫn lần đầu: UC36 (BR17, BR40), UC39 5a. */
class OnboardingTest extends TestCase
{
    use RefreshDatabase;

    private User $me;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(Carbon::parse('2026-11-02 10:05', 'UTC')); // thứ Hai
        $this->me = User::factory()->create(['onboarded_at' => null, 'timezone' => 'UTC']);
        $this->actingAs($this->me);
    }

    public function test_new_people_land_on_the_guide_until_they_finish_or_skip(): void
    {
        $this->get('/schedule')->assertRedirect(route('onboarding'));
        $this->get('/onboarding')->assertOk()->assertViewHas('done', []);

        $this->postJson('/onboarding', ['step' => 'finish', 'next' => '//evil.example'])->assertJson(['redirect' => '/schedule']);
        $first = $this->me->fresh()->onboarded_at;
        $this->assertNotNull($first);
        $this->get('/schedule')->assertOk();

        // 1c: mở lại từ menu, xong lần nữa không đổi onboarded_at; bước 1 tính là xong (BR40)
        $this->travel(1)->day();
        $this->get('/onboarding')->assertViewHas('done', [1]);
        $this->postJson('/onboarding', ['step' => 'finish', 'next' => '/projects'])->assertJson(['redirect' => '/projects']);
        $this->assertTrue($first->eq($this->me->fresh()->onboarded_at));
    }

    public function test_step_one_saves_one_range_for_the_chosen_days(): void
    {
        $this->postJson('/onboarding', ['step' => 'hours', 'days' => [1, 3], 'start' => '09:00', 'end' => '12:00'])->assertNoContent();
        $this->assertEqualsCanonicalizing([1, 3], $this->me->workingHours()->pluck('weekday')->all());
        $this->postJson('/onboarding', ['step' => 'hours', 'days' => [], 'start' => '09:00', 'end' => '12:00'])->assertJsonValidationErrors('days');
        $this->postJson('/onboarding', ['step' => 'hours', 'days' => [1], 'start' => '12:00', 'end' => '09:00'])->assertJsonValidationErrors('end');
    }

    public function test_step_three_puts_a_task_in_the_first_free_hour(): void
    {
        // Giờ làm mặc định thứ Hai–thứ Sáu 08:00–17:00; 10:15–11:00 đã có khối nên ô trống đầu tiên là 11:00 (BR17)
        $busy = Task::create(['creator_id' => $this->me->id, 'assignee_id' => $this->me->id, 'title' => 'Busy', 'status' => Task::TODO]);
        $busy->timeBlocks()->create(['user_id' => $this->me->id, 'start_at' => '2026-11-02 10:15', 'end_at' => '2026-11-02 11:00']);

        // 4b: chưa có việc thì tạo việc todo từ tên vừa gõ
        $this->postJson('/onboarding', ['step' => 'place', 'title' => 'Revise for the midterm'])->assertOk()
            ->assertJson(['title' => 'Revise for the midterm', 'when' => 'Mon Nov 2, 11:00 to 12:00']);
        $this->assertSame(Task::TODO, Task::where('title', 'Revise for the midterm')->value('status'));

        $this->postJson('/onboarding', ['step' => 'place', 'task_id' => $busy->id])->assertJson(['when' => 'Mon Nov 2, 12:00 to 13:00']);

        // Không còn ô trống trong 14 ngày: báo, không lưu gì
        $this->me->workingHours()->delete();
        $this->postJson('/onboarding', ['step' => 'place', 'task_id' => $busy->id])->assertJsonValidationErrors('slot');
        $this->assertSame(3, TimeBlock::count());
    }

    public function test_a_newcomer_joining_from_an_invite_link_gets_the_guide_then_the_project(): void
    {
        $project = app(ProjectService::class)->create($owner = User::factory()->create(), 'Team');
        $link = app(MembershipService::class)->link($project, $owner, 'editor', 'on');

        $this->post("/invitations/$link->token")->assertRedirect(route('onboarding', ['next' => "/projects/$project->id"], absolute: false));
        $this->assertNotNull($project->roleOf($this->me));
    }
}
