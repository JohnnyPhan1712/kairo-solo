<?php

namespace Tests\Feature;

use App\Models\Project;
use App\Models\ProjectMember;
use App\Models\Task;
use App\Models\User;
use App\Services\AuditService;
use App\Services\ProjectService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Ô tìm kiếm trên thanh trên: GET /search?q= (việc và dự án mình thấy được). */
class SearchTest extends TestCase
{
    use RefreshDatabase;

    private User $me;
    private User $other;

    protected function setUp(): void
    {
        parent::setUp();
        [$this->me, $this->other] = User::factory()->count(2)->create()->all();
    }

    private function project(User $owner, string $name, ?User $member = null, string $role = ProjectMember::EDITOR): Project
    {
        $project = app(ProjectService::class)->create($owner, $name);
        if ($member) {
            $project->members()->create(['user_id' => $member->id, 'role' => $role]);
        }

        return $project;
    }

    private function task(string $title, array $attrs = []): Task
    {
        return Task::create($attrs + ['title' => $title, 'status' => Task::TODO, 'creator_id' => $this->me->id, 'assignee_id' => $this->me->id]);
    }

    private function search(string $q): array
    {
        return $this->actingAs($this->me)->getJson('/search?'.http_build_query(['q' => $q]))->assertOk()->json();
    }

    private function titles(string $q): array
    {
        return collect($this->search($q)['tasks'])->pluck('title')->sort()->values()->all();
    }

    public function test_project_tasks_show_for_every_role_but_never_for_non_members(): void
    {
        foreach ([ProjectMember::OWNER, ProjectMember::EDITOR, ProjectMember::VIEWER] as $role) {
            $project = $role === ProjectMember::OWNER ? $this->project($this->me, "Proj $role") : $this->project($this->other, "Proj $role", $this->me, $role);
            $this->task("Zebra $role", ['project_id' => $project->id, 'creator_id' => $this->other->id, 'assignee_id' => $this->other->id]);
        }
        $secret = $this->project($this->other, 'Secret proj');
        $this->task('Zebra secret', ['project_id' => $secret->id, 'creator_id' => $this->other->id, 'assignee_id' => $this->other->id]);

        $found = $this->search('zebra');
        $this->assertSame(['Zebra editor', 'Zebra owner', 'Zebra viewer'], $this->titles('zebra'));
        $this->assertSame([], collect($found['projects'])->pluck('name')->intersect(['Secret proj'])->all());
        $this->assertSame(['Proj editor', 'Proj owner', 'Proj viewer'], collect($this->search('proj')['projects'])->pluck('name')->sort()->values()->all());

        $project = Project::where('name', 'Proj viewer')->first();
        $hit = collect($found['tasks'])->firstWhere('title', 'Zebra viewer');
        $this->assertSame([$project->name, false, false], [$hit['place'], $hit['done'], $hit['archived']]);
        $this->assertSame(route('projects.show', ['project' => $project->id, 'task' => $hit['id']]), $hit['url']);
    }

    public function test_personal_tasks_belong_to_their_owner_alone(): void
    {
        $this->task('Quokka mine');
        $this->task('Quokka theirs', ['creator_id' => $this->other->id, 'assignee_id' => $this->other->id]);
        // Chủ việc cá nhân là người phụ trách (Task::auditOwnerId, TaskPolicy::view), không phải người tạo
        $this->task('Quokka created by me, theirs now', ['assignee_id' => $this->other->id]);
        $this->task('Quokka given to me', ['creator_id' => $this->other->id]);

        $this->assertSame(['Quokka given to me', 'Quokka mine'], $this->titles('quokka'));
        $hit = collect($this->search('quokka')['tasks'])->firstWhere('title', 'Quokka mine');
        $this->assertSame(['My tasks', route('my-tasks', ['task' => $hit['id']])], [$hit['place'], $hit['url']]);
    }

    public function test_like_wildcards_in_the_keyword_match_literally(): void
    {
        $this->task('Finish 100% of it');
        $this->task('Finish 1000 of it');
        $this->task('snake_case name');
        $this->task('snakeXcase name');
        $this->task('back\\slash name');
        $this->task('backslash name');

        $this->assertSame(['Finish 100% of it'], $this->titles('100%'));
        $this->assertSame(['snake_case name'], $this->titles('snake_case'));
        $this->assertSame(['back\\slash name'], $this->titles('back\\slash'));
        $this->assertSame([], $this->titles('%%'));
        $this->assertSame([], $this->titles('__'));
    }

    public function test_deleted_hidden_archived_shown_subtask_and_inbox_labels(): void
    {
        $project = $this->project($this->me, 'Old term');
        $gone = $this->task('Lynx deleted', ['project_id' => $project->id]);
        app(AuditService::class)->batch(fn () => $gone->delete());
        $project->update(['archived_at' => now()]);
        $kept = $this->task('Lynx archived', ['project_id' => $project->id, 'status' => Task::DONE]);
        $parent = $this->task('Parent job');
        $sub = $this->task('Lynx sub', ['parent_id' => $parent->id]);
        $inbox = $this->task('Lynx inbox', ['status' => Task::INBOX]);
        $dead = $this->project($this->me, 'Lynx dead project');
        app(AuditService::class)->batch(fn () => $dead->delete());

        $found = $this->search('lynx');
        $this->assertSame(['Lynx archived', 'Lynx inbox', 'Lynx sub'], $this->titles('lynx'));
        $by = collect($found['tasks'])->keyBy('title');
        $this->assertSame([true, true, 'Old term'], [$by['Lynx archived']['archived'], $by['Lynx archived']['done'], $by['Lynx archived']['place']]);
        $this->assertSame(['Parent job', route('my-tasks', ['task' => $parent->id])], [$by['Lynx sub']['parent'], $by['Lynx sub']['url']]);
        $this->assertSame(['Inbox', route('inbox')], [$by['Lynx inbox']['place'], $by['Lynx inbox']['url']]);
        $this->assertSame([], $found['projects']);
        $this->assertSame(['id' => $project->id, 'name' => 'Old term', 'archived' => true, 'url' => route('projects.show', $project)], $this->search('old')['projects'][0]);
    }

    public function test_short_keyword_is_empty_long_keyword_is_rejected_and_each_group_stops_at_eight(): void
    {
        $this->task('Ox one');
        $this->assertSame(['tasks' => [], 'projects' => []], $this->search('o'));
        $this->assertSame(['tasks' => [], 'projects' => []], $this->search('   '));

        $this->actingAs($this->me)->getJson('/search?q='.str_repeat('a', 101))->assertUnprocessable()->assertJsonValidationErrors('q');
        $this->getJson('/search?q='.str_repeat('a', 100))->assertOk();

        foreach (range(1, 10) as $i) {
            $this->task("Heron $i");
            $this->project($this->me, "Heron project $i");
        }
        $found = $this->search('heron');
        $this->assertSame([8, 8], [count($found['tasks']), count($found['projects'])]);
    }

    public function test_guests_are_refused(): void
    {
        $this->getJson('/search?q=anything')->assertUnauthorized();
    }
}
