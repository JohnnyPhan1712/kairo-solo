<?php

namespace Tests\Feature\Account;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Đợt 26: Settings › Navigation (thứ tự, ẩn/hiện mục sidebar, 2026-11-29: mục ẩn biến mất hẳn, không có More). */
class NavigationSettingsTest extends TestCase
{
    use RefreshDatabase;

    private User $me;

    protected function setUp(): void
    {
        parent::setUp();
        $this->me = User::factory()->create(['timezone' => 'UTC']);
        $this->actingAs($this->me);
    }

    private function nav(array $keys, array $off = []): array
    {
        return ['nav' => array_map(fn ($k) => ['key' => $k, 'on' => ! in_array($k, $off)], $keys)];
    }

    public function test_valid_order_is_saved_and_defaults_apply_otherwise(): void
    {
        $this->assertSame(['inbox', 'my-tasks', 'planner', 'schedule', 'projects', 'timesheets'], array_keys($this->me->navItems()));
        $body = $this->nav(['projects', 'inbox', 'schedule', 'my-tasks', 'planner', 'timesheets'], ['planner']);
        $this->patchJson('/settings/navigation', $body)->assertOk()->assertJson(['ok' => true]);
        $this->assertSame(['projects' => true, 'inbox' => true, 'schedule' => true, 'my-tasks' => true, 'planner' => false, 'timesheets' => true], $this->me->fresh()->navItems());
    }

    public function test_unknown_or_duplicate_keys_are_rejected(): void
    {
        $this->patchJson('/settings/navigation', $this->nav(['inbox', 'my-tasks', 'planner', 'schedule', 'projects', 'nope']))->assertUnprocessable();
        $this->patchJson('/settings/navigation', $this->nav(['inbox', 'inbox', 'planner', 'schedule', 'projects', 'timesheets']))->assertUnprocessable();
        $this->patchJson('/settings/navigation', ['nav' => [['key' => 'inbox', 'on' => 'x']]])->assertUnprocessable();
        $this->assertNull($this->me->fresh()->nav);
    }

    public function test_dialog_part_and_sidebar_follow_the_saved_choice(): void
    {
        $this->get('/settings/navigation?partial=1')->assertOk()->assertSee('Navigation visibility and ordering')->assertDontSee('<html', false);
        $this->get('/settings/navigation')->assertRedirect('/my-tasks?settings=navigation');

        $this->patchJson('/settings/navigation', $this->nav(['schedule', 'projects', 'inbox', 'my-tasks', 'planner', 'timesheets'], ['inbox', 'planner']))->assertOk();
        $html = $this->get('/my-tasks')->assertOk()->getContent();
        preg_match_all('/<li data-nav="([a-z-]+)"\s*(hidden)?/', $html, $m);
        $this->assertSame(['schedule', 'projects', 'inbox', 'my-tasks', 'planner', 'timesheets'], $m[1]); // thứ tự đã lưu
        $this->assertSame(['', '', 'hidden', '', 'hidden', ''], $m[2]); // 2026-11-29 (Q6): mục ẩn biến mất hẳn
        $this->assertStringNotContainsString('data-more', $html);
    }

    public function test_hiding_schedule_hides_its_top_bar_button(): void
    {
        $button = '/x-data="{ on: (true|false) }" x-show="on"/';
        preg_match($button, $this->get('/my-tasks')->assertOk()->getContent(), $m);
        $this->assertSame('true', $m[1]);
        $this->patchJson('/settings/navigation', $this->nav(['inbox', 'my-tasks', 'planner', 'schedule', 'projects', 'timesheets'], ['schedule']))->assertOk();
        preg_match($button, $this->get('/my-tasks')->assertOk()->getContent(), $m);
        $this->assertSame('false', $m[1]);
    }

    public function test_a_hidden_page_still_opens_by_its_address(): void
    {
        $this->patchJson('/settings/navigation', $this->nav(['inbox', 'my-tasks', 'planner', 'schedule', 'projects', 'timesheets'], ['inbox']))->assertOk();
        $this->assertMatchesRegularExpression('/<li data-nav="inbox"\s*hidden/', $this->get('/inbox')->assertOk()->getContent());
    }
}
