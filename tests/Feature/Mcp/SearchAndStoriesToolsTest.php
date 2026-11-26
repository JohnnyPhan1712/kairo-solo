<?php

namespace Tests\Feature\Mcp;

use App\Models\Field;
use App\Models\ProjectMember;
use App\Models\Task;
use App\Services\CommentService;
use Illuminate\Support\Carbon;

/** Giai đoạn 2a bước 2–4: field cho agent, search_tasks lọc, get_task_stories. */
class SearchAndStoriesToolsTest extends McpTestCase
{
    public function test_tools_return_field_definitions_without_others_personal_fields(): void
    {
        $team = $this->project($this->me, 'Team', $this->other);
        $mine = $this->me->fields()->create(['name' => 'Mood', 'type' => 'text', 'position' => 5]);
        $theirs = $this->other->fields()->create(['name' => 'Secret', 'type' => 'text', 'position' => 5]);

        $projectFields = $this->data($this->mcp('get_project_tasks', ['project_id' => $team->id]), 'fields');
        $section = collect($projectFields)->firstWhere('is_section', true);
        $this->assertNotEmpty($section['options'][0]['id']);
        $this->assertTrue($section['editable']);
        $this->assertNotContains($theirs->id, array_column($projectFields, 'id'));

        $myFields = $this->data($this->mcp('get_my_tasks'), 'fields');
        $this->assertContains($mine->id, array_column($myFields, 'id'));
        $this->assertNotContains($theirs->id, array_column($myFields, 'id'));
        $this->assertEmpty(array_column($this->data($this->mcp('get_my_tasks', [], $this->other), 'fields'), 'id', 'name')['Mood'] ?? null);
    }

    public function test_search_filters_by_dates_assignee_field_and_completion(): void
    {
        Carbon::setTestNow('2026-12-10 12:00:00');
        $this->me->update(['timezone' => 'Asia/Ho_Chi_Minh']);
        $team = $this->project($this->me, 'Team', $this->other);
        $section = Field::sectionOf($team);
        $first = $section->options[0]['id'];
        $local = fn ($s) => Carbon::parse($s, 'Asia/Ho_Chi_Minh')->utc();

        $late = $this->task('Late', ['project_id' => $team->id, 'due_at' => $local('2026-12-08 23:59:59')]);
        $edge = $this->task('Edge', ['project_id' => $team->id, 'due_at' => $local('2026-12-12 00:30'), 'assignee_id' => $this->other->id, 'field_values' => [$section->id => $first]]);
        $this->task('Far', ['project_id' => $team->id, 'due_at' => $local('2026-12-20 10:00')]);
        $done = $this->task('Done 50% ok', ['project_id' => $team->id, 'status' => Task::DONE, 'completed_at' => $local('2026-12-09 08:00')]);

        $titles = fn (array $args) => array_column($this->data($this->mcp('search_tasks', $args), 'tasks'), 'title');

        $this->assertSame(['Late'], $titles(['overdue' => true]));
        $this->assertSame(['Edge'], $titles(['due_after' => '2026-12-12', 'due_before' => '2026-12-12'])); // ranh giới theo giờ địa phương
        $this->assertSame(['Edge'], $titles(['assignee_id' => $this->other->id]));
        $this->assertSame(['Edge'], $titles(['field' => ['id' => $section->id, 'value' => $first]]));
        $this->assertSame(['Done 50% ok'], $titles(['completed_since' => '2026-12-09']));
        $this->assertSame([], $titles(['query' => '%'])); // % được thoát
        $this->assertSame(['Far', 'Edge', 'Late'], $titles(['project_id' => $team->id, 'sort' => 'created']));
        $this->mcp('search_tasks', [])->assertHasErrors(); // phải có ít nhất một bộ lọc
        $this->mcp('search_tasks', ['overdue' => false, 'query' => ' '])->assertHasErrors(); // cờ false, chuỗi trắng không tính
        $this->assertSame([], $titles(['query' => '0'])); // "0" vẫn là từ khóa, không thành mọi việc
        $this->assertNotNull($late->id + $edge->id + $done->id);
    }

    public function test_search_by_someone_elses_personal_field_finds_nothing(): void
    {
        $theirs = $this->other->fields()->create(['name' => 'Secret', 'type' => 'text', 'position' => 5]);
        $team = $this->project($this->other, 'Team', $this->me);
        $this->task('Tagged', ['project_id' => $team->id, 'assignee_id' => $this->other->id, 'field_values' => [$theirs->id => 'x']]);

        $this->mcp('search_tasks', ['field' => ['id' => $theirs->id, 'value' => 'x']])->assertHasErrors(['Field not found.']);
    }

    public function test_get_task_stories_mixes_changes_and_comments(): void
    {
        $team = $this->project($this->me, 'Team', $this->other, ProjectMember::VIEWER);
        $this->data($this->mcp('create_tasks', ['tasks' => [['title' => 'Draft', 'project_id' => $team->id]]]));
        $task = Task::where('title', 'Draft')->first();
        $this->data($this->mcp('update_tasks', ['tasks' => [['task_id' => $task->id, 'title' => 'Final']]]));
        $this->travel(1)->minutes();
        app(CommentService::class)->add($task, $this->me, '<p>Looks good</p>', []);

        $stories = $this->data($this->mcp('get_task_stories', ['task_id' => $task->id], $this->other), 'stories');
        $this->assertSame('comment', $stories[0]['kind']);
        $this->assertContains('updated', array_column($stories, 'action'));
        $this->assertArrayNotHasKey('batch_id', collect($stories)->firstWhere('kind', 'change'));
        $this->assertSame(['Draft', 'Final'], [collect($stories)->firstWhere('action', 'updated')['old']['title'], collect($stories)->firstWhere('action', 'updated')['new']['title']]);

        $private = $this->task('Private', ['creator_id' => $this->other->id, 'assignee_id' => $this->other->id]);
        $this->mcp('get_task_stories', ['task_id' => $private->id])->assertHasErrors(['Task not found.']);
    }
}
