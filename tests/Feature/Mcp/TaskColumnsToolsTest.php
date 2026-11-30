<?php

namespace Tests\Feature\Mcp;

use App\Models\Field;
use App\Models\ProjectMember;
use App\Models\Task;
use App\Models\TimeBlock;

/** Giai đoạn 2a bước 1: create_tasks, update_tasks thêm ngày bắt đầu, lặp, ước tính, mốc, field, dự án, việc cha, phụ thuộc. */
class TaskColumnsToolsTest extends McpTestCase
{
    public function test_create_tasks_sets_new_columns_section_and_subtasks(): void
    {
        $team = $this->project($this->me, 'Team', $this->other);
        $section = Field::sectionOf($team);
        $later = $section->options[1]['id'] ?? $this->addSection($section, 'Later');
        $parent = $this->task('Parent', ['project_id' => $team->id, 'assignee_id' => null]);

        $data = $this->data($this->mcp('create_tasks', ['tasks' => [
            ['title' => 'Full', 'project_id' => $team->id, 'assignee_id' => $this->me->id, 'due' => '2026-12-10', 'start' => '2026-12-08T09:00',
                'repeat' => 'weekly:1,3', 'estimate' => 90, 'field_values' => [(string) $section->id => $later]],
            ['title' => 'Sub', 'parent_id' => $parent->id, 'assignee_id' => $this->other->id],
            ['title' => 'Bad option', 'project_id' => $team->id, 'field_values' => [(string) $section->id => 'nope']],
            ['title' => 'Repeat without due', 'repeat' => 'daily'],
            ['title' => 'Estimate when unassigned', 'project_id' => $team->id, 'estimate' => 30],
        ]]));

        $this->assertSame([true, true, false, false, true], array_column($data['results'], 'ok'));
        $this->assertNotEmpty($data['batch_id']);
        $full = Task::where('title', 'Full')->first();
        $this->assertSame(['2026-12-08', '09:00', 'weekly:1,3', 90, $later], [
            $full->start_date->toDateString(), substr($full->start_time, 0, 5), $full->repeat, $full->estimate_minutes, $full->field_values[$section->id],
        ]);
        $sub = Task::where('title', 'Sub')->first();
        $this->assertSame([$parent->id, $team->id, $this->other->id], [$sub->parent_id, $sub->project_id, $sub->assignee_id]);
    }

    public function test_create_subtask_needs_edit_rights_on_parent(): void
    {
        $viewed = $this->project($this->other, 'Viewed', $this->me, ProjectMember::VIEWER);
        $parent = $this->task('Theirs', ['project_id' => $viewed->id, 'creator_id' => $this->other->id, 'assignee_id' => null]);

        $results = $this->data($this->mcp('create_tasks', ['tasks' => [['title' => 'Sneaky', 'parent_id' => $parent->id]]]), 'results');
        $this->assertFalse($results[0]['ok']);
        $this->assertSame(0, Task::where('title', 'Sneaky')->count());
    }

    public function test_update_tasks_respects_locked_dates_and_milestone_rules(): void
    {
        $team = $this->project($this->other, 'Team', $this->me);
        $team->update(['column_access' => ['due' => ['access' => 'owner']]]);
        $locked = $this->task('Locked', ['project_id' => $team->id, 'creator_id' => $this->other->id, 'due_at' => now()->addDays(5)]);
        $mine = $this->task('Mine', ['due_at' => now()->addDays(5), 'planned_on' => now()->addDay()->toDateString(), 'estimate_minutes' => 60]);
        TimeBlock::create(['user_id' => $this->me->id, 'task_id' => $mine->id, 'start_at' => now()->addDay(), 'end_at' => now()->addDay()->addHour()]);

        $results = $this->data($this->mcp('update_tasks', ['tasks' => [
            ['task_id' => $locked->id, 'repeat' => 'daily'],
            ['task_id' => $locked->id, 'start' => now()->addDays(2)->toDateString()],
            ['task_id' => $mine->id, 'is_milestone' => true],
        ]]), 'results');

        $this->assertSame([false, false, true], array_column($results, 'ok'));
        $this->assertNull($locked->fresh()->repeat);
        $mine->refresh();
        $this->assertTrue($mine->is_milestone);
        $this->assertNull($mine->planned_on); // BR02.10: mốc không có kế hoạch, khối giờ
        $this->assertSame(0, TimeBlock::where('task_id', $mine->id)->count());
    }

    public function test_update_tasks_moves_project_and_parent(): void
    {
        $a = $this->project($this->me, 'A');
        $b = $this->project($this->me, 'B');
        $foreign = $this->project($this->other, 'Foreign');
        $task = $this->task('Move me', ['project_id' => $a->id]);
        $parentInB = $this->task('Parent B', ['project_id' => $b->id, 'position' => 1]); // việc thật luôn có position (BR03.02)
        $foreignParent = $this->task('Foreign parent', ['project_id' => $foreign->id, 'creator_id' => $this->other->id, 'assignee_id' => $this->other->id]);

        $results = $this->data($this->mcp('update_tasks', ['tasks' => [
            ['task_id' => $task->id, 'parent_id' => $foreignParent->id],
            ['task_id' => $task->id, 'project_id' => $foreign->id],
            ['task_id' => $task->id, 'parent_id' => $parentInB->id],
        ]]), 'results');

        $this->assertSame([false, false, true], array_column($results, 'ok'));
        $this->assertSame([$parentInB->id, $b->id], [$task->fresh()->parent_id, $task->fresh()->project_id]);

        $this->data($this->mcp('update_tasks', ['tasks' => [['task_id' => $task->id, 'parent_id' => null]]]));
        $this->assertNull($task->fresh()->parent_id);
    }

    public function test_update_tasks_sets_the_full_blocker_list(): void
    {
        $team = $this->project($this->me, 'Team');
        [$t, $b1, $b2] = collect(['T', 'B1', 'B2'])->map(fn ($n) => $this->task($n, ['project_id' => $team->id]))->all();
        $elsewhere = $this->task('Elsewhere');

        $this->data($this->mcp('update_tasks', ['tasks' => [['task_id' => $t->id, 'blocked_by' => [$b1->id, $b2->id]]]]));
        $this->assertEqualsCanonicalizing([$b1->id, $b2->id], $t->blockedBy()->pluck('tasks.id')->all());

        $results = $this->data($this->mcp('update_tasks', ['tasks' => [
            ['task_id' => $t->id, 'blocked_by' => [$b2->id]],
            ['task_id' => $b2->id, 'blocked_by' => [$t->id]], // vòng
            ['task_id' => $t->id, 'blocked_by' => [$b2->id, $elsewhere->id]], // khác dự án
        ]]), 'results');
        $this->assertSame([true, false, false], array_column($results, 'ok'));
        $this->assertSame([$b2->id], $t->blockedBy()->pluck('tasks.id')->all());
    }

    private function addSection(Field $section, string $name): string
    {
        $option = Field::option($name);
        $section->update(['options' => [...$section->options, $option]]);

        return $option['id'];
    }
}
