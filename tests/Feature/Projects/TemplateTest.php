<?php

namespace Tests\Feature\Projects;

use App\Http\Controllers\TemplateController;
use App\Models\Field;
use App\Models\ProjectMember;
use App\Models\ProjectTemplate;
use App\Models\User;
use App\Services\AuditService;
use App\Services\MyTasksService;
use App\Services\ProjectService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Mẫu dự án, mẫu thuộc tính do người dùng tự lưu (2026-11-05, thay BR04.12 mẫu cố định và thư viện field cố định của FR16). */
class TemplateTest extends TestCase
{
    use RefreshDatabase;

    private User $me;

    protected function setUp(): void
    {
        parent::setUp();
        $this->me = User::factory()->create();
        $this->actingAs($this->me);
    }

    /** Một dự án đã dựng: 3 section, field Effort, 2 mốc, tab Board nhóm theo Effort, Timeline tô màu theo Effort, Page ghim. */
    private function builtProject()
    {
        $project = app(ProjectService::class)->create($this->me, 'IS207');
        $section = $project->fields()->where('system_key', Field::SECTION)->sole();
        $section->update(['options' => [Field::option('Backlog', '2'), Field::option('Doing', '3'), Field::option('Done', '4')]]);
        $effort = $project->fields()->create(['name' => 'Effort', 'type' => 'single_select', 'position' => 2,
            'options' => [Field::option('Low', '4'), Field::option('High', '1')]]);
        $low = $effort->options[0]['id'];
        foreach (['Proposal', 'Final defense'] as $i => $title) {
            $project->tasks()->create(['creator_id' => $this->me->id, 'title' => $title, 'status' => 'todo', 'is_milestone' => true,
                'position' => $i, 'due_at' => now()->addWeeks($i + 1), 'field_values' => [$section->id => $section->options[0]['id']]]);
        }
        $project->tasks()->create(['creator_id' => $this->me->id, 'title' => 'A normal task', 'status' => 'todo', 'position' => 9]);
        $id = (string) $effort->id;
        $project->views()->delete();
        $project->views()->createMany([
            ['name' => 'List', 'type' => 'list', 'position' => 0, 'is_default' => false, 'config' => ['key' => 'l', 'columns' => [['key' => $id, 'show' => true, 'w' => 120]], 'filters' => [$id => [$low]], 'page' => 99]],
            ['name' => 'Sprint board', 'type' => 'board', 'position' => 1, 'is_default' => true, 'config' => ['key' => 'b', 'group' => $id, 'subgroup' => 'section']],
            ['name' => 'Timeline', 'type' => 'timeline', 'position' => 2, 'is_default' => false, 'config' => ['key' => 't', 'timeline' => ['colorBy' => $id]]],
        ]);

        return [$project, $effort];
    }

    public function test_a_project_saved_as_a_template_rebuilds_its_structure_in_a_new_project(): void
    {
        [$source, $effort] = $this->builtProject();

        $tpl = $this->postJson("/projects/$source->id/template", ['name' => 'Course project'])->assertCreated()
            ->assertJson(['name' => 'Course project', 'sections' => ['Backlog', 'Doing', 'Done'], 'fields' => ['Effort'], 'milestones' => ['Proposal', 'Final defense']])->json('id');
        $this->get('/projects/new')->assertOk()->assertSee('Course project');

        $card = TemplateController::presentProject(ProjectTemplate::find($tpl));
        $this->assertSame([null, ['Backlog', 'Doing', 'Done'], ['Proposal', 'Final defense'], ['List', 'Sprint board', 'Timeline']],
            [$card['used'], array_column($card['preview'], 'name'), array_column($card['preview'][0]['rows'], 'title'), $card['views']]); // BR04.14
        // work_days, views là của mẫu: gửi kèm cũng bỏ qua; màu thì nhận
        $url = $this->postJson('/projects', ['name' => 'IS208', 'template' => (string) $tpl, 'color' => 9, 'work_days' => 'business', 'views' => ['timesheets']])->assertCreated()->json('url');
        $this->assertNotNull(ProjectTemplate::find($tpl)->used_at);
        $new = $this->me->projects()->where('name', 'IS208')->sole();
        $this->get($url)->assertOk();
        $this->assertSame([9, 'all', false], [$new->route_color, $new->work_days, $new->time_tracking]);

        $section = $new->fields()->where('system_key', Field::SECTION)->sole();
        $this->assertSame(['Backlog', 'Doing', 'Done'], array_column($section->options, 'name'));
        $this->assertSame(1, $new->fields()->where('system_key', Field::POINTS)->count());
        $copy = $new->fields()->where('name', 'Effort')->sole();
        $this->assertNotSame($effort->id, $copy->id);
        $this->assertSame(array_column($effort->options, 'id'), array_column($copy->options, 'id')); // id option giữ nguyên
        $this->assertNull($copy->format);
        // Mốc chưa có hạn, việc thường không chép, người tạo là Chủ dự án
        $this->assertSame(['Final defense', 'Proposal'], $new->tasks()->orderBy('title')->pluck('title')->all());
        $this->assertSame(0, $new->tasks()->whereNotNull('due_at')->count());
        $this->assertSame(ProjectMember::OWNER, $new->roleOf($this->me));
        // Tab và cấu hình: id field cũ đổi sang id mới, Page ghim của dự án gốc bỏ
        $views = $new->views()->orderBy('position')->get();
        $this->assertSame(['Overview', 'List', 'Sprint board', 'Timeline'], $views->pluck('name')->all()); // mẫu không có Overview (lưu trước BR04.07) được thêm
        $views = $views->slice(1)->values();
        $this->assertTrue($views[1]->is_default);
        $id = (string) $copy->id;
        // assertEquals: cột JSON của MySQL sắp lại thứ tự khóa
        $this->assertEquals([[['key' => $id, 'show' => true, 'w' => 120]], [$id => [$copy->options[0]['id']]]], [$views[0]->config['columns'], $views[0]->config['filters']]);
        $this->assertArrayNotHasKey('page', $views[0]->config);
        $this->assertSame([$id, 'section', $id], [$views[1]->config['group'], $views[1]->config['subgroup'], $views[2]->config['timeline']['colorBy']]);

        // Không giữ liên kết: sửa dự án gốc hay xóa mẫu không đổi dự án mới
        $effort->update(['name' => 'Size']);
        $this->deleteJson("/project-templates/$tpl")->assertNoContent();
        $this->assertSame('Effort', $copy->fresh()->name);
    }

    /** 2026-12-01, như Asana: mẫu giữ Time tracking (Budget, đơn giá không); mẫu lưu trước đó vẫn tắt. */
    public function test_a_template_keeps_time_tracking(): void
    {
        [$source] = $this->builtProject();
        $source->update(['time_tracking' => true]);
        $tpl = $this->postJson("/projects/$source->id/template", ['name' => 'Tracked'])->assertCreated()->json('id');
        $old = $this->me->projectTemplates()->create(['name' => 'Old', 'content' => array_diff_key(ProjectTemplate::find($tpl)->content, ['time_tracking' => 1])]);

        $this->postJson('/projects', ['name' => 'A', 'template' => (string) $tpl])->assertCreated();
        $this->postJson('/projects', ['name' => 'B', 'template' => (string) $old->id])->assertCreated();
        $this->assertSame([true, false], [$this->me->projects()->where('name', 'A')->sole()->time_tracking, $this->me->projects()->where('name', 'B')->sole()->time_tracking]);
    }

    public function test_saving_again_under_the_same_name_replaces_the_template(): void
    {
        [$source] = $this->builtProject();
        $this->postJson("/projects/$source->id/template", ['name' => 'Course project'])->assertCreated();
        app(AuditService::class)->batch(fn () => $source->tasks()->where('is_milestone', true)->orderBy('position')->first()->delete());

        $this->postJson("/projects/$source->id/template", ['name' => 'course PROJECT '])->assertOk()->assertJsonPath('milestones', ['Final defense']);
        $this->assertSame(1, ProjectTemplate::count());
        $this->postJson("/projects/$source->id/template", ['name' => str_repeat('x', 101)])->assertJsonValidationErrors('name');
    }

    public function test_templates_are_personal(): void
    {
        [$source] = $this->builtProject();
        $tpl = $this->postJson("/projects/$source->id/template", ['name' => 'Mine'])->json('id');
        $viewer = User::factory()->create();
        $source->members()->create(['user_id' => $viewer->id, 'role' => ProjectMember::VIEWER]);
        $stranger = User::factory()->create();

        // Người khác không dùng, không xóa được mẫu của tôi, cũng không thấy nó
        $this->actingAs($viewer)->postJson('/projects', ['name' => 'X', 'template' => (string) $tpl])->assertJsonValidationErrors('template');
        $this->deleteJson("/project-templates/$tpl")->assertNotFound();
        $this->get('/projects')->assertDontSee('Mine');
        // Thành viên Chỉ xem vẫn lưu được cấu trúc dự án thành mẫu của mình; người ngoài thì không
        $this->postJson("/projects/$source->id/template", ['name' => 'From the team'])->assertCreated();
        $this->actingAs($stranger)->postJson("/projects/$source->id/template", ['name' => 'Copy'])->assertForbidden();
        $this->assertSame(1, $viewer->projectTemplates()->count());
    }

    public function test_the_built_in_course_template_is_gone_and_blank_still_works(): void
    {
        $this->postJson('/projects', ['name' => 'Old way', 'template' => 'course'])->assertJsonValidationErrors('template');
        $this->postJson('/projects', ['name' => 'Fresh', 'template' => 'blank'])->assertCreated();
        $project = $this->me->projects()->where('name', 'Fresh')->sole();
        $this->assertSame(Field::PROJECT_SECTIONS, array_column($project->fields()->where('system_key', Field::SECTION)->sole()->options, 'name'));
        $this->assertSame(9, $project->views()->count());
        $this->assertSame(0, $project->tasks()->count());
        $this->get('/projects')->assertOk()->assertDontSee('For a class group project');
    }

    public function test_saved_fields_replace_the_built_in_library(): void
    {
        $effort = ['name' => 'Effort', 'type' => 'single_select', 'options' => [['id' => 'lo', 'name' => 'Low', 'color' => 4], ['name' => 'High', 'color' => 1]]];

        $this->postJson('/field-templates', $effort)->assertCreated()->assertJson(['lib' => 'effort', 'name' => 'Effort', 'hint' => 'Low, High']);
        $this->postJson('/field-templates', ['name' => 'EFFORT', 'type' => 'number'])->assertOk()->assertJson(['name' => 'EFFORT', 'type' => 'number', 'options' => []]);
        $this->postJson('/field-templates', $effort)->assertOk();
        $this->postJson('/field-templates', ['name' => 'Story points', 'type' => 'number'])->assertJsonValidationErrors('name');
        $this->postJson('/field-templates', ['name' => 'Bad', 'type' => 'single_select', 'options' => [['name' => 'x', 'color' => 17]]])->assertJsonValidationErrors('options.0.color');

        // Add field > Saved fields của My tasks và mọi dự án: chỉ mẫu của tôi, không còn Course, Task type, Labels
        $library = app(MyTasksService::class)->state($this->me)['library'];
        $this->assertSame(['Effort'], $library->pluck('name')->all());
        $this->assertSame(['lo', 'Low', 4], [$library[0]['options'][0]['id'], $library[0]['options'][0]['name'], $library[0]['options'][0]['color']]);
        $this->assertSame([], app(MyTasksService::class)->state(User::factory()->create())['library']->all());

        // Dùng lại ở một dự án khác: tạo field bình thường từ mẫu
        $project = app(ProjectService::class)->create($this->me, 'IS208');
        $this->postJson('/fields', ['name' => 'Effort', 'type' => 'single_select', 'options' => $library[0]['options'], 'project_id' => $project->id])->assertCreated();

        // Định dạng số đi theo mẫu field và mẫu dự án (2026-11-30)
        $format = ['kind' => 'percent', 'decimals' => 1];
        $this->postJson('/field-templates', ['name' => 'Done', 'type' => 'number', 'format' => $format])->assertCreated()->assertJsonPath('format.kind', 'percent');
        $this->postJson('/fields', ['name' => 'Done', 'type' => 'number', 'format' => $format, 'project_id' => $project->id])->assertCreated();
        $tpl = $this->postJson("/projects/$project->id/template", ['name' => 'With format'])->assertCreated()->json('id');
        $this->postJson('/projects', ['name' => 'IS209', 'template' => (string) $tpl])->assertCreated();
        $this->assertEquals($format, $this->me->projects()->where('name', 'IS209')->sole()->fields()->where('name', 'Done')->sole()->format);
        $this->me->fieldTemplates()->where('name', 'Done')->delete();

        $id = $library[0]['id'];
        $this->actingAs(User::factory()->create())->deleteJson("/field-templates/$id")->assertNotFound();
        $this->actingAs($this->me)->deleteJson("/field-templates/$id")->assertNoContent();
        $this->assertSame(0, $this->me->fieldTemplates()->count());
    }
}
