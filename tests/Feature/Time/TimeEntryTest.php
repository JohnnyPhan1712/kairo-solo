<?php

namespace Tests\Feature\Time;

use App\Models\AuditLog;
use App\Models\Project;
use App\Models\ProjectMember;
use App\Models\Task;
use App\Models\TimeEntry;
use App\Models\User;
use App\Services\AuditService;
use App\Services\MembershipService;
use App\Services\ProjectService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Ghi giờ: UC07.01 (BR07.01). */
class TimeEntryTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private User $editor;

    private User $viewer;

    private Project $project;

    private Task $task;

    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo('2026-11-18 20:00:00'); // thứ Tư, 03:00 ngày 19 ở Việt Nam
        [$this->owner, $this->editor, $this->viewer] = User::factory()->count(3)->create(['timezone' => 'Asia/Ho_Chi_Minh'])->all();
        $this->project = $this->makeProject('Team');
        $this->task = $this->makeTask();
    }

    private function makeProject(string $name): Project
    {
        $project = app(ProjectService::class)->create($this->owner, $name);
        $project->members()->create(['user_id' => $this->editor->id, 'role' => ProjectMember::EDITOR]);
        $project->members()->create(['user_id' => $this->viewer->id, 'role' => ProjectMember::VIEWER]);
        $project->update(['time_tracking' => true]);

        return $project;
    }

    private function makeTask(array $a = []): Task
    {
        return Task::create($a + ['creator_id' => $this->owner->id, 'project_id' => $this->project->id, 'title' => 'T', 'status' => Task::TODO]);
    }

    private function entry(array $a = []): TimeEntry
    {
        return TimeEntry::create($a + ['task_id' => $this->task->id, 'project_id' => $this->project->id, 'user_id' => $this->editor->id,
            'minutes' => 60, 'spent_on' => '2026-11-18']);
    }

    private function url(?Task $task = null): string
    {
        return '/tasks/'.($task ?? $this->task)->id.'/time';
    }

    public function test_members_log_their_own_time_and_everyone_in_the_project_sees_it(): void
    {
        $this->actingAs($this->editor)->postJson($this->url(), ['minutes' => 90])->assertCreated()
            ->assertJson(['actual' => 90, 'entries' => [['minutes' => 90, 'date' => '2026-11-19', 'user' => ['id' => $this->editor->id], 'can_update' => true]]]);
        $this->postJson($this->url(), ['minutes' => 30, 'date' => '2026-11-17'])->assertCreated()->assertJson(['actual' => 120]);
        $this->actingAs($this->owner)->postJson($this->url(), ['minutes' => 15])->assertCreated();

        $res = $this->actingAs($this->viewer)->getJson($this->url())->assertOk()->assertJson(['actual' => 135])->assertJsonCount(3, 'entries');
        $this->assertSame([false, false, false], $res->json('entries.*.can_update'));
        $this->getJson("/tasks/{$this->task->id}")->assertJson(['actual' => 135]);
        $this->assertSame(0, AuditLog::where('auditable_type', 'time_entry')->count()); // D5: ghi mới không vào Activity
    }

    public function test_only_editors_of_an_active_project_with_time_tracking_can_log(): void
    {
        $outsider = User::factory()->create();
        $this->actingAs($this->viewer)->postJson($this->url(), ['minutes' => 30])->assertForbidden();
        $this->actingAs($outsider)->postJson($this->url(), ['minutes' => 30])->assertForbidden();
        $this->getJson($this->url())->assertForbidden();
        $this->postJson('/tasks/999999/time', ['minutes' => 30])->assertNotFound();

        $personal = $this->makeTask(['project_id' => null, 'assignee_id' => $this->editor->id]);
        $this->actingAs($this->editor)->postJson($this->url($personal), ['minutes' => 30])->assertForbidden();
        $this->getJson($this->url($personal))->assertForbidden();
        $milestone = $this->makeTask(['is_milestone' => true]);
        $this->postJson($this->url($milestone), ['minutes' => 30])->assertCreated();
        $this->postJson($this->url($this->makeTask(['parent_id' => $this->task->id])), ['minutes' => 30])->assertCreated();
        $this->postJson($this->url($this->makeTask(['status' => Task::DONE])), ['minutes' => 30])->assertCreated();

        $mine = $this->entry();
        foreach ([['time_tracking' => false], ['time_tracking' => true, 'archived_at' => now()]] as $state) {
            $this->project->update($state);
            $this->actingAs($this->owner)->postJson($this->url(), ['minutes' => 30])->assertForbidden();
            $this->actingAs($this->editor)->patchJson("/time/$mine->id", ['minutes' => 30])->assertForbidden();
            $this->deleteJson("/time/$mine->id")->assertForbidden();
            $this->getJson($this->url())->assertStatus($state['time_tracking'] ? 200 : 403);
            $this->getJson("/tasks/{$this->task->id}")->assertJsonPath('actual', $state['time_tracking'] ? 60 : null);
        }
    }

    public function test_entries_are_changed_by_their_author_or_the_owner_and_kept_in_activity(): void
    {
        $mine = $this->entry();
        $theirs = $this->entry(['user_id' => $this->owner->id]);

        $this->actingAs($this->editor)->patchJson("/time/$mine->id", ['minutes' => 45, 'date' => '2026-11-16'])->assertOk()->assertJson(['actual' => 105]);
        $this->assertSame([45, '2026-11-16'], [$mine->fresh()->minutes, $mine->fresh()->spent_on->toDateString()]);
        $this->patchJson("/time/$theirs->id", ['minutes' => 1])->assertForbidden();
        $this->deleteJson("/time/$theirs->id")->assertForbidden();
        foreach ([$this->viewer, User::factory()->create()] as $u) {
            $this->actingAs($u)->patchJson("/time/$mine->id", ['minutes' => 1])->assertForbidden();
            $this->deleteJson("/time/$mine->id")->assertForbidden();
        }
        $this->actingAs($this->owner)->patchJson("/time/$mine->id", ['minutes' => 50])->assertOk();

        $rows = collect($this->getJson("/projects/{$this->project->id}/activity")->assertOk()->json('data'))->where('type', 'time_entry')->values();
        $this->assertSame([['updated', 'T', 'task'], ['updated', 'T', 'task']], $rows->map(fn ($r) => [$r['action'], $r['name'], $r['kind']])->all());
        $this->assertEquals([45, 50], [$rows[0]['old']['minutes'], $rows[0]['new']['minutes']]);
    }

    public function test_deleting_can_be_undone_and_shows_the_task_in_activity(): void
    {
        $mine = $this->entry();
        $batch = $this->actingAs($this->editor)->deleteJson("/time/$mine->id")->assertOk()->assertJson(['actual' => 0])->json('batch_id');
        $this->assertDatabaseCount('time_entries', 0);
        $row = collect($this->getJson("/projects/{$this->project->id}/activity")->json('data'))->firstWhere('type', 'time_entry');
        $this->assertSame(['deleted', 'T', null], [$row['action'], $row['name'], $row['state']]);

        $this->actingAs($this->owner)->postJson("/undo/$batch")->assertForbidden();
        $this->actingAs($this->editor)->postJson("/undo/$batch")->assertOk();
        $this->getJson($this->url())->assertJson(['actual' => 60, 'entries' => [['id' => $mine->id]]]);
    }

    public function test_undo_still_respects_the_day_limit_and_the_task_in_trash(): void
    {
        $gone = $this->entry();
        $batch = $this->actingAs($this->editor)->deleteJson("/time/$gone->id")->json('batch_id');
        $this->deleteJson("/tasks/{$this->task->id}")->assertOk();
        $this->postJson("/undo/$batch")->assertForbidden();
        $this->assertDatabaseCount('time_entries', 0);
        Task::withTrashed()->find($this->task->id)->restore();

        $mine = $this->entry(['minutes' => 800]);
        $batch = $this->actingAs($this->editor)->deleteJson("/time/$mine->id")->json('batch_id');
        $this->entry(['minutes' => 800]);
        $this->postJson("/undo/$batch")->assertStatus(422);
        $this->assertSame(800, (int) TimeEntry::sum('minutes'));
    }

    public function test_the_length_and_the_date_are_checked(): void
    {
        $this->actingAs($this->editor);
        foreach ([null, 0, -5, 1441, 1.5, 'x'] as $bad) {
            $this->postJson($this->url(), ['minutes' => $bad])->assertJsonValidationErrors('minutes');
        }
        foreach (['2026-13-40', 'today', '1999-12-31', '2027-12-31'] as $bad) {
            $this->postJson($this->url(), ['minutes' => 30, 'date' => $bad])->assertJsonValidationErrors('date');
        }
        $mine = $this->entry();
        $this->patchJson("/time/$mine->id", ['minutes' => null])->assertJsonValidationErrors('minutes');
    }

    public function test_time_can_be_logged_on_a_future_day_like_asana(): void
    {
        $this->actingAs($this->editor)->postJson($this->url(), ['minutes' => 60, 'date' => '2026-12-04'])->assertCreated()->assertJson(['actual' => 60]);
        $mine = TimeEntry::sole();
        $this->patchJson("/time/$mine->id", ['date' => '2027-01-08'])->assertOk();
        $this->postJson($this->url(), ['minutes' => 1400, 'date' => '2027-01-08'])->assertJsonValidationErrors('minutes'); // vẫn 24 giờ một ngày
    }

    public function test_one_person_cannot_log_more_than_24_hours_a_day_across_projects(): void
    {
        $other = $this->makeProject('Other');
        $there = $this->makeTask(['project_id' => $other->id]);
        $this->actingAs($this->editor)->postJson($this->url(), ['minutes' => 1000])->assertCreated();
        $this->postJson($this->url($there), ['minutes' => 441])->assertJsonValidationErrors('minutes');
        $id = $this->postJson($this->url($there), ['minutes' => 440])->assertCreated()->json('entries.0.id');
        $this->patchJson("/time/$id", ['minutes' => 441])->assertJsonValidationErrors('minutes');
        $this->patchJson("/time/$id", ['minutes' => 430])->assertOk();
        $this->postJson($this->url(), ['minutes' => 600, 'date' => '2026-11-18'])->assertCreated();
        $this->actingAs($this->owner)->postJson($this->url(), ['minutes' => 1000])->assertCreated(); // giới hạn theo từng người
    }

    public function test_hours_stay_with_the_project_when_the_task_moves_or_goes_away(): void
    {
        $mine = $this->entry();
        $other = $this->makeProject('Other');
        $this->actingAs($this->owner)->patchJson("/tasks/{$this->task->id}", ['project_id' => $other->id])->assertOk()->assertJson(['actual' => 0]);
        $this->actingAs($this->editor);
        $this->getJson($this->url())->assertJson(['actual' => 0, 'entries' => []]);
        $this->assertSame($this->project->id, $mine->fresh()->project_id);
        $this->patchJson("/time/$mine->id", ['minutes' => 70])->assertOk();

        $this->actingAs($this->owner)->patchJson("/tasks/{$this->task->id}", ['project_id' => $this->project->id])->assertOk()->assertJson(['actual' => 70]);
        $this->deleteJson("/tasks/{$this->task->id}")->assertOk();
        $this->getJson($this->url())->assertNotFound();
        $this->patchJson("/time/$mine->id", ['minutes' => 80])->assertForbidden();

        $this->travel(AuditService::TRASH_DAYS + 1)->days();
        app(AuditService::class)->purgeTrash();
        $this->assertSame([null, 70, $this->project->id], [$mine->fresh()->task_id, $mine->fresh()->minutes, $mine->fresh()->project_id]);
    }

    public function test_hours_of_someone_who_left_stay_but_they_cannot_touch_them(): void
    {
        $mine = $this->entry();
        app(MembershipService::class)->remove($this->project->members()->where('user_id', $this->editor->id)->sole());
        $this->actingAs($this->editor)->patchJson("/time/$mine->id", ['minutes' => 1])->assertForbidden();
        $this->deleteJson("/time/$mine->id")->assertForbidden();
        $this->actingAs($this->owner)->getJson($this->url())->assertJson(['actual' => 60]);
        $this->deleteJson("/time/$mine->id")->assertOk();
    }

    public function test_only_the_owner_turns_time_tracking_on_and_off(): void
    {
        $url = "/projects/{$this->project->id}";
        $this->actingAs($this->editor)->patchJson($url, ['time_tracking' => false])->assertForbidden();
        $this->actingAs($this->owner)->patchJson($url, ['time_tracking' => 'maybe'])->assertJsonValidationErrors('time_tracking');
        $this->patchJson($url, ['time_tracking' => false])->assertOk()->assertJson(['time_tracking' => false]);
        $this->assertFalse($this->project->fresh()->time_tracking);
        $this->assertFalse(app(ProjectService::class)->create($this->owner, 'New')->fresh()->time_tracking);
    }

    public function test_undoing_the_completion_of_a_repeating_task_keeps_hours_logged_on_the_next_one(): void
    {
        $this->task->update(['repeat' => 'daily', 'due_at' => '2026-11-19 16:59:59', 'assignee_id' => $this->editor->id]);
        $res = $this->actingAs($this->editor)->patchJson("/tasks/{$this->task->id}/status", ['action' => 'complete'])->assertOk();
        $next = Task::findOrFail($res->json('next.id'));
        $this->postJson($this->url($next), ['minutes' => 20])->assertCreated();
        $this->postJson('/undo/'.$res->json('batch_id'))->assertOk();
        $this->assertSame($next->id, TimeEntry::sole()->task_id); // vào Trash như Undo tạo việc, không xóa hẳn
        $this->assertTrue(Task::withTrashed()->find($next->id)->trashed());
    }
}
