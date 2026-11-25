<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\ProjectMember;
use App\Models\User;
use App\Services\ProjectService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

/** Nút + Create trên thanh trên: mục Message và Invite ẩn khi không có dự án phù hợp (Đợt 7). */
class CreateMenuTest extends TestCase
{
    use RefreshDatabase;

    private function project(User $owner, string $name, ?User $member = null, string $role = ProjectMember::EDITOR): Project
    {
        $project = app(ProjectService::class)->create($owner, $name);
        $member && $project->members()->create(['user_id' => $member->id, 'role' => $role]);

        return $project;
    }

    private function page(User $u): TestResponse
    {
        return $this->actingAs($u)->get('/projects')->assertOk()->assertSee('aria-label="Create"', false);
    }

    public function test_user_without_projects_sees_create_but_not_message_or_invite(): void
    {
        $this->page(User::factory()->create())
            ->assertSee('openTask()', false)->assertSee('calendar-sources?add=1', false)
            ->assertDontSee('openMessage()', false)->assertDontSee("openPick('invite')", false);
    }

    public function test_viewer_and_archived_projects_do_not_count(): void
    {
        [$me, $boss] = User::factory()->count(2)->create()->all();
        $this->project($boss, 'Read only', $me, ProjectMember::VIEWER);
        $old = $this->project($me, 'Old');
        $old->update(['archived_at' => now()]);

        $this->page($me)->assertDontSee('openMessage()', false)->assertDontSee("openPick('invite')", false);
    }

    public function test_editor_sees_message_but_not_invite(): void
    {
        [$me, $boss] = User::factory()->count(2)->create()->all();
        $this->project($boss, 'Team', $me);

        $this->page($me)->assertSee('openMessage()', false)->assertDontSee("openPick('invite')", false);
    }

    public function test_owner_sees_invite_and_choices_list_assignable_members_only(): void
    {
        [$me, $editor, $viewer] = User::factory()->count(3)->create()->all();
        $p = $this->project($me, 'Mine', $editor);
        $p->members()->create(['user_id' => $viewer->id, 'role' => ProjectMember::VIEWER]);

        $this->page($me)->assertSee('openMessage()', false)->assertSee("openPick('invite')", false);

        $choices = app(ProjectService::class)->createChoices($me);
        $this->assertSame(['owner'], array_column($choices, 'role'));
        $this->assertEqualsCanonicalizing([$me->id, $editor->id], array_column($choices[0]['people'], 'id'));
    }
}
