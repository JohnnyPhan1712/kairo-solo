<?php

namespace Tests\Feature\Meetings;

use App\Models\Meeting;
use App\Models\Project;
use App\Models\ProjectMember;
use App\Models\Task;
use App\Models\User;
use App\Services\ProjectService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** 2026-11-26, Meeting bước 3: duyệt việc gợi ý (Add, Add all, Dismiss). */
class MeetingSuggestionsTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private User $editor;

    private User $viewer;

    private Project $project;

    protected function setUp(): void
    {
        parent::setUp();
        $this->owner = User::factory()->create(['timezone' => 'UTC']);
        $this->editor = User::factory()->create(['timezone' => 'UTC']);
        $this->viewer = User::factory()->create(['timezone' => 'UTC']);
        $this->project = app(ProjectService::class)->create($this->owner, 'Group project');
        $this->project->members()->createMany([
            ['user_id' => $this->editor->id, 'role' => ProjectMember::EDITOR],
            ['user_id' => $this->viewer->id, 'role' => ProjectMember::VIEWER],
        ]);
    }

    private function meeting(?Project $project, User $by): Meeting
    {
        return Meeting::create([
            'user_id' => $by->id, 'project_id' => $project?->id, 'source' => 'meet', 'title' => 'Sprint <planning>', 'status' => 'ready',
            'transcript' => [['s' => 'A', 't' => 0, 'x' => 'hi']],
            'suggestions' => [
                ['id' => 's1', 'title' => 'Finish the ERD', 'assignee' => null, 'due' => ''],
                ['id' => 's2', 'title' => 'Write use cases', 'assignee' => null, 'due' => ''],
                ['id' => 's3', 'title' => 'Ask about mobile', 'assignee' => null, 'due' => ''],
            ],
        ]);
    }

    public function test_add_creates_an_assigned_project_task_linked_to_the_meeting(): void
    {
        $m = $this->meeting($this->project, $this->owner);

        $this->actingAs($this->editor)->postJson("/meetings/{$m->id}/suggestions", ['items' => [
            ['id' => 's1', 'title' => 'Finish the ERD v2', 'assignee' => $this->owner->id, 'due' => '2026-11-27'],
        ]])->assertOk()->assertJsonPath('created', 1)->assertJsonCount(2, 'meeting.suggestions')->assertJsonPath('meeting.tasks.0.title', 'Finish the ERD v2')
            ->assertJsonPath('meeting.tasks.0.assignee', $this->owner->name)->assertJsonPath('meeting.tasks.0.due', 'Nov 27'); // dòng việc như Inbox

        $task = Task::where('source_ref', "meeting:{$m->id}")->sole();
        $this->assertSame([$this->project->id, $this->owner->id, 'meeting'], [$task->project_id, $task->assignee_id, $task->source]);
        $this->assertSame('2026-11-27', $task->due_at->toDateString());
        $this->assertStringContainsString("/meetings/{$m->id}", $task->description);
        $this->assertStringContainsString('Sprint &lt;planning&gt;', $task->description);
    }

    public function test_add_all_and_dismiss(): void
    {
        $m = $this->meeting($this->project, $this->owner);

        $this->actingAs($this->owner)->deleteJson("/meetings/{$m->id}/suggestions/s3")->assertOk()->assertJsonCount(2, 'meeting.suggestions');
        $this->actingAs($this->owner)->postJson("/meetings/{$m->id}/suggestions", ['items' => [
            ['id' => 's1', 'title' => 'Finish the ERD'], ['id' => 's2', 'title' => 'Write use cases', 'assignee' => $this->editor->id],
        ]])->assertOk()->assertJsonPath('created', 2);

        $this->assertSame([], $m->fresh()->suggestions);
        $this->assertSame(2, Task::where('source_ref', "meeting:{$m->id}")->count());

        // Đã thêm rồi: bấm lại không tạo trùng
        $this->actingAs($this->owner)->postJson("/meetings/{$m->id}/suggestions", ['items' => [['id' => 's1', 'title' => 'x']]])->assertUnprocessable();
        $this->assertSame(2, Task::where('source_ref', "meeting:{$m->id}")->count());
    }

    public function test_private_meeting_tasks_go_to_my_tasks(): void
    {
        $m = $this->meeting(null, $this->editor);

        $this->actingAs($this->editor)->postJson("/meetings/{$m->id}/suggestions", ['items' => [['id' => 's1', 'title' => 'Finish the ERD', 'assignee' => $this->owner->id]]])->assertOk();

        $task = Task::where('source_ref', "meeting:{$m->id}")->sole();
        $this->assertNull($task->project_id);
        $this->assertSame($this->editor->id, $task->assignee_id); // việc cá nhân luôn của người tạo
    }

    public function test_viewer_and_bad_input_are_rejected(): void
    {
        $m = $this->meeting($this->project, $this->owner);

        $this->actingAs($this->viewer)->postJson("/meetings/{$m->id}/suggestions", ['items' => [['id' => 's1', 'title' => 'x']]])->assertForbidden();
        $this->actingAs($this->viewer)->deleteJson("/meetings/{$m->id}/suggestions/s1")->assertForbidden();
        $this->actingAs($this->owner)->postJson("/meetings/{$m->id}/suggestions", ['items' => [['id' => 's1', 'title' => 'x', 'due' => 'Friday']]])->assertUnprocessable();
        // Người ngoài dự án không được giao: cả lô hủy
        $stranger = User::factory()->create();
        $this->actingAs($this->owner)->postJson("/meetings/{$m->id}/suggestions", ['items' => [
            ['id' => 's1', 'title' => 'ok'], ['id' => 's2', 'title' => 'bad', 'assignee' => $stranger->id],
        ]])->assertUnprocessable();
        $this->assertSame(0, Task::where('source_ref', "meeting:{$m->id}")->count());
        $this->assertCount(3, $m->fresh()->suggestions);
    }
}
