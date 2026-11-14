<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Services\CsvService;
use App\Services\MyTasksService;
use App\Services\ProjectService;
use App\Services\TaskService;
use Illuminate\Http\Request;

/**
 * Module Dự án (UC16, UC18, UC21). Phụ trách: Chiến.
 */
class ProjectController extends Controller
{
    public function __construct(private ProjectService $projects) {}

    public function index(Request $request)
    {
        return view('projects.index', ['projects' => $this->projects->listFor($request->user()),
            'templates' => $request->user()->projectTemplates()->latest('updated_at')->get()->map(TemplateController::presentProject(...))->all()]);
    }

    /** UC16: tạo xong thì mở trang dự án. */
    public function store(Request $request)
    {
        // template: 'blank' hoặc id một mẫu của chính mình (2026-11-05, thay mẫu cố định BR19)
        $mine = $request->user()->projectTemplates();
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'template' => ['required', fn ($a, $v, $fail) => $v === 'blank' || (is_scalar($v) && ctype_digit((string) $v) && (clone $mine)->whereKey($v)->exists())
                ?: $fail('Start from Blank or one of your templates.')],
        ], ['name.max' => 'Keep the name under 100 characters.']);
        $template = $data['template'] === 'blank' ? null : $mine->find($data['template']);
        $project = $this->projects->create($request->user(), trim($data['name']), $template);

        return response()->json(['id' => $project->id, 'url' => route('projects.show', $project)], 201);
    }

    /** Trang dự án: dùng lại view của mockup (taskView mode project) với dữ liệu thật; JSON khi tải lại sau Undo. */
    public function show(Request $request, Project $project, MyTasksService $state)
    {
        $this->authorize('view', $project);
        $data = $state->state($request->user(), $project);

        return $request->wantsJson() ? response()->json($data) : view('projects.show', [
            'project' => $project,
            'state' => $data,
            'role' => $project->roleOf($request->user()),
            'members' => $project->users()->orderBy('name')->get(['users.id', 'users.name']),
        ]);
    }

    /** UC16 1a, 1b: đổi tên, lưu trữ, bỏ lưu trữ. */
    public function update(Request $request, Project $project)
    {
        $this->authorize('manage', $project);
        $this->projects->update($project, $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:100'],
            'archived' => ['sometimes', 'boolean'],
            'dependency_shift' => ['sometimes', 'in:'.implode(',', TaskService::SHIFTS)],
        ], ['name.max' => 'Keep the name under 100 characters.']));

        return response()->json(['name' => $project->name, 'archived' => (bool) $project->archived_at, 'dependency_shift' => $project->dependency_shift]);
    }

    /** UC16 1c: trả batch_id cho Undo. */
    public function destroy(Project $project)
    {
        $this->authorize('manage', $project);

        return response()->json(['message' => "Project '$project->name' deleted", 'batch_id' => $this->projects->delete($project)]);
    }

    /** UC18: dấu sao riêng của tôi. */
    public function star(Request $request, Project $project)
    {
        $this->authorize('star', $project);

        return response()->json(['starred' => $this->projects->toggleStar($project, $request->user())]);
    }

    /** UC41, BR12, BR42: xuất minh chứng đóng góp (pdf = trang in được, csv = tải bảng CSV UTF-8 BOM). */
    public function exportContribution(Request $request, Project $project, MyTasksService $state)
    {
        $this->authorize('view', $project);
        $format = $request->validate(['format' => ['nullable', 'in:pdf,csv']])['format'] ?? 'pdf';
        $table = $state->contributionTable($project);

        if ($format === 'csv') {
            $pts = $table['points'];
            $head = ['Member', 'Former member', 'Assigned', 'Done', ...($pts ? ['Story points done'] : []), 'Updates', 'Comments'];
            $line = fn (array $r) => [$r['name'] ?: 'Unassigned', $r['former'] ? 'yes' : '', $r['assigned'], $r['done'], ...($pts ? [$r['points']] : []), $r['updates'], $r['comments']];
            $csv = app(CsvService::class)->csv(array_merge([$head], array_map($line, $table['rows']), [$line($table['total'])]));
            $file = 'contribution-'.str($project->name)->slug().'-'.now()->timezone($request->user()->timezone)->toDateString().'.csv';

            return response($csv, 200, [
                'Content-Type' => 'text/csv; charset=UTF-8',
                'Content-Disposition' => "attachment; filename=\"$file\"",
            ]);
        }

        return view('mockup.evidence', [
            'evidence' => [
                'project' => $project->name,
                'by' => $request->user()->name,
                'at' => now()->timezone($request->user()->timezone)->format('j F Y \a\t H:i'),
                'points' => $table['points'],
                'rows' => array_values(array_filter($table['rows'], fn ($r) => $r['name'] !== '')),
            ],
        ]);
    }

    /** UC21 2–3, 4a: đọc tệp hoặc nội dung dán, trả bảng ghép cột, lỗi từng dòng, section sẽ tạo; chưa ghi gì. */
    public function import(Request $request, Project $project, CsvService $csv)
    {
        $this->authorize('import', $project);
        [$text, $map] = $this->csvInput($request);

        return response()->json($csv->preview($project, $text, $map));
    }

    /** UC21 5–6: nhập các dòng hợp lệ trong một lô; trả batch_id cho Undo. */
    public function confirmImport(Request $request, Project $project, CsvService $csv)
    {
        $this->authorize('import', $project);
        [$text, $map, $name] = $this->csvInput($request);

        return response()->json($csv->import($project, $request->user(), $text, $map, $name), 201);
    }

    /** Tệp tải lên (kiểm dung lượng, đuôi) hoặc nội dung dán; map là đích của từng cột (BR18). */
    private function csvInput(Request $request): array
    {
        $data = $request->validate([
            'file' => ['required_without:text', 'nullable', 'file', 'max:1024', 'extensions:csv,txt'],
            'text' => ['required_without:file', 'nullable', 'string'],
            'map' => ['nullable', 'array', 'max:200'],
            'map.*' => ['nullable', 'in:'.implode(',', CsvService::TARGETS)],
            'name' => ['nullable', 'string', 'max:255'],
        ], [
            'file.required_without' => 'There is nothing to import. Choose a file or paste the rows.',
            'file.max' => 'The file is larger than 1 MB. Split it and import the parts one by one.',
            'file.extensions' => 'Choose a .csv file. Excel files (.xlsx) need to be saved as CSV first.',
        ]);
        $file = $request->file('file');

        return [$file ? $file->get() : $data['text'], $data['map'] ?? null, $data['name'] ?? $file?->getClientOriginalName() ?? 'pasted rows'];
    }
}
