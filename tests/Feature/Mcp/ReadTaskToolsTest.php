<?php

namespace Tests\Feature\Mcp;

use App\Models\ProjectMember;
use App\Models\Task;

/** Bước 3: get_me, list_projects, get_my_tasks, get_project_tasks, search_tasks. */
class ReadTaskToolsTest extends McpTestCase
{
    private function titles($response, string $key = 'tasks'): array
    {
        return collect($this->data($response, $key))->pluck('title')->sort()->values()->all();
    }

    public function test_get_me_tells_who_and_which_timezone(): void
    {
        $this->mcp('get_me')->assertOk()
            ->assertStructuredContentPath('user.id', $this->me->id)
            ->assertStructuredContentPath('user.timezone', $this->me->timezone);
    }

    public function test_list_projects_only_shows_my_memberships(): void
    {
        $this->project($this->me, 'Mine');
        $this->project($this->other, 'Joined', $this->me, ProjectMember::VIEWER);
        $this->project($this->other, 'Secret');

        $names = collect($this->data($this->mcp('list_projects'), 'projects'))->pluck('name')->sort()->values()->all();
        $this->assertSame(['Joined', 'Mine'], $names);
    }

    public function test_get_my_tasks_hides_done_unless_asked(): void
    {
        $this->task('Open');
        $this->task('Finished', ['status' => Task::DONE, 'completed_at' => now()]);
        $this->task('Someone else', ['creator_id' => $this->other->id, 'assignee_id' => $this->other->id]);

        $this->assertSame(['Open'], $this->titles($this->mcp('get_my_tasks')));
        $this->assertSame(['Finished', 'Open'], $this->titles($this->mcp('get_my_tasks', ['include_completed' => true])));
    }

    public function test_list_is_capped_and_flags_truncation(): void
    {
        foreach (range(1, 4) as $i) {
            $this->task("T$i");
        }
        $this->mcp('get_my_tasks', ['limit' => 3])->assertOk()
            ->assertStructuredContentCount(3, 'tasks')->assertStructuredContentPath('truncated', true);
        $this->mcp('get_my_tasks', ['limit' => 101])->assertHasErrors();
    }

    public function test_get_project_tasks_needs_membership_and_lists_members(): void
    {
        $project = $this->project($this->other, 'Team', $this->me, ProjectMember::VIEWER);
        $this->task('Top', ['project_id' => $project->id, 'creator_id' => $this->other->id, 'assignee_id' => null]);
        $parent = $this->task('Parent', ['project_id' => $project->id, 'creator_id' => $this->other->id, 'assignee_id' => null]);
        $this->task('Child', ['project_id' => $project->id, 'parent_id' => $parent->id, 'creator_id' => $this->other->id, 'assignee_id' => null]);

        $res = $this->mcp('get_project_tasks', ['project_id' => $project->id]);
        $this->assertSame(['Parent', 'Top'], $this->titles($res));
        $this->assertEqualsCanonicalizing([$this->me->id, $this->other->id], collect($this->data($res, 'members'))->pluck('id')->all());

        $secret = $this->project($this->other, 'Secret');
        $this->mcp('get_project_tasks', ['project_id' => $secret->id])->assertHasErrors(['Project not found.']);
    }

    public function test_search_tasks_respects_visibility_and_escapes_wildcards(): void
    {
        $joined = $this->project($this->other, 'Joined', $this->me, ProjectMember::VIEWER);
        $this->task('Report draft', ['project_id' => $joined->id, 'creator_id' => $this->other->id, 'assignee_id' => $this->other->id]);
        $this->task('Report private', ['creator_id' => $this->other->id, 'assignee_id' => $this->other->id]);
        $this->task('Report outsider', ['project_id' => $this->project($this->other, 'Secret')->id, 'creator_id' => $this->other->id, 'assignee_id' => $this->other->id]);
        $this->task('Report mine');
        $this->task('100% done');
        $this->task('100 items');

        $this->assertSame(['Report draft', 'Report mine'], $this->titles($this->mcp('search_tasks', ['query' => 'report'])));
        $this->assertSame(['Report draft'], $this->titles($this->mcp('search_tasks', ['query' => 'report', 'project_id' => $joined->id])));
        $this->assertSame(['Report mine'], $this->titles($this->mcp('search_tasks', ['query' => 'report', 'assigned_to_me' => true])));
        $this->assertSame(['100% done'], $this->titles($this->mcp('search_tasks', ['query' => '100%'])));
    }
}
