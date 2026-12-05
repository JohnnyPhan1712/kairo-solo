<?php

namespace Tests\Feature\Organize;

use App\Models\Field;
use App\Models\Project;
use App\Models\ProjectMember;
use App\Models\Task;
use App\Models\TimeEntry;
use App\Models\User;
use App\Services\AuditService;
use App\Services\CsvService;
use App\Services\ProjectService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Export CSV của view List (UC13.11; FR17, BR13.13): trình duyệt gửi id theo thứ tự đang hiện và khóa cột, máy chủ dựng tệp. */
class CsvExportTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private User $editor;

    private User $viewer;

    private Project $project;

    private Task $alpha;

    private Task $beta;

    private Task $gamma;

    private string $points;

    private Field $labels;

    protected function setUp(): void
    {
        parent::setUp();
        [$this->owner, $this->editor, $this->viewer] = User::factory()->count(3)->create(['timezone' => 'Asia/Ho_Chi_Minh'])->all();
        $this->owner->update(['name' => 'Owner']);
        $this->editor->update(['name' => '@Lan']); // tên bắt đầu như công thức
        $this->viewer->update(['name' => 'Viewer']);
        $this->project = app(ProjectService::class)->create($this->owner, 'Demo Project');
        $this->project->members()->createMany([
            ['user_id' => $this->editor->id, 'role' => ProjectMember::EDITOR],
            ['user_id' => $this->viewer->id, 'role' => ProjectMember::VIEWER],
        ]);
        $this->points = (string) $this->project->fields()->where('system_key', Field::POINTS)->value('id');
        $this->labels = $this->project->fields()->create(['name' => 'Labels', 'type' => 'multi_select', 'position' => 5,
            'options' => [Field::option('UI'), Field::option('API')]]);
        $section = $this->project->fields()->where('system_key', Field::SECTION)->sole();

        $make = fn (array $a) => $this->project->tasks()->create($a + ['creator_id' => $this->owner->id, 'status' => Task::TODO]);
        $this->alpha = $make(['title' => 'Alpha', 'assignee_id' => $this->editor->id, 'position' => 1,
            'start_date' => '2026-11-01', 'due_at' => '2026-11-02 16:59:59', // hạn cả ngày 2/11 giờ Việt Nam
            'field_values' => [$section->id => $section->options[0]['id'], $this->points => 3,
                $this->labels->id => array_column($this->labels->options, 'id')]]);
        $this->beta = $make(['title' => '=Beta', 'assignee_id' => $this->editor->id, 'position' => 2]);
        $this->gamma = $make(['title' => 'Gamma, "quoted"', 'position' => 3, 'due_at' => '2026-11-03 02:30:00',
            'status' => Task::DONE, 'completed_at' => '2026-11-01 01:00:00']);
        $this->project->tasks()->create(['creator_id' => $this->owner->id, 'parent_id' => $this->alpha->id, 'title' => 'Sub one',
            'assignee_id' => $this->owner->id, 'status' => Task::TODO]);
    }

    /** Các dòng của tệp (bỏ BOM), mỗi dòng là mảng ô. */
    private function rows(array $params, int $status = 200): array
    {
        $csv = $this->post('/tasks/export', $params)->assertStatus($status)->getContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $csv);

        return array_map('str_getcsv', explode("\r\n", substr($csv, 3)));
    }

    private function q(array $params): array
    {
        return $params + ['project' => $this->project->id, 'rows' => 'view', 'columns' => 'shown', 'subtasks' => 0];
    }

    public function test_current_view_keeps_the_order_and_shown_columns_without_planned(): void
    {
        $this->actingAs($this->viewer); // Chỉ xem cũng xuất được

        $rows = $this->rows($this->q(['ids' => "{$this->gamma->id},{$this->beta->id},{$this->alpha->id}",
            'cols' => "assignee,due,plan,{$this->points},{$this->labels->id}"]));

        $this->assertSame([
            ['Name', 'Assignee', 'Due date', 'Story points', 'Labels'],
            ['Gamma, "quoted"', '', '2026-11-03T09:30', '', ''],
            ["'=Beta", "'@Lan", '', '', ''],
            ['Alpha', "'@Lan", '2026-11-01/2026-11-02', '3', 'UI; API'],
        ], $rows);
    }

    public function test_grouped_view_adds_the_group_column_and_subtasks_take_their_parents_group(): void
    {
        $this->actingAs($this->owner);

        $rows = $this->rows($this->q(['ids' => "{$this->alpha->id},{$this->gamma->id}", 'cols' => 'due', 'subtasks' => 1,
            'group' => 'Section', 'gn' => json_encode(['To do', '=Done']), 'gi' => '0,1']));

        $this->assertSame([
            ['Name', 'Section', 'Due date', 'Parent task'],
            ['Alpha', 'To do', '2026-11-01/2026-11-02', ''],
            ['Sub one', 'To do', '', 'Alpha'],
            ['Gamma, "quoted"', "'=Done", '2026-11-03T09:30', ''], // tên nhóm cũng được chặn công thức
        ], $rows);
        $this->post('/tasks/export', $this->q(['ids' => '', 'group' => 'Section', 'gn' => '{"a":1}', 'gi' => '0']))->assertStatus(422);
    }

    public function test_file_name_type_and_empty_export(): void
    {
        $this->actingAs($this->editor);
        $res = $this->post('/tasks/export', $this->q(['ids' => '', 'cols' => 'due']))->assertOk()
            ->assertHeader('Content-Type', 'text/csv; charset=UTF-8');
        $this->assertMatchesRegularExpression('/attachment; filename="demo-project-\d{4}-\d{2}-\d{2}\.csv"/', $res->headers->get('Content-Disposition'));

        $this->assertSame([['Name', 'Due date']], $this->rows($this->q(['ids' => '', 'cols' => 'due']))); // UC13.11 2a
    }

    public function test_all_tasks_adds_what_the_view_hides_and_never_what_the_user_cannot_see(): void
    {
        $other = app(ProjectService::class)->create($this->owner, 'Other');
        $secret = $other->tasks()->create(['creator_id' => $this->owner->id, 'title' => 'Secret', 'status' => Task::TODO]);
        $personal = Task::create(['creator_id' => $this->owner->id, 'assignee_id' => $this->owner->id, 'title' => 'Mine', 'status' => Task::TODO]);
        $gone = $this->project->tasks()->create(['creator_id' => $this->owner->id, 'title' => 'Gone', 'status' => Task::TODO]);
        $this->actingAs($this->owner);
        app(AuditService::class)->batch(fn () => $gone->delete());

        $this->actingAs($this->editor);
        $ids = "{$this->gamma->id},$secret->id,$personal->id,$gone->id";
        $this->assertSame(['Name', 'Gamma, "quoted"'], array_column($this->rows($this->q(['ids' => $ids, 'cols' => ''])), 0));
        $this->assertSame(['Name', 'Gamma, "quoted"', 'Alpha', "'=Beta"],
            array_column($this->rows($this->q(['ids' => $ids, 'cols' => '', 'rows' => 'all'])), 0));
    }

    public function test_all_columns_follow_the_view_order_then_the_rest(): void
    {
        $this->actingAs($this->editor);

        $head = $this->rows($this->q(['ids' => (string) $this->alpha->id, 'cols' => "due,{$this->labels->id}", 'columns' => 'all']))[0];

        $this->assertSame(['Name', 'Due date', 'Labels', 'Assignee', 'Estimated time (hours)', 'Created by', 'Created on', 'Last modified on', 'Completed on',
            'Blocked by', 'Blocking', 'Attachments', 'Section', 'Story points'], $head);
    }

    public function test_subtasks_get_their_own_rows_with_the_parent_task(): void
    {
        $this->actingAs($this->editor);

        $rows = $this->rows($this->q(['ids' => "{$this->alpha->id},{$this->gamma->id}", 'cols' => 'assignee,completed', 'subtasks' => 1]));

        $this->assertSame([
            ['Name', 'Assignee', 'Completed on', 'Parent task'],
            ['Alpha', "'@Lan", '', ''],
            ['Sub one', 'Owner', '', 'Alpha'],
            ['Gamma, "quoted"', '', '2026-11-01T08:00', ''],
        ], $rows);
    }

    public function test_my_tasks_export_has_my_columns_only(): void
    {
        $personal = Task::create(['creator_id' => $this->editor->id, 'assignee_id' => $this->editor->id, 'title' => 'Read notes', 'status' => Task::TODO, 'my_position' => 9]);
        $this->actingAs($this->editor);

        $rows = $this->rows((['rows' => 'all', 'columns' => 'shown', 'subtasks' => 0,
            'ids' => "$personal->id,{$this->alpha->id}", 'cols' => "projects,visibility,plan,assignee,{$this->points}"]));

        // Assignee và field của dự án không phải cột của My tasks
        $this->assertSame([['Name', 'Project', 'Task visibility'], ['Read notes', '', 'Only me'], ['Alpha', 'Demo Project', 'Project members'], ["'=Beta", 'Demo Project', 'Project members']], $rows); // Beta (giao cho tôi) nay cũng ở My tasks
    }

    public function test_my_tasks_export_has_my_subtasks_once(): void
    {
        $own = Task::create(['creator_id' => $this->owner->id, 'assignee_id' => $this->owner->id, 'title' => 'Own', 'status' => Task::TODO]);
        $ownSub = Task::create(['creator_id' => $this->owner->id, 'assignee_id' => $this->owner->id, 'parent_id' => $own->id, 'title' => 'Own sub', 'status' => Task::TODO]);
        $sub = Task::where('title', 'Sub one')->sole(); // việc con mình phụ trách, việc cha (Alpha) của người khác
        $this->actingAs($this->owner);
        $q = ['rows' => 'view', 'columns' => 'shown', 'ids' => "$sub->id,$own->id,$ownSub->id", 'cols' => 'visibility'];

        // My tasks hiện việc con mình phụ trách thành dòng riêng (BR02.09) nên tệp cũng có
        $this->assertSame([['Name', 'Task visibility'], ['Sub one', 'See parent'], ['Own', 'Only me'], ['Own sub', 'See parent']],
            $this->rows($q + ['subtasks' => 0]));
        // Include subtasks: việc con của việc mình nằm dưới việc cha, không lặp; việc con lẻ ghi việc cha của nó
        $this->assertSame([['Name', 'Task visibility', 'Parent task'], ['Sub one', 'See parent', 'Alpha'], ['Own', 'Only me', ''], ['Own sub', 'See parent', 'Own']],
            $this->rows($q + ['subtasks' => 1]));
        // việc cha bị bộ lọc bỏ thì việc con vẫn có dòng riêng
        $this->assertSame([['Name', 'Task visibility', 'Parent task'], ['Own sub', 'See parent', 'Own']],
            $this->rows(['ids' => (string) $ownSub->id, 'subtasks' => 1] + $q));
    }

    /** BR07.01, D12: cột Actual time (giờ dạng số) chỉ có khi dự án bật Time tracking, chỉ tính giờ ghi cho dự án này. */
    public function test_actual_time_is_exported_only_for_projects_with_time_tracking(): void
    {
        $sub = $this->alpha->subtasks()->sole();
        $log = fn (Task $t, int $minutes) => TimeEntry::create(['task_id' => $t->id, 'project_id' => $this->project->id, 'user_id' => $this->editor->id,
            'minutes' => $minutes, 'spent_on' => '2026-11-01']);
        [$log($this->alpha, 60), $log($this->alpha, 30), $log($sub, 15)];
        $q = $this->q(['ids' => (string) $this->alpha->id, 'cols' => 'actual', 'subtasks' => 1]);

        $this->actingAs($this->owner);
        $this->assertNotContains('Actual time (hours)', $this->rows(['columns' => 'all'] + $q)[0]);
        $this->project->update(['time_tracking' => true]);
        $rows = $this->rows($q);
        $col = array_search('Actual time (hours)', $rows[0]);
        $this->assertSame(['1.5', '0.25'], [$rows[1][$col], $rows[2][$col]]);
        $rows = $this->actingAs($this->editor)->rows(['project' => '', 'ids' => (string) $this->alpha->id] + $q);
        $this->assertSame('1.5', $rows[1][array_search('Actual time (hours)', $rows[0])]);
    }

    public function test_export_respects_project_access(): void
    {
        $this->actingAs(User::factory()->create());
        $this->post('/tasks/export', $this->q(['ids' => '', 'cols' => '']))->assertForbidden();
        $this->actingAs($this->owner)->post('/tasks/export', $this->q(['rows' => 'some']))->assertSessionHasErrors('rows');
        auth()->logout();
        $this->postJson('/tasks/export', $this->q([]))->assertUnauthorized();
    }

    public function test_cells_starting_with_tab_or_carriage_return_are_escaped_too(): void
    {
        // OWASP: = + - @ Tab CR đều mở đầu công thức trong Excel
        $csv = app(CsvService::class)->csv([["\t=1+1", "\r=1+1", 'ok']]);
        $this->assertSame("\xEF\xBB\xBF'\t=1+1,\"'\r=1+1\",ok", $csv);
    }

    /** Rà soát L4: danh sách id gửi qua POST nên view lớn không vượt giới hạn độ dài URL. */
    public function test_export_is_a_post_so_long_id_lists_fit(): void
    {
        $this->actingAs($this->owner);
        $ids = implode(',', array_merge([$this->alpha->id], range(900000, 902000)));
        $rows = $this->post('/tasks/export', ['project' => $this->project->id, 'rows' => 'view', 'columns' => 'shown', 'ids' => $ids, 'cols' => ''])
            ->assertOk()->getContent();
        $this->assertStringContainsString('Alpha', $rows);
    }
}
