<?php

namespace Tests\Feature\Projects;

use App\Models\AuditLog;
use App\Models\Field;
use App\Models\Project;
use App\Models\ProjectMember;
use App\Models\Task;
use App\Models\User;
use App\Services\AuditService;
use App\Services\ProjectService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/** Import CSV vào dự án và Undo import (UC04.09, UC12.01, UC12.03 4b; BR04.09, BR12.04). */
class CsvImportTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private User $editor;

    private User $viewer;

    private User $outsider;

    private Project $project;

    protected function setUp(): void
    {
        parent::setUp();
        [$this->owner, $this->editor, $this->viewer, $this->outsider] = User::factory()->count(4)->create(['timezone' => 'Asia/Ho_Chi_Minh'])->all();
        $this->editor->update(['email' => 'lan@example.edu']);
        $this->viewer->update(['email' => 'huy@example.edu']);
        $this->outsider->update(['email' => 'khoa@example.com']);
        $this->project = app(ProjectService::class)->create($this->owner, 'Demo');
        $this->project->members()->createMany([
            ['user_id' => $this->editor->id, 'role' => ProjectMember::EDITOR],
            ['user_id' => $this->viewer->id, 'role' => ProjectMember::VIEWER],
        ]);
    }

    /** Gửi tệp như hộp thoại (multipart), nhận JSON. */
    private function send(string $csv, array $extra = [], string $path = 'import', string $name = 'tasks.csv')
    {
        $file = UploadedFile::fake()->createWithContent($name, $csv);

        return $this->call('POST', "/projects/{$this->project->id}/$path", $extra, [], ['file' => $file], ['HTTP_ACCEPT' => 'application/json']);
    }

    private function sample(): string
    {
        return "Title,Assignee,Due date,Section,Description,Story points\n"
            ."Write test cases,lan@example.edu,2026-11-02,Testing,,3\n"
            ."Prepare slides,LAN@example.edu,05/11/2026 17:00,to DO,\"For the defense, 10 minutes\",2\n"
            .",lan@example.edu,2026-11-05,,,1\n"
            ."Deploy,khoa@example.com,2026-11-06,Testing,,5\n"
            ."Fix navbar,huy@example.edu,2026-11-07,,,2\n"
            ."Fix footer,,31/11/2026,,,2\n"
            ."Review,,2026-11-08,Review,,-1\n"
            ."Write the guide,,,testing,Short guide,\n";
    }

    private function section(): Field
    {
        return $this->project->fields()->where('system_key', Field::SECTION)->sole();
    }

    public function test_preview_maps_columns_flags_each_bad_row_and_writes_nothing(): void
    {
        $this->actingAs($this->editor);
        $logs = AuditLog::count();

        $res = $this->send($this->sample())->assertOk()->json();

        $this->assertSame(['title', 'assignee', 'due', 'section', 'description', 'points'], $res['map']);
        $this->assertCount(8, $res['rows']);
        $this->assertSame([
            '',
            '',
            'Title is empty',
            'khoa@example.com is not a member of this project',
            'huy@example.edu is a viewer and can’t be given tasks',
            'Due date 31/11/2026 is not a date (use YYYY-MM-DD or DD/MM/YYYY)',
            'Story points must be a number, 0 or more',
            '',
        ], $res['problems']);
        $this->assertSame(3, $res['ready']);
        $this->assertSame(['Testing'], $res['new_sections']); // section có sẵn khớp không phân biệt hoa thường; trùng tên chỉ tạo một
        $this->assertSame(0, $this->project->tasks()->count());
        $this->assertSame($logs, AuditLog::count());
    }

    public function test_changing_the_mapping_checks_the_rows_again(): void
    {
        $this->actingAs($this->editor);
        $csv = "Task,Owner,Notes\nA,lan@example.edu,=1+2\n";

        $this->send($csv)->assertOk()->assertJson(['map' => ['title', 'assignee', 'description'], 'ready' => 1]);
        // Bỏ cột người phụ trách, đổi Notes thành Title
        $res = $this->send($csv, ['map' => ['', '', 'title']])->assertOk()->json();
        $this->assertSame([null, null, 'title'], $res['map']);
        $this->assertSame(1, $res['ready']);
        // Không ghép cột nào với Title: mọi dòng lỗi, nhập bị từ chối (UC04.09 4b)
        $this->assertSame(0, $this->send($csv, ['map' => ['', 'assignee', '']])->json('ready'));
        $this->send($csv, ['map' => ['', 'assignee', '']], 'import/confirm')->assertStatus(422);
        // Một đích chỉ ghép một cột
        $this->send($csv, ['map' => ['title', 'title', '']])->assertJsonValidationErrors('map');
        $this->send($csv, ['map' => ['title', 'owner', '']])->assertJsonValidationErrors('map'); // đích lạ (không phải TARGETS hay field sửa được)
    }

    public function test_files_that_cannot_be_read_are_refused_before_mapping(): void
    {
        $this->actingAs($this->editor);
        $err = fn ($csv, $name = 'tasks.csv') => $this->send($csv, [], 'import', $name)->assertStatus(422)->json('errors.file.0');

        $this->assertStringContainsString('larger than 1 MB', $err("Title\n".str_repeat("x\n", 600000)));
        $this->assertSame('The file has 501 rows. Import at most 500 rows at a time.', $err("Title\n".str_repeat("x\n", 501)));
        $this->assertStringContainsString('could not read this file', $err("Title\nCaf\xE9\n")); // Latin-1, không phải UTF-8
        $this->assertStringContainsString('No column is called Title', $err("Owner,Email\nA,b@c.d\n"));
        $this->assertStringContainsString('nothing to import', $err("\n\n"));
        $this->assertStringContainsString('no rows under the column names', $err("Title,Assignee\n"));
        $this->assertStringContainsString('Choose a .csv file', $err("Title\nA\n", 'tasks.xlsx'));
        $this->postJson("/projects/{$this->project->id}/import", [])->assertJsonValidationErrors('file');

        // 500 dòng vẫn được; dán nội dung thay cho tệp
        $this->send("Title\n".str_repeat("x\n", 500))->assertOk()->assertJson(['ready' => 500]);
        $this->postJson("/projects/{$this->project->id}/import", ['text' => "Title\nPasted"])->assertOk()->assertJson(['ready' => 1]);
    }

    public function test_bom_semicolons_and_quoted_cells_are_read(): void
    {
        $this->actingAs($this->editor);
        $csv = "\xEF\xBB\xBFTên việc;Mô tả\n\"Viết \"\"chương\"\" 3; phần 1\";\"Dòng 1\nDòng 2\"\n\n'=SUM(A1);@x\n";

        $res = $this->send($csv)->assertOk()->json();

        $this->assertSame(['Tên việc', 'Mô tả'], $res['head']);
        $this->assertSame(['title', 'description'], $res['map']);
        $this->assertSame([['Viết "chương" 3; phần 1', "Dòng 1\nDòng 2"], ['=SUM(A1)', '@x']], $res['rows']); // dòng trống bị bỏ
    }

    public function test_confirm_imports_valid_rows_as_one_batch_without_inbox_or_email(): void
    {
        Mail::fake();
        $this->editor->update(['is_locked' => true]); // BR13.03 chặn đăng nhập, email; vẫn là thành viên nhận việc
        $this->actingAs($this->owner);

        $res = $this->send($this->sample(), ['name' => 'sprint.csv'], 'import/confirm')->assertCreated()->json();

        $this->assertSame(3, $res['count']);
        $this->assertSame(5, $res['skipped']);
        $tasks = $this->project->tasks()->orderBy('position')->get();
        $this->assertSame(['Write test cases', 'Prepare slides', 'Write the guide'], $tasks->pluck('title')->all());
        $this->assertSame([Task::TODO], $tasks->pluck('status')->unique()->values()->all()); // không Pending (ngoại lệ BR02.03)
        $this->assertSame([$this->editor->id, $this->editor->id, null], $tasks->pluck('assignee_id')->all());
        $this->assertSame(['csv'], $tasks->pluck('source')->unique()->values()->all());

        // Hạn chỉ có ngày: 23:59:59 giờ người nhập (giây 59); có giờ: đúng giờ đó
        $this->assertSame('2026-11-02 16:59:59', $tasks[0]->due_at->utc()->toDateTimeString());
        $this->assertSame('2026-11-05 10:00:00', $tasks[1]->due_at->utc()->toDateTimeString());
        $this->assertNull($tasks[2]->due_at);
        $this->assertSame('For the defense, 10 minutes', $tasks[1]->description);

        // Section mới chỉ tạo một lần; section có sẵn dùng lại; Story points
        $section = $this->section();
        $this->assertSame([...Field::PROJECT_SECTIONS, 'Testing'], array_column($section->options, 'name'));
        $testing = $section->options[3]['id'];
        $points = $this->project->fields()->where('system_key', Field::POINTS)->value('id');
        $this->assertSame($testing, $tasks[0]->field_values[$section->id]);
        $this->assertSame($section->options[0]['id'], $tasks[1]->field_values[$section->id]);
        $this->assertSame($testing, $tasks[2]->field_values[$section->id]);
        $this->assertEquals(3, $tasks[0]->field_values[$points]);
        // Việc được giao vào My tasks của người phụ trách (section đầu của người đó)
        $mine = $this->editor->fields()->where('system_key', Field::SECTION)->sole();
        $this->assertSame($mine->options[0]['id'], $tasks[0]->field_values[$mine->id]);
        $this->assertNotNull($tasks[0]->my_position);

        // Một lô: dòng imported của dự án, section, các việc; field cá nhân không vào nhật ký (BR03.04)
        $batch = AuditLog::where('batch_id', $res['batch_id'])->get();
        $this->assertSame(['imported' => 1, 'updated' => 1, 'created' => 3], $batch->countBy('action')->all());
        $this->assertEquals(['count' => 3, 'skipped' => 5, 'file' => 'sprint.csv'], $batch->firstWhere('action', 'imported')->new_values);
        $this->assertArrayNotHasKey($mine->id, $batch->firstWhere('auditable_id', $tasks[0]->id)->new_values['field_values'] ?? []);
        Mail::assertNothingSent();
        Mail::assertNothingQueued();
    }

    /** Đợt 25: dòng để trống Section/Assignee nhận giá trị mặc định của hộp Import; người xem, tên lạ, section lạ bị từ chối. */
    public function test_defaults_fill_empty_section_and_assignee(): void
    {
        $this->actingAs($this->owner);
        $section = $this->section();
        $section->update(['options' => [...$section->options, $opt = Field::option('Doing')]]);
        $csv = 'Title,Assignee,Section
A,,
B,lan@example.edu,Testing
';
        $editorName = $this->editor->name;

        $this->send($csv, ['default_section' => $opt['id'], 'default_assignee' => $editorName], 'import/confirm')->assertCreated()->assertJsonPath('count', 2);
        $a = $this->project->tasks()->where('title', 'A')->sole();
        $this->assertSame([$this->editor->id, $opt['id']], [$a->assignee_id, $a->field_values[$section->id]]);
        $b = $this->project->tasks()->where('title', 'B')->sole();
        $this->assertNotSame($opt['id'], $b->field_values[$section->id]); // ô có giá trị thì giữ của tệp

        $this->send($csv, ['default_assignee' => $this->viewer->name])->assertUnprocessable()->assertJsonValidationErrors('default_assignee');
        $this->send($csv, ['default_assignee' => 'Nobody Here'])->assertUnprocessable()->assertJsonValidationErrors('default_assignee');
        $this->send($csv, ['default_section' => 'gone'])->assertUnprocessable()->assertJsonValidationErrors('default_section');
    }

    public function test_confirm_checks_the_rows_again(): void
    {
        $this->actingAs($this->owner);
        $this->send("Title,Assignee\nA,lan@example.edu\n")->assertJson(['ready' => 1]);
        $this->project->members()->where('user_id', $this->editor->id)->update(['role' => ProjectMember::VIEWER]);

        $this->send("Title,Assignee\nA,lan@example.edu\n", [], 'import/confirm')
            ->assertStatus(422)->assertJsonValidationErrors('file');
        $this->assertSame(0, $this->project->tasks()->count());
    }

    public function test_text_that_looks_like_a_formula_is_kept_as_text(): void
    {
        $this->actingAs($this->editor);
        $this->send("Title,Description\n=HYPERLINK(\"x\"),+1\n'=1+2,-\n", [], 'import/confirm')->assertCreated();

        $this->assertSame(['=HYPERLINK("x")', '=1+2'], $this->project->tasks()->orderBy('position')->pluck('title')->all());
    }

    public function test_only_owners_and_editors_import_into_an_active_project(): void
    {
        $csv = "Title\nA\n";
        foreach (['import', 'import/confirm'] as $path) {
            $this->actingAs($this->viewer);
            $this->send($csv, [], $path)->assertForbidden();
            $this->actingAs($this->outsider);
            $this->send($csv, [], $path)->assertForbidden();
        }
        $this->project->update(['archived_at' => now()]); // BR04.04
        $this->actingAs($this->owner);
        $this->send($csv)->assertForbidden();
        $this->send($csv, [], 'import/confirm')->assertForbidden();
        $this->project->update(['archived_at' => null]);
        app(AuditService::class)->batch(fn () => $this->project->delete());
        $this->send($csv)->assertNotFound();

        auth()->logout();
        $this->postJson("/projects/{$this->project->id}/import", ['text' => $csv])->assertUnauthorized();
        $this->assertSame(0, Task::withTrashed()->count());
    }

    /** Lô nhập kèm những thay đổi sau đó, như UC12.03 4b gặp ngoài thực tế. */
    private function importThenChange(): array
    {
        $this->actingAs($this->editor);
        $batch = $this->send("Title,Section\nA,Testing\nB,Docs\nC,\nD,\n", ['name' => 'plan.csv'], 'import/confirm')->json('batch_id');
        [$a, $b, $c, $d] = $this->project->tasks()->orderBy('position')->get()->all();
        $this->travel(2)->hours();

        // Sau đó: sửa một việc, xóa một việc, thêm section, một việc ngoài lô chuyển vào section Docs
        $this->patchJson("/tasks/$c->id", ['title' => 'C edited'])->assertOk();
        $this->deleteJson("/tasks/$d->id")->assertOk();
        $section = $this->section();
        $section->update(['options' => [...$section->options, Field::option('Later')]]);
        $docs = collect($section->options)->firstWhere('name', 'Docs')['id'];
        $other = $this->project->tasks()->create(['creator_id' => $this->owner->id, 'title' => 'Manual', 'status' => Task::TODO,
            'field_values' => [$section->id => $docs]]);

        return [$batch, $a, $b, $c, $d, $other];
    }

    public function test_undo_import_later_moves_the_batch_to_trash_and_drops_its_new_sections(): void
    {
        [$batch, $a, $b, $c, $d, $other] = $this->importThenChange();
        $deletedD = $d->auditLogs()->where('action', 'deleted')->value('id');

        $this->postJson("/undo/$batch")->assertOk();

        foreach ([$a, $b, $c] as $t) {
            $this->assertSoftDeleted($t); // kể cả việc đã sửa sau khi nhập
        }
        $this->assertSame($deletedD, $d->auditLogs()->where('action', 'deleted')->max('id')); // việc đã ở Trash giữ nguyên
        $this->assertNotSoftDeleted($other);
        // Testing bị gỡ; Docs còn việc ngoài lô nên giữ; Later thêm sau nên không bị đụng
        $this->assertSame([...Field::PROJECT_SECTIONS, 'Docs', 'Later'], array_column($this->section()->options, 'name'));
        $this->assertDatabaseHas('audit_logs', ['action' => 'import_undone', 'auditable_type' => 'project', 'auditable_id' => $this->project->id]);
        // Mục vào Trash của người bấm Undo; Undo lần hai bị từ chối
        $this->assertEqualsCanonicalizing([$a->id, $b->id, $c->id, $d->id], collect($this->getJson('/trash')->json())->pluck('id')->all());
        $this->postJson("/undo/$batch")->assertStatus(422);
    }

    public function test_activity_shows_the_import_with_changes_and_undo_state(): void
    {
        [$batch] = $this->importThenChange();
        $row = fn () => collect($this->getJson("/projects/{$this->project->id}/activity")->json('data'))->firstWhere('action', 'imported');

        $this->assertEquals(['count' => 4, 'skipped' => 0, 'file' => 'plan.csv'], $row()['new']);
        $this->assertSame(1, $row()['changed']); // C đã sửa sau khi nhập
        $this->assertFalse($row()['undone']);
        $this->assertSame($batch, $row()['batch_id']);

        $this->actingAs($this->owner)->postJson("/undo/$batch")->assertOk(); // Chủ dự án gỡ lần nhập của người khác
        $this->assertTrue($row()['undone']);
        $undone = collect($this->getJson("/projects/{$this->project->id}/activity")->json('data'))->firstWhere('action', 'import_undone');
        $this->assertEquals(['batch_id' => $batch, 'count' => 3, 'file' => 'plan.csv'], $undone['new']);
        $this->postJson("/undo/{$undone['batch_id']}")->assertStatus(422); // không hoàn tác lại lần gỡ
    }

    public function test_only_the_importer_or_owner_can_undo_an_import_while_they_can_edit(): void
    {
        [$batch] = $this->importThenChange();
        $other = User::factory()->create();
        $this->project->members()->create(['user_id' => $other->id, 'role' => ProjectMember::EDITOR]);

        $this->actingAs($other)->postJson("/undo/$batch")->assertForbidden();
        $this->actingAs($this->viewer)->postJson("/undo/$batch")->assertForbidden();
        $this->actingAs($this->outsider)->postJson("/undo/$batch")->assertForbidden();

        // Người nhập bị hạ xuống Chỉ xem thì không gỡ được nữa
        $this->project->members()->where('user_id', $this->editor->id)->update(['role' => ProjectMember::VIEWER]);
        $this->actingAs($this->editor)->postJson("/undo/$batch")->assertForbidden();

        // Dự án lưu trữ: chỉ đọc, kể cả Chủ dự án
        $this->project->update(['archived_at' => now()]);
        $this->actingAs($this->owner)->postJson("/undo/$batch")->assertForbidden();
        $this->assertSame(4, $this->project->tasks()->count());
    }
}
