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

/** My tasks (UC04.01, FR09) và lưu tab (UC04.02, BR04.01). */
class MyTasksTest extends TestCase
{
    use RefreshDatabase;

    public function test_my_tasks_holds_my_tasks_everywhere_including_tasks_given_to_me(): void
    {
        $me = User::factory()->create(['name' => 'Lan']);
        $other = User::factory()->create(['name' => 'Lan']); // trùng tên: nhãn phải khác nhau
        $project = app(ProjectService::class)->create($other, 'Team');
        $project->members()->create(['user_id' => $me->id, 'role' => ProjectMember::EDITOR]);
        $make = fn (array $a) => Task::create($a + ['creator_id' => $other->id, 'title' => 'x', 'status' => Task::TODO]);
        $mine = $make(['assignee_id' => $me->id, 'title' => 'Mine', 'project_id' => $project->id]);
        $blocker = $make(['assignee_id' => $other->id, 'title' => 'Theirs', 'project_id' => $project->id]);
        $mine->blockedBy()->attach($blocker->id);
        $given = $make(['assignee_id' => $other->id, 'title' => 'Given', 'project_id' => $project->id]);
        $this->actingAs($other)->patchJson("/tasks/$given->id", ['assignee_id' => $me->id])->assertOk(); // giao thẳng vào My tasks, không chờ nhận

        $this->actingAs($me)->get('/my-tasks')->assertOk()->assertSee('window.taskState', false);
        $state = app(MyTasksService::class)->state($me);
        $this->assertEqualsCanonicalizing(['Mine', 'Theirs', 'Given'], $state['tasks']->pluck('title')->all()); // việc chặn đi kèm để tính "bị chặn"
        $this->assertCount(2, array_unique($state['people']));
        $this->assertSame('todo', $given->fresh()->status);
        $this->assertSame(['list', 'board', 'calendar', 'dashboard', 'documents', 'meetings'], $state['views']['my']['tabs']->pluck('type')->all());
    }

    public function test_tabs_are_saved_and_keep_their_keys(): void
    {
        $me = User::factory()->create();
        $this->actingAs($me)->patchJson('/views/list', ['scope' => 'my', 'config' => ['sort' => 'due']])->assertOk();
        $this->postJson('/views', ['scope' => 'my', 'tab' => ['id' => 'v1ab', 'type' => 'board', 'name' => 'Week'], 'after' => 'list'])->assertOk();
        $saved = app(MyTasksService::class)->state($me)['views']['my'];
        $this->assertSame(['list', 'v1ab'], $saved['tabs']->pluck('id')->take(2)->all());
        $this->assertSame('due', $saved['tabs'][0]['config']['sort']);

        $this->deleteJson('/views/list', ['scope' => 'my'])->assertJsonValidationErrors('tabs'); // BR04.01: còn một List
        $this->postJson('/views', ['scope' => 'my', 'tab' => ['id' => 't', 'type' => 'timeline', 'name' => 'T']])->assertJsonValidationErrors('tabs');

        $project = app(ProjectService::class)->create(User::factory()->create(), 'Team');
        $project->members()->create(['user_id' => $me->id, 'role' => ProjectMember::VIEWER]);
        $this->patchJson('/views/list', ['scope' => (string) $project->id, 'config' => ['sort' => 'due']])->assertForbidden(); // Chỉ xem không Save view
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
        $this->actingAs($owner)->patchJson('/views/list', ['scope' => (string) $project->id, 'config' => $config])->assertOk();

        $saved = app(MyTasksService::class)->state($owner, $project)['views'][(string) $project->id]['tabs'][1]['config'];
        $this->assertEquals($config, $saved);
    }

    public function test_view_config_keeps_the_hide_empty_groups_choice(): void
    {
        $owner = User::factory()->create();
        $project = app(ProjectService::class)->create($owner, 'Team');
        $config = ['group' => 'section', 'subgroup' => 'assignee', 'hideEmpty' => true, 'subHideEmpty' => false];
        $this->actingAs($owner)->patchJson('/views/list', ['scope' => (string) $project->id, 'config' => $config])->assertOk();

        $saved = app(MyTasksService::class)->state($owner, $project)['views'][(string) $project->id]['tabs'][1]['config'];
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
        $save = fn (string $key, array $config) => $this->patchJson('/views/'.$key, ['scope' => 'my', 'config' => $config]);
        $this->actingAs($me);
        $save('list', ['sort' => [], 'evil' => '<script>', 'board' => $board + ['extra' => 1]])->assertOk();
        $save('board', ['board' => $board])->assertOk();
        $save('calendar', ['zoom' => 'month', 'calendar' => ['colorBy' => 'section', 'narrowWeekends' => false, 'subtasks' => false, 'x' => 1]])->assertOk();

        $saved = app(MyTasksService::class)->state($me)['views']['my']['tabs'];
        $this->assertEquals(['sort' => [], 'board' => $board], $saved[0]['config']);
        $this->assertEquals(['board' => $board], $saved[1]['config']);
        $this->assertEquals(['zoom' => 'month', 'calendar' => ['colorBy' => 'section', 'narrowWeekends' => false, 'subtasks' => false]], $saved[2]['config']);

        $save('list', ['board' => ['cardSize' => 'huge']])->assertJsonValidationErrors('config.board.cardSize');
        $save('list', ['zoom' => 'decade'])->assertJsonValidationErrors('config.zoom');
        $save('list', ['zoom' => 'year'])->assertOk(); // G2: Quarters, Half-year, Years của Gantt
        $save('list', ['columns' => [['key' => 'due', 'show' => true, 'w' => 'wide']]])->assertJsonValidationErrors('config.columns.0.w'); // ngoài khoảng thì được đưa về khoảng, chỉ từ chối khi không phải số
    }

    /** 2026-11-05: nhóm con mở cho Board (swimlane) và Timeline; Save view rồi tải lại vẫn giữ subgroup và chiều của nó. */
    public function test_board_and_timeline_keep_their_subgroup_after_save_view(): void
    {
        $owner = User::factory()->create();
        $project = app(ProjectService::class)->create($owner, 'Team');
        $effort = $project->fields()->create(['name' => 'Effort', 'type' => 'single_select', 'position' => 2, 'options' => [Field::option('Low', '4')]]);
        $save = fn (string $key, array $config) => $this->patchJson('/views/'.$key, ['scope' => (string) $project->id, 'config' => $config]);
        $this->actingAs($owner);
        $save('board', ['group' => 'section', 'subgroup' => (string) $effort->id, 'subgroupDir' => 'desc'])->assertOk();
        $save('timeline', ['group' => (string) $effort->id, 'subgroup' => 'assignee', 'subgroupDir' => 'asc'])->assertOk();

        $configs = $project->views()->get()->keyBy('type')->map->config;
        $this->assertSame(['section', (string) $effort->id, 'desc'], [$configs['board']['group'], $configs['board']['subgroup'], $configs['board']['subgroupDir']]);
        $this->assertSame([(string) $effort->id, 'assignee', 'asc'], [$configs['timeline']['group'], $configs['timeline']['subgroup'], $configs['timeline']['subgroupDir']]);
        $save('board', ['subgroupDir' => 'sideways'])->assertJsonValidationErrors('config.subgroupDir');
    }

    /** 2026-11-29: Documents có nhóm con như List (File type › Attached by), Save view giữ cả ở Grid lẫn List. */
    public function test_documents_keep_their_subgroup_after_save_view(): void
    {
        $owner = User::factory()->create();
        $project = app(ProjectService::class)->create($owner, 'Team');
        $this->actingAs($owner);
        $this->patchJson('/views/documents', ['scope' => (string) $project->id, 'config' => ['group' => 'kind', 'subgroup' => 'by', 'layout' => 'grid']])->assertOk();

        $config = $project->views()->where('type', 'documents')->first()->config;
        $this->assertSame(['kind', 'by', 'grid'], [$config['group'], $config['subgroup'], $config['layout']]);
    }

    /** 2026-11-05: Timeline có Layout options chỉ gồm Color tasks by (cfg.timeline.colorBy), giữ khi Save view và tải lại. */
    public function test_timeline_color_by_is_saved_with_the_project_view(): void
    {
        $owner = User::factory()->create();
        $project = app(ProjectService::class)->create($owner, 'Team');
        $timeline = ['columns' => [['key' => 'due', 'show' => true]], 'colorBy' => '42', 'critical' => true, 'baseline' => '2026-11-20', 'showBaseline' => false, 'autoSchedule' => true, 'cardSize' => 'large'];
        $save = fn (array $tl) => $this->patchJson('/views/timeline', ['scope' => (string) $project->id, 'config' => ['timeline' => $tl]]);

        $this->actingAs($owner);
        $save($timeline)->assertOk();
        $config = $project->views()->where('type', 'timeline')->sole()->config;
        // khóa lạ bị bỏ; assertEquals vì cột JSON của MySQL sắp lại thứ tự khóa
        $this->assertEquals(['columns' => [['key' => 'due', 'show' => true]], 'colorBy' => '42', 'critical' => true, 'baseline' => '2026-11-20', 'showBaseline' => false, 'autoSchedule' => true], $config['timeline']); // G3, G4, G5

        // Theme color: chuỗi rỗng lưu thành null (trình duyệt đọc lại là Theme color)
        $save(['colorBy' => ''])->assertOk();
        $this->assertNull($project->views()->where('type', 'timeline')->sole()->config['timeline']['colorBy']);
        $save(['colorBy' => str_repeat('x', 41)])->assertJsonValidationErrors('config.timeline.colorBy');
        $save(['critical' => 'yes'])->assertJsonValidationErrors('config.timeline.critical');
        $save(['autoSchedule' => 'on'])->assertJsonValidationErrors('config.timeline.autoSchedule');
        $save(['baseline' => '20/11/2026'])->assertJsonValidationErrors('config.timeline.baseline');

        // 2026-11-29: kéo độ rộng Name và cột của Gantt, kẹp như List (Name 240–800, cột 80–600)
        $save(['widths' => ['name' => 5000, 'dates' => 10, 'blockedBy' => 200, 'junk' => 300]])->assertOk();
        $this->assertEquals(['name' => 800, 'dates' => 80, 'blockedBy' => 200], $project->views()->where('type', 'timeline')->sole()->config['timeline']['widths']);
        $save(['widths' => ['dates' => 'wide']])->assertJsonValidationErrors('config.timeline.widths.dates');
    }

    /** Mục 5, 9–11: Viewer đổi được panel Options ở trình duyệt nhưng không lưu được cấu hình dùng chung. */
    public function test_viewers_cannot_save_the_shared_view_config(): void
    {
        $owner = User::factory()->create();
        $viewer = User::factory()->create();
        $project = app(ProjectService::class)->create($owner, 'Team');
        $project->members()->create(['user_id' => $viewer->id, 'role' => ProjectMember::VIEWER]);
        $before = app(MyTasksService::class)->state($owner, $project)['views'][(string) $project->id];
        $tab = ['scope' => (string) $project->id, 'name' => 'Mine', 'config' => ['zoom' => 'month', 'board' => ['cardSize' => 'small']]];

        $this->actingAs($viewer)->patchJson('/views/list', $tab)->assertForbidden();

        $this->assertEquals($before, app(MyTasksService::class)->state($owner, $project)['views'][(string) $project->id]);
    }

    /** Rà soát: thẻ Board có hai `:class` thì trình duyệt bỏ cái sau, mất vạch báo chỗ thả (BR04.02). Mỗi thẻ chỉ một thuộc tính. */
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
        $tab = fn (array $config) => ['scope' => 'my', 'config' => $config];

        $this->actingAs($me)->patchJson('/views/list', $tab(['sort' => [null]]))->assertJsonValidationErrors('config.sort.0.key');
        $this->patchJson('/views/list', $tab(['sort' => [['key' => 'due', 'dir' => 'up']]]))->assertJsonValidationErrors('config.sort.0.dir');
        $this->patchJson('/views/list', $tab(['sort' => 'due']))->assertOk(); // tab cũ
        $this->patchJson('/views/list', $tab(['sort' => [['key' => 'due', 'dir' => 'desc', 'x' => 1]]]))->assertOk();
        $this->assertEquals([['key' => 'due', 'dir' => 'desc']], app(MyTasksService::class)->state($me)['views']['my']['tabs'][0]['config']['sort']);
    }

    /** Độ rộng cột kiểu Asana (chốt 2026-11-04): cột 80–600px, Name 240–800px; giá trị ngoài khoảng (tab cũ) được đưa về khoảng. */
    public function test_column_widths_are_kept_between_their_limits(): void
    {
        $me = User::factory()->create();
        $save = fn (array $config) => $this->actingAs($me)->patchJson('/views/list', ['scope' => 'my', 'config' => $config])->assertOk();
        $saved = fn () => app(MyTasksService::class)->state($me)['views']['my']['tabs'][0]['config'];

        $save(['columns' => [['key' => 'due', 'show' => true, 'w' => 60], ['key' => 'plan', 'show' => true, 'w' => 2000]], 'nameW' => 100]);
        $this->assertSame([80, 600, 240], [$saved()['columns'][0]['w'], $saved()['columns'][1]['w'], $saved()['nameW']]);

        $save(['columns' => [['key' => 'due', 'show' => true, 'w' => 250]], 'nameW' => 5000]);
        $this->assertSame([250, 800], [$saved()['columns'][0]['w'], $saved()['nameW']]);
        $this->patchJson('/views/list', ['scope' => 'my', 'config' => ['nameW' => 'wide']])->assertJsonValidationErrors('config.nameW');
    }

    /** Dòng tổng ở hàng Add task (như Asana): cách tính theo cột và Hide subtask totals lưu theo view; cách tính lạ bị từ chối. */
    public function test_section_totals_are_saved_with_the_view(): void
    {
        $me = User::factory()->create();
        $tab = fn (array $config) => ['scope' => 'my', 'config' => $config];

        $this->actingAs($me)->patchJson('/views/list', $tab(['totals' => ['actual' => 'avg', '12' => 'max'], 'subTotals' => false]))->assertOk();
        $config = app(MyTasksService::class)->state($me)['views']['my']['tabs'][0]['config'];
        $this->assertEquals(['actual' => 'avg', '12' => 'max'], $config['totals']);
        $this->assertFalse($config['subTotals']);
        $this->patchJson('/views/list', $tab(['totals' => ['actual' => 'median']]))->assertJsonValidationErrors('config.totals.actual');
    }
}
