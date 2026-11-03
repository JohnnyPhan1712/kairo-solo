<?php

namespace Tests\Feature\Organize;

use App\Models\ProjectMember;
use App\Models\Task;
use App\Models\User;
use App\Services\MyTasksService;
use App\Services\ProjectService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** My tasks (UC11, FR09) và lưu tab (UC12, BR11). */
class MyTasksTest extends TestCase
{
    use RefreshDatabase;

    public function test_my_tasks_holds_my_tasks_everywhere_but_not_inbox_items(): void
    {
        $me = User::factory()->create(['name' => 'Lan']);
        $other = User::factory()->create(['name' => 'Lan']); // trùng tên: nhãn phải khác nhau
        $project = app(ProjectService::class)->create($other, 'Team');
        $project->members()->create(['user_id' => $me->id, 'role' => ProjectMember::EDITOR]);
        $make = fn (array $a) => Task::create($a + ['creator_id' => $other->id, 'title' => 'x', 'status' => Task::TODO]);
        $mine = $make(['assignee_id' => $me->id, 'title' => 'Mine', 'project_id' => $project->id]);
        $blocker = $make(['assignee_id' => $other->id, 'title' => 'Theirs', 'project_id' => $project->id]);
        $mine->blockedBy()->attach($blocker->id);
        $make(['assignee_id' => $me->id, 'title' => 'Pending', 'project_id' => $project->id, 'status' => Task::INBOX]);

        $this->actingAs($me)->get('/my-tasks')->assertOk()->assertSee('window.taskState', false);
        $state = app(MyTasksService::class)->state($me);
        $this->assertEqualsCanonicalizing(['Mine', 'Theirs'], $state['tasks']->pluck('title')->all()); // việc chặn đi kèm để tính "bị chặn"
        $this->assertCount(2, array_unique($state['people']));
        $this->assertSame(['list', 'board', 'calendar', 'dashboard', 'documents'], $state['views']['my']['tabs']->pluck('type')->all());
    }

    public function test_tabs_are_saved_and_keep_their_keys(): void
    {
        $me = User::factory()->create();
        $tabs = [['id' => 'list', 'type' => 'list', 'name' => 'List', 'config' => ['sort' => 'due']], ['id' => 'v1ab', 'type' => 'board', 'name' => 'Week']];

        $this->actingAs($me)->putJson('/views', ['scope' => 'my', 'tabs' => $tabs, 'def' => 'list'])->assertNoContent();
        $saved = app(MyTasksService::class)->state($me)['views']['my'];
        $this->assertSame(['list', 'v1ab'], $saved['tabs']->pluck('id')->all());
        $this->assertSame('due', $saved['tabs'][0]['config']['sort']);

        $this->putJson('/views', ['scope' => 'my', 'tabs' => [$tabs[1]]])->assertJsonValidationErrors('tabs'); // BR11: còn một List
        $this->putJson('/views', ['scope' => 'my', 'tabs' => [...$tabs, ['id' => 't', 'type' => 'timeline', 'name' => 'T']]])->assertJsonValidationErrors('tabs');

        $project = app(ProjectService::class)->create(User::factory()->create(), 'Team');
        $project->members()->create(['user_id' => $me->id, 'role' => ProjectMember::VIEWER]);
        $this->putJson('/views', ['scope' => (string) $project->id, 'tabs' => $tabs])->assertForbidden(); // Chỉ xem không Save view
    }

    /** Mục 1, 4, 8 (cải tiến giai đoạn 4): Delete nằm trong menu `...`, không còn chân panel; kéo giãn và toàn màn hình có trên trang. */
    public function test_detail_panel_has_delete_in_its_menu_and_no_footer(): void
    {
        $html = $this->actingAs(User::factory()->create())->get('/my-tasks')->assertOk()->getContent();

        $this->assertStringNotContainsString('Changes save automatically', $html);
        $this->assertStringNotContainsString('Delete this task?', $html);
        $this->assertMatchesRegularExpression('/role="menuitem"[^>]*text-danger[^>]*@click="close\(\); \$dispatch\(\'app-toast\'.*?\$store\.tasks\.remove\(t\)/s', $html);
        $this->assertStringContainsString('Delete task', $html);
        $this->assertStringContainsString('x-data="panelSize"', $html);
        $this->assertStringContainsString('Resize task details', $html);
        $this->assertStringContainsString('<textarea rows="1"', $html); // tiêu đề tự xuống dòng
    }

    /** Mục 3, 6, 7: cột (thứ tự, ẩn hiện, độ rộng), sort nhiều cấp và nhóm 2 tầng lưu trong config của tab, tải lại vẫn nguyên. */
    public function test_view_config_keeps_columns_sorts_and_subgroups(): void
    {
        $owner = User::factory()->create();
        $project = app(ProjectService::class)->create($owner, 'Team');
        $config = [
            'columns' => [['key' => 'due', 'show' => true, 'w' => 180], ['key' => 'assignee', 'show' => false, 'w' => 60]],
            'sort' => [['key' => 'due', 'dir' => 'desc'], ['key' => 'alpha', 'dir' => 'asc']],
            'group' => 'section', 'groupDir' => 'desc', 'subgroup' => 'assignee', 'subgroupDir' => 'asc',
        ];
        $tabs = [['id' => 'list', 'type' => 'list', 'name' => 'List', 'config' => $config]];

        $this->actingAs($owner)->putJson('/views', ['scope' => (string) $project->id, 'tabs' => $tabs])->assertNoContent();

        $saved = app(MyTasksService::class)->state($owner, $project)['views'][(string) $project->id]['tabs'][0]['config'];
        $this->assertEquals($config, $saved);
    }

    /** Mục 2: bộ chọn ngày tính "hôm nay" theo múi giờ trong Profile, không theo trình duyệt. */
    public function test_task_state_carries_the_profile_timezone_for_the_date_picker(): void
    {
        $me = User::factory()->create(['timezone' => 'America/New_York']);

        $this->assertSame('America/New_York', app(MyTasksService::class)->state($me)['tz']);
    }
}

