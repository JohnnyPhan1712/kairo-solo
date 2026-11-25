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

    public function test_deleted_hidden_archived_shown_subtask_and_my_tasks_labels(): void
    {
        $project = $this->project($this->me, 'Old term');
        $gone = $this->task('Lynx deleted', ['project_id' => $project->id]);
        app(AuditService::class)->batch(fn () => $gone->delete());
        $project->update(['archived_at' => now()]);
        $kept = $this->task('Lynx archived', ['project_id' => $project->id, 'status' => Task::DONE]);
        $parent = $this->task('Parent job');
        $sub = $this->task('Lynx sub', ['parent_id' => $parent->id]);
        $mine = $this->task('Lynx mine');
        $dead = $this->project($this->me, 'Lynx dead project');
        app(AuditService::class)->batch(fn () => $dead->delete());

        $found = $this->search('lynx');
        $this->assertSame(['Lynx archived', 'Lynx mine', 'Lynx sub'], $this->titles('lynx'));
        $by = collect($found['tasks'])->keyBy('title');
        $this->assertSame([true, true, 'Old term'], [$by['Lynx archived']['archived'], $by['Lynx archived']['done'], $by['Lynx archived']['place']]);
        $this->assertSame(['Parent job', route('my-tasks', ['task' => $parent->id])], [$by['Lynx sub']['parent'], $by['Lynx sub']['url']]);
        $this->assertSame(['My tasks', route('my-tasks', ['task' => $mine->id])], [$by['Lynx mine']['place'], $by['Lynx mine']['url']]);
        $this->assertSame([], $found['projects']);
        $this->assertSame(['id' => $project->id, 'name' => 'Old term', 'archived' => true, 'route' => $project->id % 6 + 1, 'url' => route('projects.show', $project)], $this->search('old')['projects'][0]);
    }

    public function test_blank_keyword_is_empty_one_letter_searches_long_keyword_is_rejected_and_each_group_stops_at_twenty(): void
    {
        $this->task('Ox one');
        $this->assertSame(['Ox one'], $this->titles('o'));
        $this->assertSame(['tasks' => [], 'projects' => [], 'people' => []], $this->search('   '));

        $this->actingAs($this->me)->getJson('/search?q='.str_repeat('a', 101))->assertUnprocessable()->assertJsonValidationErrors('q');
        $this->getJson('/search?q='.str_repeat('a', 100))->assertOk();

        foreach (range(1, 25) as $i) {
            $this->task("Heron $i");
            $this->project($this->me, "Heron project $i");
        }
        $found = $this->search('heron');
        $this->assertSame([20, 20], [count($found['tasks']), count($found['projects'])]);
    }

    public function test_task_rows_carry_assignee_due_and_project_route(): void
    {
        $project = $this->project($this->me, 'Route proj', $this->other);
        $this->task('Gecko dated', ['project_id' => $project->id, 'assignee_id' => $this->other->id, 'due_at' => '2026-11-20 23:59:59']);
        $this->task('Gecko plain');

        $by = collect($this->search('gecko')['tasks'])->keyBy('title');
        $this->assertSame([$this->other->name, (int) ($project->color ?: $project->id % 6 + 1)], [$by['Gecko dated']['assignee'], $by['Gecko dated']['route']]);
        $this->assertNotNull($by['Gecko dated']['due']);
        $this->assertStringStartsWith('2026-11-2', $by['Gecko dated']['due']);
        $this->assertSame([$this->me->name, null, null], [$by['Gecko plain']['assignee'], $by['Gecko plain']['due'], $by['Gecko plain']['route']]);
    }

    public function test_people_are_limited_to_myself_and_project_mates(): void
    {
        $mate = User::factory()->create(['name' => 'Ibis Mate']);
        $stranger = User::factory()->create(['name' => 'Ibis Stranger']);
        $this->me->update(['name' => 'Ibis Me']);
        $this->project($this->me, 'Shared', $mate);
        $this->project($stranger, 'Elsewhere');

        $names = fn (array $r) => collect($r['people'])->pluck('name')->sort()->values()->all();
        $this->assertSame(['Ibis Mate', 'Ibis Me'], $names($this->search('ibis')));
        $this->assertSame([$mate->id, 'Ibis Mate', $mate->email], array_values($this->search($mate->email)['people'][0]));
    }

    public function test_assignee_returns_only_their_tasks_in_my_projects_and_type_filters(): void
    {
        $shared = $this->project($this->me, 'Shared', $this->other);
        $hidden = $this->project($this->other, 'Hidden');
        $this->task('Mine in shared', ['project_id' => $shared->id, 'assignee_id' => $this->other->id]);
        $this->task('Theirs in hidden', ['project_id' => $hidden->id, 'creator_id' => $this->other->id, 'assignee_id' => $this->other->id]);
        $this->task('Theirs personal', ['creator_id' => $this->other->id, 'assignee_id' => $this->other->id]);
        $this->task('Other person task', ['project_id' => $shared->id]);

        $r = $this->actingAs($this->me)->getJson('/search?assignee='.$this->other->id)->assertOk()->json();
        $this->assertSame(['Mine in shared'], collect($r['tasks'])->pluck('title')->all());
        $this->assertSame([[], []], [$r['projects'], $r['people']]);

        $this->task('Moth task');
        $this->project($this->me, 'Moth project');
        $only = fn (string $type) => collect($this->actingAs($this->me)->getJson('/search?q=moth&type='.$type)->assertOk()->json())->map(fn ($v) => count($v))->all();
        $this->assertSame(['tasks' => 1, 'projects' => 0, 'people' => 0], $only('tasks'));
        $this->assertSame(['tasks' => 0, 'projects' => 1, 'people' => 0], $only('projects'));
        $this->getJson('/search?q=moth&type=bogus')->assertUnprocessable();
    }

    public function test_type_without_keyword_lists_that_whole_type(): void
    {
        $this->project($this->me, 'Zeta live');
        $this->project($this->me, 'Alpha old')->update(['archived_at' => now()]);
        $this->project($this->other, 'Not mine');
        $this->task('Open mine');
        $this->task('Done mine', ['status' => Task::DONE]);
        $this->task('Created for them', ['assignee_id' => $this->other->id]);

        $list = fn (string $type) => $this->actingAs($this->me)->getJson('/search?type='.$type)->assertOk()->json();
        // Dự án lưu trữ xuống cuối; việc: chỉ việc chưa xong giao cho mình
        $this->assertSame(['Zeta live', 'Alpha old'], collect($list('projects')['projects'])->pluck('name')->all());
        $this->assertSame(['Open mine'], collect($list('tasks')['tasks'])->pluck('title')->all());
        $this->assertSame([$this->me->id], collect($list('people')['people'])->pluck('id')->all());
    }

    public function test_guests_are_refused(): void
    {
        $this->getJson('/search?q=anything')->assertUnauthorized();
    }
}
