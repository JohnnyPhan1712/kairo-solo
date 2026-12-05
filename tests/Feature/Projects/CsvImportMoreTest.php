<?php

namespace Tests\Feature\Projects;

use App\Models\AuditLog;
use App\Models\Field;
use App\Models\Project;
use App\Models\ProjectMember;
use App\Models\Task;
use App\Models\User;
use App\Services\CsvService;
use App\Services\ProjectService;
use App\Support\TaskDates;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Tests\TestCase;

/** Import CSV mở rộng (BR13.15, 2026-11-30): Start date, Estimated time, Subtask of, field có sẵn, dự án mới từ CSV. */
class CsvImportMoreTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private User $editor;

    private Project $project;

    private Field $prio;

    private Field $tags;

    private Field $cost;

    private Field $note;

    private Field $when;

    private Field $people;

    protected function setUp(): void
    {
        parent::setUp();
        [$this->owner, $this->editor] = User::factory()->count(2)->create(['timezone' => 'Asia/Ho_Chi_Minh'])->all();
        $this->owner->update(['name' => 'Owner One']);
        $this->editor->update(['email' => 'lan@example.edu', 'name' => 'Lan Pham']);
        $this->project = app(ProjectService::class)->create($this->owner, 'Demo');
        $this->project->members()->create(['user_id' => $this->editor->id, 'role' => ProjectMember::EDITOR]);
        $field = fn (string $name, string $type, array $options = [], int $pos = 5) => $this->project->fields()->create(
            ['name' => $name, 'type' => $type, 'options' => $options ? array_map(fn ($o) => Field::option($o), $options) : null, 'position' => $pos]);
        $this->prio = $field('Priority', 'single_select', ['High', 'Low']);
        $this->tags = $field('Tags', 'multi_select', ['UI', 'API']);
        $this->cost = $field('Cost', 'number');
        $this->note = $field('Note', 'text');
        $this->when = $field('Review on', 'date');
        $this->people = $field('Reviewers', 'people');
        $this->actingAs($this->owner);
    }

    private function send(string $csv, array $extra = [], string $path = 'import', ?Project $into = null)
    {
        $file = UploadedFile::fake()->createWithContent('tasks.csv', $csv);

        return $this->call('POST', '/projects/'.($into ?? $this->project)->id."/$path", $extra, [], ['file' => $file], ['HTTP_ACCEPT' => 'application/json']);
    }

    private function opt(Field $f, string $name): string
    {
        return collect($f->options)->firstWhere('name', $name)['id'];
    }

    public function test_guesses_new_targets_and_fields_by_name(): void
    {
        $csv = "Name,Start date,Due date,Estimated time (hours),Parent task,priority,Reviewers,Unknown\nA,,2026-12-05,1.5,,High,,x\n";
        $res = $this->send($csv)->assertOk();
        $this->assertSame(['title', 'start', 'due', 'estimate', 'parent', "f{$this->prio->id}", "f{$this->people->id}", null], $res->json('map'));
        $this->assertSame('Priority', $res->json("targets.f{$this->prio->id}"));
        $this->assertSame('Subtask of', $res->json('targets.parent'));
    }

    public function test_imports_start_estimate_subtasks_and_field_values(): void
    {
        $csv = "Title,Start date,Due date,Estimated time,Subtask of,Priority,Tags,Cost,Note,Review on,Reviewers,Assignee\n"
            ."Parent,2026-12-01,2026-12-05,2:30,,low,UI; API,1250.5,hello,2026-12-04,lan@example.edu; Owner One,\n"
            ."Child,,03/12/2026,45m,Parent,High,,,,,,Lan Pham\n"
            ."Other,,,1h 15m,,,,,,,,\n";
        $res = $this->send($csv, [], 'import/confirm')->assertCreated();
        $this->assertSame(3, $res->json('count'));

        $parent = Task::where('title', 'Parent')->firstOrFail();
        $this->assertSame('2026-12-01', $parent->start_date->toDateString());
        $this->assertSame(150, $parent->estimate_minutes);
        $this->assertSame($this->opt($this->prio, 'Low'), $parent->field_values[$this->prio->id]);
        $this->assertSame([$this->opt($this->tags, 'UI'), $this->opt($this->tags, 'API')], $parent->field_values[$this->tags->id]);
        $this->assertEquals(1250.5, $parent->field_values[$this->cost->id]);
        $this->assertSame('hello', $parent->field_values[$this->note->id]);
        $this->assertSame('2026-12-04', $parent->field_values[$this->when->id]);
        $this->assertSame([(string) $this->editor->id, (string) $this->owner->id], $parent->field_values[$this->people->id]);

        $child = Task::where('title', 'Child')->firstOrFail();
        $this->assertSame($parent->id, $child->parent_id);
        $this->assertSame(45, $child->estimate_minutes);
        $this->assertSame($this->editor->id, $child->assignee_id); // tên thành viên cũng nhận như email
        $this->assertArrayNotHasKey(Field::sectionOf($this->project)->id, $child->field_values ?? []); // việc con không có section
        $this->assertSame(75, Task::where('title', 'Other')->value('estimate_minutes'));
    }

    public function test_each_bad_row_says_why(): void
    {
        $csv = "Title,Start date,Due date,Estimated time,Subtask of,Priority,Reviewers\n"
            ."Late start,2026-12-09,2026-12-02,,,,\n"            // 2: bắt đầu sau hạn
            ."No due,2026-12-09,,,,,\n"                          // 3: bắt đầu mà không có hạn
            ."Bad estimate,,,abc,,,\n"                           // 4
            ."Too long,,,25h,,,\n"                               // 5: quá 24 giờ
            ."Odd option,,,,,Urgent,\n"                          // 6
            ."Stranger,,,,,,nobody@example.com\n"                // 7
            ."Orphan,,,,Missing,,\n"                             // 8
            ."Twin,,,,,,\n"                                      // 9
            ."Twin,,,,,,\n"                                      // 10
            ."Of twin,,,,Twin,,\n"                               // 11: hai dòng cùng tên
            ."Early child,,,,Later,,\n"                          // 12: việc cha đứng sau
            ."Later,,,,,,\n"                                     // 13
            ."Grandchild,,,,Of twin,,\n"                         // 14: cha đã là việc con... nhưng cha lỗi
            ."Child of bad,,,,Bad estimate,,\n"                  // 15: dòng cha lỗi
            ."Kid,,,,Later,,\n"                                  // 16: đúng
            ."Grandkid,,,,Kid,,\n";                              // 17: cha là việc con
        $p = $this->send($csv)->assertOk()->json('problems');
        $this->assertStringContainsString('after the due date', $p[0]);
        $this->assertStringContainsString('due date before a start date', $p[1]);
        $this->assertStringContainsString('is not a time', $p[2]);
        $this->assertStringContainsString('between 5 minutes and 24 hours', $p[3]);
        $this->assertStringContainsString('Urgent is not an option of Priority', $p[4]);
        $this->assertStringContainsString('nobody@example.com is not a member', $p[5]);
        $this->assertStringContainsString('No row above is called Missing', $p[6]);
        $this->assertSame(['', ''], [$p[7], $p[8]]);
        $this->assertStringContainsString('More than one row is called Twin', $p[9]);
        $this->assertStringContainsString('No row above is called Later', $p[10]);
        $this->assertSame('', $p[11]);
        $this->assertStringContainsString('row of Of twin has a problem', $p[12]);
        $this->assertStringContainsString('row of Bad estimate has a problem', $p[13]);
        $this->assertSame('', $p[14]);
        $this->assertStringContainsString('Kid is a subtask', $p[15]);
    }

    public function test_kairo_export_imports_back_with_the_same_values(): void
    {
        $this->send("Title,Start date,Due date,Estimated time,Subtask of,Priority,Tags,Cost,Review on,Reviewers,Assignee\n"
            ."Parent,2026-12-01,2026-12-05,2:30,,Low,UI,12,2026-12-04,Lan Pham,\n"
            ."Child,,2026-12-03T17:00,45m,Parent,High,,,,,Lan Pham\n", [], 'import/confirm')->assertCreated();
        $ids = Task::orderBy('id')->pluck('id')->all();
        [, $csv] = app(CsvService::class)->export($this->owner, $this->project, $ids, [], false, true, true);

        $res = $this->send($csv, [], 'import/confirm')->assertCreated();
        $this->assertSame(2, $res->json('count'));
        [$a, $b] = Task::where('title', 'Parent')->orderBy('id')->get()->all();
        foreach (['start_date', 'due_at', 'estimate_minutes', 'field_values'] as $k) {
            $this->assertEquals($a->$k, $b->$k, $k);
        }
        [$c, $d] = Task::where('title', 'Child')->orderBy('id')->get()->all();
        $this->assertSame([$a->id, $b->id], [$c->parent_id, $d->parent_id]);
        $this->assertEquals([$c->due_at, $c->estimate_minutes, $c->assignee_id], [$d->due_at, $d->estimate_minutes, $d->assignee_id]);
    }

    public function test_files_from_trello_and_clickup_map_their_columns(): void
    {
        // Trello (Export to CSV): Card Name, List Name, giờ UTC có Z
        $trello = "Card ID,Card Name,Card URL,Card Description,Labels,Members,Due Date,Start Date,List Name\n"
            ."abc,Design logo,https://trello.com/c/abc,Two options,,,2026-12-05T10:00:00.000Z,,Doing\n";
        $res = $this->send($trello)->assertOk();
        $this->assertSame([null, 'title', null, 'description', null, null, 'due', 'start', 'section'], $res->json('map'));
        $this->assertSame([''], $res->json('problems'));
        $this->send($trello, [], 'import/confirm')->assertCreated();
        $this->assertSame('2026-12-05T17:00', TaskDates::formatDue(Task::where('title', 'Design logo')->value('due_at'), 'Asia/Ho_Chi_Minh'));

        // ClickUp: Task ID không bị nhầm là tên việc
        $clickup = "Task ID,Task Name,Task Content,Status,Due Date,Start Date,Assignees,Time Estimated\n86x,Write report,Draft,to do,2026-12-07,2026-12-06,,2h\n";
        $res = $this->send($clickup)->assertOk();
        $this->assertSame([null, 'title', null, 'section', 'due', 'start', 'assignee', 'estimate'], $res->json('map'));
        $this->assertSame([''], $res->json('problems'));
    }

    public function test_fields_the_importer_cannot_edit_are_not_targets(): void
    {
        $this->prio->update(['edit_access' => 'owner']);
        $this->actingAs($this->editor);
        $res = $this->send("Title,Priority\nA,High\n")->assertOk();
        $this->assertSame(['title', null], $res->json('map'));
        $this->assertArrayNotHasKey("f{$this->prio->id}", $res->json('targets'));
        $this->send("Title,Priority\nA,High\n", ['map' => ['title', "f{$this->prio->id}"]])->assertUnprocessable()->assertJsonValidationErrors('map');

        $other = app(ProjectService::class)->create($this->owner, 'Other');
        $foreign = $other->fields()->create(['name' => 'Secret', 'type' => 'text', 'position' => 5]);
        $this->actingAs($this->owner);
        $this->send("Title,Secret\nA,x\n", ['map' => ['title', "f$foreign->id"]])->assertUnprocessable()->assertJsonValidationErrors('map');
    }

    public function test_a_project_made_for_an_import_goes_to_trash_when_the_import_is_undone(): void
    {
        $url = $this->postJson('/projects', ['name' => 'From CSV', 'template' => 'csv'])->assertCreated()->json('url');
        $this->assertStringEndsWith('?import=csv', $url);
        $made = Project::where('name', 'From CSV')->firstOrFail();
        $this->assertSame(ProjectMember::OWNER, $made->roleOf($this->owner));

        $batch = $this->send("Title,Section\nA,To do\nB,Later\n", [], 'import/confirm', $made)->assertCreated()->json('batch_id');
        $this->assertSame(['new_project' => true], array_intersect_key(AuditLog::where(['batch_id' => $batch, 'action' => 'imported'])->value('new_values'), ['new_project' => 1]));
        $this->postJson("/undo/$batch")->assertOk()->assertJson(['redirect' => '/projects']);
        $this->assertTrue($made->fresh()->trashed());

        // Dự án thường: gỡ import không xóa dự án; phiên chỉ đánh dấu một lần nhập đầu tiên
        $batch = $this->send("Title\nC\n", [], 'import/confirm')->assertCreated()->json('batch_id');
        $this->postJson("/undo/$batch")->assertOk()->assertJson(['redirect' => null]);
        $this->assertFalse($this->project->fresh()->trashed());
    }

    public function test_locked_columns_and_bad_cells_fail_in_the_preview_not_at_import(): void
    {
        $this->project->update(['column_access' => ['estimate' => ['access' => 'owner'], 'due' => ['access' => 'owner']]]);
        $this->actingAs($this->editor);
        $res = $this->send("Title,Due date,Estimated time\nA,2026-12-01,2\n")->assertOk();
        $this->assertSame(['title', null, null], $res->json('map'));
        $this->assertArrayNotHasKey('estimate', $res->json('targets'));
        $this->send("Title,Estimated time\nA,2\n", ['map' => ['title', 'estimate']])->assertUnprocessable()->assertJsonValidationErrors('map');

        // Ngày ISO ngoài khoảng, số vô hạn: lỗi dòng thay vì 500
        $this->actingAs($this->owner);
        $rows = $this->send("Title,Due date,Cost\nA,2026-13-01T10:00:00Z,1\nB,2026-01-01T10:00:00Z,1e999\nC,2026-02-30T10:00Z,\n")->assertOk()->json('problems');
        $this->assertNotSame('', $rows[0]);
        $this->assertNotSame('', $rows[1]);
        $this->assertNotSame('', $rows[2]);
    }

    public function test_undo_does_not_trash_a_csv_project_that_others_now_use(): void
    {
        $this->postJson('/projects', ['name' => 'From CSV', 'template' => 'csv'])->assertCreated();
        $made = Project::where('name', 'From CSV')->firstOrFail();
        $made->members()->create(['user_id' => $this->editor->id, 'role' => ProjectMember::EDITOR]);
        $batch = $this->send("Title\nA\n", [], 'import/confirm', $made)->assertCreated()->json('batch_id');
        $this->postJson("/undo/$batch")->assertOk()->assertJson(['redirect' => null]);
        $this->assertFalse($made->fresh()->trashed());
    }
}
