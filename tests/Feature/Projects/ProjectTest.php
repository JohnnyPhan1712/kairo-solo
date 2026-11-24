<?php

namespace Tests\Feature\Projects;

use App\Models\Project;
use App\Models\ProjectMember;
use App\Models\Task;
use App\Models\User;
use App\Services\ProjectService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Dự án: UC16, UC18 (BR13, BR14, BR15). */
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

    /** Đợt 25: Set status (chủ dự án, editor), Project settings và Set color (chỉ chủ dự án). */
    public function test_status_settings_and_color(): void
    {
        $viewer = User::factory()->create();
        $this->project->members()->create(['user_id' => $viewer->id, 'role' => ProjectMember::VIEWER]);
        $url = "/projects/{$this->project->id}";

        $this->actingAs($this->editor)->patchJson("$url/status", ['status' => 'at_risk'])->assertOk()->assertJsonPath('status', 'at_risk');
        $this->actingAs($viewer)->patchJson("$url/status", ['status' => 'on_track'])->assertForbidden();
        $this->actingAs($this->owner)->patchJson("$url/status", ['status' => 'great'])->assertUnprocessable();
        $this->patchJson("$url/status", ['status' => null])->assertOk()->assertJsonPath('status', null);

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
        $this->actingAs($this->editor)->patchJson("/tasks/$task->id", ['title' => 'x'])->assertForbidden(); // BR15
        $this->patchJson("/projects/{$this->project->id}/star")->assertForbidden(); // UC18 3b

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
