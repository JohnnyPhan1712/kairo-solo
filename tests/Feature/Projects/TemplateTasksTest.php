<?php

namespace Tests\Feature\Projects;

use App\Models\Field;
use App\Models\Project;
use App\Models\ProjectMember;
use App\Models\Task;
use App\Models\User;
use App\Services\AuditService;
use App\Services\ProjectService;
use App\Support\TaskDates;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** BR03.09: mẫu dự án có việc (như Asana Save as template / Use template), hạn lưu thành số ngày sau ngày bắt đầu dự án. */
class TemplateTasksTest extends TestCase
{
    use RefreshDatabase;

    private User $me;

    private Project $source;

    private Field $prio;

    protected function setUp(): void
    {
        parent::setUp();
        $this->me = User::factory()->create(['timezone' => 'Asia/Ho_Chi_Minh']);
        $this->actingAs($this->me);
        $this->source = app(ProjectService::class)->create($this->me, 'Sprint');
        $this->source->update(['work_days' => 'business']);
        $this->prio = $this->source->fields()->create(['name' => 'Priority', 'type' => 'single_select', 'position' => 2, 'options' => [Field::option('High'), Field::option('Low')]]);
    }

    private function task(string $title, array $extra = []): Task
    {
        $due = $extra['due'] ?? null;
        $start = $extra['start'] ?? null;
        unset($extra['due'], $extra['start']);
        $t = new Task($extra + ['creator_id' => $this->me->id, 'project_id' => $this->source->id, 'title' => $title, 'status' => 'todo', 'position' => Task::count()]);
        TaskDates::setDates($t, $this->me, ['due' => $due, 'start_date' => $start]);
        $t->save();

        return $t;
    }

    private function section(Project $p): Field
    {
        return $p->fields()->where('system_key', Field::SECTION)->sole();
    }

    public function test_tasks_come_back_with_dates_counted_from_the_chosen_start_in_work_days(): void
    {
        $people = $this->source->fields()->create(['name' => 'Reviewers', 'type' => 'people', 'position' => 3]);
        $review = $this->source->fields()->create(['name' => 'Review on', 'type' => 'date', 'position' => 4]);
        $doing = $this->section($this->source)->options[1]['id'];
        $high = $this->prio->options[0]['id'];
        $a = $this->task('Plan', ['start' => '2026-11-30', 'due' => '2026-12-02T15:00', 'assignee_id' => $this->me->id, 'estimate_minutes' => 90, 'repeat' => null,
            'description' => '<p>Read this <img src="/attachments/5/raw" alt="x"> and <a href="/attachments/5">spec.pdf</a></p>',
            'field_values' => [$this->section($this->source)->id => $doing, $this->prio->id => $high, $people->id => [(string) $this->me->id], $review->id => '2026-12-03']]);
        $this->task('Plan detail', ['parent_id' => $a->id, 'due' => '2026-12-01', 'estimate_minutes' => 60]);
        $this->task('Shipped', ['status' => 'done', 'completed_at' => now(), 'due' => '2026-12-01']);
        $gone = $this->task('Thrown away', ['due' => '2026-12-01']);
        app(AuditService::class)->batch(fn () => $gone->delete());
        $d = $this->task('Release', ['due' => '2026-12-08', 'repeat' => 'weekly:1']);
        $d->blockedBy()->attach($a->id);
        $this->task('Demo day', ['is_milestone' => true, 'due' => '2026-12-04']);
        $this->task('Someday');

        $tpl = $this->postJson("/projects/{$this->source->id}/template", ['name' => 'Sprint kit', 'tasks' => true])->assertCreated()
            ->assertJson(['tasks' => 5, 'span' => 6, 'work_days' => 'business', 'milestones' => ['Demo day']])->json('id');
        $this->postJson('/projects', ['name' => 'Next sprint', 'template' => (string) $tpl, 'start' => '2027-03-01'])->assertCreated();

        $new = Project::where('name', 'Next sprint')->sole();
        $this->assertSame('business', $new->work_days);
        $tasks = $new->tasks()->get()->keyBy('title');
        $this->assertEqualsCanonicalizing(['Plan', 'Plan detail', 'Release', 'Demo day', 'Someday'], $tasks->keys()->all());
        $tz = $this->me->timezone;
        $this->assertSame('2027-03-01', $tasks['Plan']->start_date->toDateString());
        $this->assertSame('2027-03-03T15:00', TaskDates::formatDue($tasks['Plan']->due_at, $tz));
        $this->assertSame('2027-03-02', TaskDates::formatDue($tasks['Plan detail']->due_at, $tz));
        $this->assertSame('2027-03-09', TaskDates::formatDue($tasks['Release']->due_at, $tz)); // 6 ngày làm việc, qua cuối tuần
        $this->assertSame('weekly:1', $tasks['Release']->repeat);
        $this->assertSame('2027-03-05', TaskDates::formatDue($tasks['Demo day']->due_at, $tz));
        $this->assertNull($tasks['Someday']->due_at);
        // Việc con, ước tính, phụ thuộc, field (id mới, option giữ, People bỏ), không người phụ trách, mô tả bỏ ảnh và link tệp
        $this->assertSame($tasks['Plan']->id, $tasks['Plan detail']->parent_id);
        $this->assertSame([90, 60], [$tasks['Plan']->estimate_minutes, $tasks['Plan detail']->estimate_minutes]);
        $this->assertSame([$tasks['Plan']->id], $tasks['Release']->blockedBy()->pluck('tasks.id')->all());
        $this->assertNull($tasks['Plan']->assignee_id);
        $prio = $new->fields()->where('name', 'Priority')->sole();
        $copyPeople = $new->fields()->where('name', 'Reviewers')->sole();
        $this->assertSame($high, $tasks['Plan']->field_values[$prio->id]);
        $this->assertSame($doing, $tasks['Plan']->field_values[$this->section($new)->id]);
        $this->assertArrayNotHasKey($copyPeople->id, $tasks['Plan']->field_values);
        $this->assertArrayNotHasKey($new->fields()->where('name', 'Review on')->value('id'), $tasks['Plan']->field_values);
        $this->assertStringNotContainsString('<img', $tasks['Plan']->description);
        $this->assertStringNotContainsString('/attachments/', $tasks['Plan']->description);
        $this->assertStringContainsString('spec.pdf', $tasks['Plan']->description);
        $this->assertSame([$tasks['Plan']->id], [$new->tasks()->whereNull('parent_id')->orderBy('position')->value('id')]);
    }

    public function test_without_a_start_date_tasks_have_no_dates(): void
    {
        $this->task('Plan', ['start' => '2026-11-30', 'due' => '2026-12-02', 'repeat' => 'daily']);
        $tpl = $this->postJson("/projects/{$this->source->id}/template", ['name' => 'Kit', 'tasks' => true])->assertCreated()->json('id');
        $this->postJson('/projects', ['name' => 'Undated', 'template' => (string) $tpl])->assertCreated();

        $task = Project::where('name', 'Undated')->sole()->tasks()->sole();
        $this->assertNull($task->due_at);
        $this->assertNull($task->start_date);
        $this->assertNull($task->repeat);
    }

    public function test_calendar_days_cross_a_leap_day_when_every_day_counts(): void
    {
        $this->source->update(['work_days' => 'all']);
        $this->task('First', ['due' => '2026-12-01']);
        $this->task('Second', ['due' => '2026-12-04']);
        $tpl = $this->postJson("/projects/{$this->source->id}/template", ['name' => 'Kit', 'tasks' => true])->assertCreated()->assertJson(['span' => 3])->json('id');
        $this->postJson('/projects', ['name' => 'Leap', 'template' => (string) $tpl, 'start' => '2028-02-27'])->assertCreated();

        $tasks = Project::where('name', 'Leap')->sole()->tasks()->get()->keyBy('title');
        $this->assertSame('2028-02-27', TaskDates::formatDue($tasks['First']->due_at, $this->me->timezone));
        $this->assertSame('2028-03-01', TaskDates::formatDue($tasks['Second']->due_at, $this->me->timezone));
    }

    public function test_without_include_tasks_only_the_structure_is_kept(): void
    {
        $this->task('Plan', ['due' => '2026-12-02']);
        $tpl = $this->postJson("/projects/{$this->source->id}/template", ['name' => 'Bare'])->assertCreated()->assertJson(['tasks' => 0])->json('id');
        $this->postJson('/projects', ['name' => 'Bare one', 'template' => (string) $tpl, 'start' => '2027-01-04'])->assertCreated();
        $this->assertSame(0, Project::where('name', 'Bare one')->sole()->tasks()->count());
    }

    public function test_a_viewer_can_save_tasks_and_large_projects_are_refused(): void
    {
        $viewer = User::factory()->create();
        $this->source->members()->create(['user_id' => $viewer->id, 'role' => ProjectMember::VIEWER]);
        $this->task('Plan');
        $this->actingAs($viewer)->postJson("/projects/{$this->source->id}/template", ['name' => 'Mine', 'tasks' => true])->assertCreated()->assertJson(['tasks' => 1]);

        Task::insert(array_map(fn ($i) => ['creator_id' => $this->me->id, 'project_id' => $this->source->id, 'title' => "T$i", 'status' => 'todo',
            'position' => $i, 'source' => 'manual', 'created_at' => now(), 'updated_at' => now()], range(1, 500)));
        $this->actingAs($viewer)->postJson("/projects/{$this->source->id}/template", ['name' => 'Huge', 'tasks' => true])
            ->assertUnprocessable()->assertJsonValidationErrors('tasks');
    }
}
