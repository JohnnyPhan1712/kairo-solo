<?php

namespace Tests\Feature\Projects;

use App\Models\Project;
use App\Models\ProjectMember;
use App\Models\Task;
use App\Models\User;
use App\Models\View;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Dự án: UC03.01, UC03.02 (BR03.01, BR03.05, BR03.04). */
class ProjectTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private User $editor;

    private Project $project;

    protected function setUp(): void
    {
        parent::setUp();
        [$this->owner, $this->editor] = User::factory()->count(2)->create()->all();
        $this->project = $this->courseProject($this->owner, 'Team');
        $this->project->members()->create(['user_id' => $this->editor->id, 'role' => ProjectMember::EDITOR]);
    }

    public function test_create_opens_the_new_project_with_me_as_owner(): void
    {
        $url = $this->actingAs($this->editor)->postJson('/projects', ['name' => 'Mine', 'template' => 'blank'])->assertCreated()->json('url');
        $this->get($url)->assertOk()->assertSee('window.taskState', false);
        $this->postJson('/projects', ['name' => str_repeat('x', 101), 'template' => 'blank'])->assertJsonValidationErrors('name');
        $this->get('/projects')->assertOk()->assertSee('Mine')->assertSee('Team');
    }

    /** BR03.10: bước thiết lập của dự án trống. */
    public function test_blank_project_takes_the_setup_steps(): void
    {
        $this->actingAs($this->owner)->get('/projects/new')->assertOk()->assertSee('Template gallery');
        $id = $this->postJson('/projects', ['name' => 'Set up', 'template' => 'blank', 'color' => 12, 'work_days' => 'business', 'views' => ['workload', 'board', 'timesheets'], 'default_view' => 'board'])->assertCreated()->json('id');
        $project = Project::find($id);
        $this->assertSame([12, 'business', true], [$project->route_color, $project->work_days, $project->time_tracking]);
        $this->assertSame(['list', 'board', 'timesheets', 'workload'], $project->views()->orderBy('position')->pluck('type')->all());
        $this->assertSame('board', $project->views()->where('is_default', true)->sole()->type);

        foreach ([['color' => 17], ['work_days' => 'never'], ['views' => ['page']], ['views' => ['list'], 'default_view' => 'board']] as $bad) {
            $this->postJson('/projects', ['name' => 'Bad', 'template' => 'blank'] + $bad)->assertUnprocessable();
        }
        $only = Project::find($this->postJson('/projects', ['name' => 'List only', 'template' => 'blank', 'views' => ['list', 'list']])->assertCreated()->json('id'));
        $this->assertSame(['list'], $only->views()->pluck('type')->all());
        // ✕ về trang trước cùng web, không thì về Projects
        $this->get('/projects/new', ['referer' => url('/inbox')])->assertSee('href="'.url('/inbox').'"', false);
        $this->get('/projects/new', ['referer' => 'https://evil.test/x'])->assertDontSee('evil.test');
        // Không gửi bước thiết lập (Import CSV, MCP): như trước
        $plain = Project::find($this->postJson('/projects', ['name' => 'Plain', 'template' => 'csv'])->assertCreated()->json('id'));
        $this->assertSame([View::PROJECT, false, 'list'], [$plain->views()->orderBy('position')->pluck('type')->all(), $plain->time_tracking, $plain->views()->where('is_default', true)->sole()->type]);
    }

    /** Đợt 25: Project settings và Set color (chỉ chủ dự án). */
    public function test_settings_and_color(): void
    {
        $viewer = User::factory()->create();
        $this->project->members()->create(['user_id' => $viewer->id, 'role' => ProjectMember::VIEWER]);
        $url = "/projects/{$this->project->id}";

        $this->actingAs($this->owner);
        $this->patchJson($url, ['due_date' => '2026-12-20', 'work_days' => 'business', 'color' => 4])->assertOk()
            ->assertJson(['due_date' => '2026-12-20', 'work_days' => 'business', 'color' => 4]);
        $this->patchJson($url, ['color' => 17])->assertUnprocessable();
        $this->actingAs($this->editor)->patchJson($url, ['due_date' => null])->assertForbidden();
        $this->assertSame('2026-12-20', $this->project->fresh()->due_date->toDateString());
    }

    public function test_only_members_see_a_project_and_only_the_owner_manages_it(): void
    {
        $this->actingAs(User::factory()->create())->get("/projects/{$this->project->id}")->assertForbidden();
        $this->actingAs($this->editor)->get("/projects/{$this->project->id}")->assertOk();
        $this->patchJson("/projects/{$this->project->id}", ['name' => 'X'])->assertForbidden();
        $this->deleteJson("/projects/{$this->project->id}")->assertForbidden();

        $this->actingAs($this->owner)->patchJson("/projects/{$this->project->id}", ['name' => 'Renamed'])->assertJson(['name' => 'Renamed']);
    }

    public function test_archived_projects_are_read_only_and_cannot_be_starred(): void
    {
        $task = $this->project->tasks()->first();
        $this->actingAs($this->owner)->patchJson("/projects/{$this->project->id}", ['archived' => true])->assertJson(['archived' => true]);
        $this->actingAs($this->editor)->patchJson("/tasks/$task->id", ['title' => 'x'])->assertForbidden(); // BR03.04
        $this->patchJson("/projects/{$this->project->id}/star")->assertForbidden(); // UC03.02 3b

        $this->actingAs($this->owner)->patchJson("/projects/{$this->project->id}", ['archived' => false]);
        $this->actingAs($this->editor)->patchJson("/projects/{$this->project->id}/star")->assertJson(['starred' => true]);
        $this->assertFalse((bool) $this->project->members()->where('user_id', $this->owner->id)->value('starred')); // sao riêng từng người
    }

    public function test_deleting_a_project_takes_its_tasks_and_undo_brings_them_back(): void
    {
        $batch = $this->actingAs($this->owner)->deleteJson("/projects/{$this->project->id}")->assertOk()->json('batch_id');
        $this->assertSoftDeleted($this->project);
        $this->assertSame(0, Task::where('project_id', $this->project->id)->count());

        $this->postJson("/undo/$batch")->assertOk();
        $this->assertNotSoftDeleted($this->project);
        $this->assertSame(4, Task::where('project_id', $this->project->id)->count()); // bốn mốc của Course project
    }
}
