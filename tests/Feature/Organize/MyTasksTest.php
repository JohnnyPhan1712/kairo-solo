<?php

namespace Tests\Feature\Organize;

use App\Models\Field;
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
        $make(['assignee_id' => $me->id, 'title' => 'Pending', 'project_id' => $project->id, 'status' => Task::PENDING]);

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
            'columns' => [['key' => 'due', 'show' => true, 'w' => 180], ['key' => 'assignee', 'show' => false, 'w' => 90]],
            'nameW' => 420,
            'sort' => [['key' => 'due', 'dir' => 'desc'], ['key' => 'alpha', 'dir' => 'asc']],
            'group' => 'section', 'groupDir' => 'desc', 'subgroup' => 'assignee', 'subgroupDir' => 'asc',
        ];
        $tabs = [['id' => 'list', 'type' => 'list', 'name' => 'List', 'config' => $config]];

        $this->actingAs($owner)->putJson('/views', ['scope' => (string) $project->id, 'tabs' => $tabs])->assertNoContent();

        $saved = app(MyTasksService::class)->state($owner, $project)['views'][(string) $project->id]['tabs'][0]['config'];
        $this->assertEquals($config, $saved);
    }

    public function test_view_config_keeps_the_hide_empty_groups_choice(): void
    {
        $owner = User::factory()->create();
        $project = app(ProjectService::class)->create($owner, 'Team');
        $config = ['group' => 'section', 'subgroup' => 'assignee', 'hideEmpty' => true, 'subHideEmpty' => false];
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

    /** Mục 9–11: config chỉ giữ các khóa đã định (cfg.board theo 9.4, cfg.timeline, cfg.calendar), giá trị sai bị từ chối. */
    public function test_view_config_keeps_only_known_keys(): void
    {
        $me = User::factory()->create();
        $board = ['cardSize' => 'small', 'colorColumns' => false, 'wrapTaskName' => false, 'subtasks' => 'expanded', 'fields' => [['key' => 'due', 'show' => false]]];
        $tabs = [
            ['id' => 'list', 'type' => 'list', 'name' => 'List', 'config' => ['sort' => [], 'evil' => '<script>', 'board' => $board + ['extra' => 1]]],
            ['id' => 'board', 'type' => 'board', 'name' => 'Board', 'config' => ['board' => $board]],
            ['id' => 'cal', 'type' => 'calendar', 'name' => 'Calendar', 'config' => ['zoom' => 'month', 'calendar' => ['colorBy' => 'section', 'narrowWeekends' => false, 'x' => 1]]],
        ];

        $this->actingAs($me)->putJson('/views', ['scope' => 'my', 'tabs' => $tabs])->assertNoContent();

        $saved = app(MyTasksService::class)->state($me)['views']['my']['tabs'];
        $this->assertEquals(['sort' => [], 'board' => $board], $saved[0]['config']);
        $this->assertEquals(['board' => $board], $saved[1]['config']);
        $this->assertEquals(['zoom' => 'month', 'calendar' => ['colorBy' => 'section', 'narrowWeekends' => false]], $saved[2]['config']);

        $bad = fn (array $config) => [['id' => 'list', 'type' => 'list', 'name' => 'List', 'config' => $config]];
        $this->putJson('/views', ['scope' => 'my', 'tabs' => $bad(['board' => ['cardSize' => 'huge']])])->assertJsonValidationErrors('tabs.0.config.board.cardSize');
        $this->putJson('/views', ['scope' => 'my', 'tabs' => $bad(['zoom' => 'year'])])->assertJsonValidationErrors('tabs.0.config.zoom');
        $this->putJson('/views', ['scope' => 'my', 'tabs' => $bad(['columns' => [['key' => 'due', 'show' => true, 'w' => 'wide']]])])->assertJsonValidationErrors('tabs.0.config.columns.0.w'); // ngoài khoảng thì được đưa về khoảng, chỉ từ chối khi không phải số
    }

    /** 2026-11-05: nhóm con mở cho Board (swimlane) và Timeline; Save view rồi tải lại vẫn giữ subgroup và chiều của nó. */
    public function test_board_and_timeline_keep_their_subgroup_after_save_view(): void
    {
        $owner = User::factory()->create();
        $project = app(ProjectService::class)->create($owner, 'Team');
        $effort = $project->fields()->create(['name' => 'Effort', 'type' => 'single_select', 'position' => 2, 'options' => [Field::option('Low', '4')]]);
        $tabs = [
            ['id' => 'list', 'type' => 'list', 'name' => 'List', 'config' => []],
            ['id' => 'board', 'type' => 'board', 'name' => 'Board', 'config' => ['group' => 'section', 'subgroup' => (string) $effort->id, 'subgroupDir' => 'desc']],
            ['id' => 'tl', 'type' => 'timeline', 'name' => 'Timeline', 'config' => ['group' => (string) $effort->id, 'subgroup' => 'assignee', 'subgroupDir' => 'asc']],
        ];

        $this->actingAs($owner)->putJson('/views', ['scope' => (string) $project->id, 'tabs' => $tabs])->assertNoContent();

        $configs = $project->views()->get()->keyBy('type')->map->config;
        $this->assertSame(['section', (string) $effort->id, 'desc'], [$configs['board']['group'], $configs['board']['subgroup'], $configs['board']['subgroupDir']]);
        $this->assertSame([(string) $effort->id, 'assignee', 'asc'], [$configs['timeline']['group'], $configs['timeline']['subgroup'], $configs['timeline']['subgroupDir']]);
        $this->putJson('/views', ['scope' => (string) $project->id, 'tabs' => [$tabs[0], ['id' => 'b', 'type' => 'board', 'name' => 'Board', 'config' => ['subgroupDir' => 'sideways']]]])
            ->assertJsonValidationErrors('tabs.1.config.subgroupDir');
    }

    /** 2026-11-05: Timeline có Layout options chỉ gồm Color tasks by (cfg.timeline.colorBy), giữ khi Save view và tải lại. */
    public function test_timeline_color_by_is_saved_with_the_project_view(): void
    {
        $owner = User::factory()->create();
        $project = app(ProjectService::class)->create($owner, 'Team');
        $timeline = ['columns' => [['key' => 'due', 'show' => true]], 'colorBy' => '42', 'cardSize' => 'large'];
        $tabs = fn (array $tl) => [
            ['id' => 'list', 'type' => 'list', 'name' => 'List', 'config' => []],
            ['id' => 'tl', 'type' => 'timeline', 'name' => 'Timeline', 'config' => ['timeline' => $tl]],
        ];

        $this->actingAs($owner)->putJson('/views', ['scope' => (string) $project->id, 'tabs' => $tabs($timeline)])->assertNoContent();
        $config = $project->views()->where('type', 'timeline')->sole()->config;
        // khóa lạ bị bỏ; assertEquals vì cột JSON của MySQL sắp lại thứ tự khóa
        $this->assertEquals(['columns' => [['key' => 'due', 'show' => true]], 'colorBy' => '42'], $config['timeline']);

        // Theme color: chuỗi rỗng lưu thành null (trình duyệt đọc lại là Theme color)
        $this->putJson('/views', ['scope' => (string) $project->id, 'tabs' => $tabs(['colorBy' => ''])])->assertNoContent();
        $this->assertNull($project->views()->where('type', 'timeline')->sole()->config['timeline']['colorBy']);
        $this->putJson('/views', ['scope' => (string) $project->id, 'tabs' => $tabs(['colorBy' => str_repeat('x', 41)])])
            ->assertJsonValidationErrors('tabs.1.config.timeline.colorBy');
    }

    /** Mục 5, 9–11: Viewer đổi được panel Options ở trình duyệt nhưng không lưu được cấu hình dùng chung. */
    public function test_viewers_cannot_save_the_shared_view_config(): void
    {
        $owner = User::factory()->create();
        $viewer = User::factory()->create();
        $project = app(ProjectService::class)->create($owner, 'Team');
        $project->members()->create(['user_id' => $viewer->id, 'role' => ProjectMember::VIEWER]);
        $before = app(MyTasksService::class)->state($owner, $project)['views'][(string) $project->id];
        $tabs = [['id' => 'list', 'type' => 'list', 'name' => 'Mine', 'config' => ['zoom' => 'month', 'board' => ['cardSize' => 'small']]]];

        $this->actingAs($viewer)->putJson('/views', ['scope' => (string) $project->id, 'tabs' => $tabs])->assertForbidden();

        $this->assertEquals($before, app(MyTasksService::class)->state($owner, $project)['views'][(string) $project->id]);
    }

    /** Rà soát: thẻ Board có hai `:class` thì trình duyệt bỏ cái sau, mất vạch báo chỗ thả (BR22). Mỗi thẻ chỉ một thuộc tính. */
    public function test_rendered_views_have_no_duplicate_attributes(): void
    {
        $me = User::factory()->create();
        $project = app(ProjectService::class)->create($me, 'Team');

        foreach (['/my-tasks', '/projects/'.$project->id] as $url) {
            $html = $this->actingAs($me)->get($url)->assertOk()->getContent();
            $dupes = [];
            $html = preg_replace('#<(script|style)\b.*?</\1>#s', '', $html);
            preg_match_all('/<[a-zA-Z][\w-]*((?:\s+[^\s=>"\']+(?:="[^"]*"|=\'[^\']*\')?)*)\s*\/?>/', $html, $tags);
            foreach ($tags[1] as $attrs) {
                preg_match_all('/\s+([^\s=>"\']+)(?:="[^"]*"|=\'[^\']*\')?/', $attrs, $names);
                $names = array_map(fn ($n) => preg_replace('/^:/', 'x-bind:', $n), preg_grep('/^[@:a-zA-Z][\w:.@-]*$/', $names[1]));
                array_push($dupes, ...array_keys(array_filter(array_count_values($names), fn ($n) => $n > 1)));
            }
            $this->assertSame([], array_values(array_unique($dupes)), $url);
        }
    }

    /** Rà soát: sort phải là các luật { key, dir } (một luật null làm hỏng List của cả dự án); độ rộng cột trong khoảng ở test bên dưới. */
    public function test_sort_rules_must_have_a_key_and_a_direction(): void
    {
        $me = User::factory()->create();
        $tab = fn (array $config) => ['scope' => 'my', 'tabs' => [['id' => 'list', 'type' => 'list', 'name' => 'List', 'config' => $config]]];

        $this->actingAs($me)->putJson('/views', $tab(['sort' => [null]]))->assertJsonValidationErrors('tabs.0.config.sort.0.key');
        $this->putJson('/views', $tab(['sort' => [['key' => 'due', 'dir' => 'up']]]))->assertJsonValidationErrors('tabs.0.config.sort.0.dir');
        $this->putJson('/views', $tab(['sort' => 'due']))->assertNoContent(); // tab cũ
        $this->putJson('/views', $tab(['sort' => [['key' => 'due', 'dir' => 'desc', 'x' => 1]]]))->assertNoContent();
        $this->assertEquals([['key' => 'due', 'dir' => 'desc']], app(MyTasksService::class)->state($me)['views']['my']['tabs'][0]['config']['sort']);
    }

    /** Độ rộng cột kiểu Asana (chốt 2026-11-04): cột 80–600px, Name 240–800px; giá trị ngoài khoảng (tab cũ) được đưa về khoảng. */
    public function test_column_widths_are_kept_between_their_limits(): void
    {
        $me = User::factory()->create();
        $save = fn (array $config) => $this->actingAs($me)->putJson('/views', ['scope' => 'my', 'tabs' => [['id' => 'list', 'type' => 'list', 'name' => 'List', 'config' => $config]]])->assertNoContent();
        $saved = fn () => app(MyTasksService::class)->state($me)['views']['my']['tabs'][0]['config'];

        $save(['columns' => [['key' => 'due', 'show' => true, 'w' => 60], ['key' => 'plan', 'show' => true, 'w' => 2000]], 'nameW' => 100]);
        $this->assertSame([80, 600, 240], [$saved()['columns'][0]['w'], $saved()['columns'][1]['w'], $saved()['nameW']]);

        $save(['columns' => [['key' => 'due', 'show' => true, 'w' => 250]], 'nameW' => 5000]);
        $this->assertSame([250, 800], [$saved()['columns'][0]['w'], $saved()['nameW']]);
        $this->putJson('/views', ['scope' => 'my', 'tabs' => [['id' => 'list', 'type' => 'list', 'name' => 'List', 'config' => ['nameW' => 'wide']]]])
            ->assertJsonValidationErrors('tabs.0.config.nameW');
    }
}

