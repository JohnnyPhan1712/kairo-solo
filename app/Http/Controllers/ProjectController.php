<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Models\View;
use App\Services\CsvService;
use App\Services\MyTasksService;
use App\Services\ProjectService;
use App\Services\TaskService;
use App\Services\WorkloadService;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Validation\Rule;

/**
 * Module Dự án (UC03.01, UC03.02, UC13.12). Phụ trách: Chiến.
 */
class ProjectController extends Controller
{
    public function __construct(private ProjectService $projects) {}

    public function index(Request $request)
    {
        $list = $this->projects->listFor($request->user());

        return $request->wantsJson() ? response()->json(['projects' => $list]) : view('projects.index', ['projects' => $list]);
    }

    /** BR03.10: Template gallery và các bước tạo dự án, toàn màn hình như Asana. */
    public function create(Request $request)
    {
        $from = url()->previous();

        return view('projects.create', [
            'templates' => $request->user()->projectTemplates()->latest('updated_at')->get()->map(TemplateController::presentProject(...))->all(),
            'back' => str_starts_with($from, url('/').'/') && ! str_starts_with($from, route('projects.create')) ? $from : route('projects.index'),
        ]);
    }

    /** UC03.01: tạo xong thì mở trang dự án. */
    public function store(Request $request)
    {
        // template: 'blank' hoặc id một mẫu của chính mình (2026-11-05, thay mẫu cố định BR03.08)
        $mine = $request->user()->projectTemplates();
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'template' => ['required', fn ($a, $v, $fail) => in_array($v, ['blank', 'csv'], true) || (is_scalar($v) && ctype_digit((string) $v) && (clone $mine)->whereKey($v)->exists())
                ?: $fail('Start from Blank or one of your templates.')],
            'start' => ['nullable', 'date_format:Y-m-d', 'after:2000-01-01', 'before:2100-01-01'], // BR03.09: ngày bắt đầu để tính hạn của việc trong mẫu
            // BR03.10: bước thiết lập
            'color' => ['sometimes', 'integer', 'between:1,16'],
            'work_days' => ['sometimes', 'in:all,business'],
            'views' => ['sometimes', 'array', 'max:'.count(View::CHOICES)],
            'views.*' => ['string', Rule::in(View::CHOICES)],
            'default_view' => ['sometimes', 'string', fn ($a, $v, $fail) => in_array($v, [...(array) $request->input('views', View::PROJECT), 'list'], true) ?: $fail('Open the project on one of its views.')],
        ], ['name.max' => 'Keep the name under 100 characters.']);
        $template = in_array($data['template'], ['blank', 'csv'], true) ? null : $mine->find($data['template']);
        $project = $this->projects->create($request->user(), trim($data['name']), $template, $data['start'] ?? null,
            Arr::only($data, ['color', ...$template ? [] : ['work_days', 'views', 'default_view']]));
        if ($data['template'] === 'csv') { // BR13.15: New project › Import CSV mở hộp Import ngay trên dự án mới
            CsvService::markNewProject($project, $request->user());
        }

        return response()->json(['id' => $project->id, 'url' => route('projects.show', $project).($data['template'] === 'csv' ? '?import=csv' : '')], 201);
    }

    /** Trang dự án: shared/task-view (taskView mode project); JSON khi tải lại sau Undo. */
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

    /** UC03.01 1a, 1b: đổi tên, lưu trữ, bỏ lưu trữ. */
    public function update(Request $request, Project $project)
    {
        $this->authorize('manage', $project);
        $this->projects->update($project, $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:100'],
            'archived' => ['sometimes', 'boolean'],
            'dependency_shift' => ['sometimes', 'in:'.implode(',', TaskService::SHIFTS)],
            // Đợt 25: Project settings (Due date, Scheduling) và Set color
            'due_date' => ['sometimes', 'nullable', 'date_format:Y-m-d'],
            'work_days' => ['sometimes', 'in:all,business'],
            'time_tracking' => ['sometimes', 'boolean'], // BR07.01
            'color' => ['sometimes', 'integer', 'between:1,16'],
        ], ['name.max' => 'Keep the name under 100 characters.']));

        return response()->json(['name' => $project->name, 'archived' => (bool) $project->archived_at, 'dependency_shift' => $project->dependency_shift,
            'due_date' => $project->due_date?->toDateString(), 'work_days' => $project->work_days, 'time_tracking' => $project->time_tracking, 'color' => $project->color]);
    }

    /** UC03.01 1c: trả batch_id cho Undo. */
    public function destroy(Project $project)
    {
        $this->authorize('manage', $project);

        return response()->json(['message' => "Project '$project->name' deleted", 'batch_id' => $this->projects->delete($project)]);
    }

    /** UC03.02: dấu sao riêng của tôi. */
    public function star(Request $request, Project $project)
    {
        $this->authorize('star', $project);

        return response()->json(['starred' => $this->projects->toggleStar($project, $request->user())]);
    }

    /** BR05.02: tab Workload, ai xem được dự án đều xem được (thứ làm việc và tổng giờ một tuần, không lộ lịch riêng); đơn giá chỉ Chủ dự án. */
    public function workload(Request $request, Project $project, WorkloadService $workload)
    {
        $this->authorize('view', $project);
        $from = $request->validate(['from' => ['required', 'date_format:Y-m-d', 'after:2000-01-01', 'before:2100-01-01']])['from'];
        $last = now()->parse($from)->addDays(WorkloadService::MAX_DAYS)->toDateString();
        $to = $request->validate(['to' => ['required', 'date_format:Y-m-d', 'after_or_equal:from', 'before_or_equal:'.$last]])['to'];

        return response()->json($workload->show($project, $request->user(), $from, $to));
    }

    /** G4: kế hoạch của dự án lúc hết một ngày đã qua (Baseline của Gantt), ai xem được dự án đều xem được. */
    public function baseline(Request $request, Project $project)
    {
        $this->authorize('view', $project);
        $today = now($request->user()->timezone)->toDateString();
        $date = $request->validate(['date' => ['required', 'date_format:Y-m-d', 'before_or_equal:'.$today]])['date'];

        return response()->json(['tasks' => (object) $this->projects->baseline($project, $date, $request->user())]);
    }

    /** UC08.02, BR13.13, BR08.02: xuất minh chứng đóng góp (pdf = trang in được, csv = tải bảng CSV UTF-8 BOM). */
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

        return view('projects.evidence', [
            'evidence' => [
                'project' => $project->name,
                'by' => $request->user()->name,
                'at' => now()->timezone($request->user()->timezone)->format('j F Y \a\t H:i'),
                'points' => $table['points'],
                'rows' => array_values(array_filter($table['rows'], fn ($r) => $r['name'] !== '')),
            ],
        ]);
    }

    /** UC13.12 2–3, 4a: đọc tệp hoặc nội dung dán, trả bảng ghép cột, lỗi từng dòng, section sẽ tạo; chưa ghi gì. */
    public function import(Request $request, Project $project, CsvService $csv)
    {
        $this->authorize('edit', $project);
        [$text, $map, , $defaults] = $this->csvInput($request);

        return response()->json($csv->preview($project, $request->user(), $text, $map, $defaults));
    }

    /** UC13.12 5–6: nhập các dòng hợp lệ trong một lô; trả batch_id cho Undo. */
    public function confirmImport(Request $request, Project $project, CsvService $csv)
    {
        $this->authorize('edit', $project);
        [$text, $map, $name, $defaults] = $this->csvInput($request);

        return response()->json($csv->import($project, $request->user(), $text, $map, $name, $defaults), 201);
    }

    /** Tệp tải lên (kiểm dung lượng, đuôi) hoặc nội dung dán; map là đích của từng cột (BR13.14). */
    private function csvInput(Request $request): array
    {
        $data = $request->validate([
            'file' => ['required_without:text', 'nullable', 'file', 'max:1024', 'extensions:csv,txt'],
            'text' => ['required_without:file', 'nullable', 'string'],
            'map' => ['nullable', 'array', 'max:200'],
            'map.*' => ['nullable', 'string', 'max:20'], // CsvService::TARGETS hoặc field "f<id>", kiểm ở CsvService
            'name' => ['nullable', 'string', 'max:255'],
            // Đợt 25: dòng để trống Section/Assignee thì dùng giá trị này (hộp Import điền sẵn theo bộ lọc của view)
            'default_section' => ['nullable', 'string', 'max:40'],
            'default_assignee' => ['nullable', 'string', 'max:255'],
        ], [
            'file.required_without' => 'There is nothing to import. Choose a file or paste the rows.',
            'file.max' => 'The file is larger than 1 MB. Split it and import the parts one by one.',
            'file.extensions' => 'Choose a .csv file. Excel files (.xlsx) need to be saved as CSV first.',
        ]);
        $file = $request->file('file');

        return [$file ? $file->get() : $data['text'], $data['map'] ?? null, $data['name'] ?? $file?->getClientOriginalName() ?? 'pasted rows',
            ['section' => $data['default_section'] ?? null, 'assignee' => $data['default_assignee'] ?? null]];
    }
}
