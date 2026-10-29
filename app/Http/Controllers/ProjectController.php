<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Services\MyTasksService;
use App\Services\ProjectService;
use Illuminate\Http\Request;

/**
 * Module Dự án (UC15, UC17). Phụ trách: Chiến.
 */
class ProjectController extends Controller
{
    public function __construct(private ProjectService $projects) {}

    public function index(Request $request)
    {
        return view('projects.index', ['projects' => $this->projects->listFor($request->user())]);
    }

    /** UC15: tạo xong thì mở trang dự án. */
    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'template' => ['required', 'in:'.implode(',', array_keys(ProjectService::TEMPLATES))],
        ], ['name.max' => 'Keep the name under 100 characters.']);
        $project = $this->projects->create($request->user(), trim($data['name']), $data['template']);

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

    /** UC15 1a, 1b: đổi tên, lưu trữ, bỏ lưu trữ. */
    public function update(Request $request, Project $project)
    {
        $this->authorize('manage', $project);
        $this->projects->update($project, $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:100'],
            'archived' => ['sometimes', 'boolean'],
        ], ['name.max' => 'Keep the name under 100 characters.']));

        return response()->json(['name' => $project->name, 'archived' => (bool) $project->archived_at]);
    }

    /** UC15 1c: trả batch_id cho Undo. */
    public function destroy(Project $project)
    {
        $this->authorize('manage', $project);

        return response()->json(['message' => "Project '$project->name' deleted", 'batch_id' => $this->projects->delete($project)]);
    }

    /** UC17: dấu sao riêng của tôi. */
    public function star(Request $request, Project $project)
    {
        $this->authorize('star', $project);

        return response()->json(['starred' => $this->projects->toggleStar($project, $request->user())]);
    }

    /** UC44, BR34, BR39: xuất minh chứng đóng góp (pdf = trang in được, csv = tải bảng CSV UTF-8 BOM). */
    public function exportContribution(Request $request, Project $project, MyTasksService $state)
    {
        $this->authorize('view', $project);
        $format = $request->validate(['format' => ['nullable', 'in:pdf,csv']])['format'] ?? 'pdf';
        $table = $state->contributionTable($project);

        if ($format === 'csv') {
            $pts = $table['points'];
            $head = ['Member', 'Former member', 'Assigned', 'Done', ...($pts ? ['Story points done'] : []), 'Updates', 'Comments'];
            $line = fn (array $r) => [$r['name'] ?: 'Unassigned', $r['former'] ? 'yes' : '', $r['assigned'], $r['done'], ...($pts ? [$r['points']] : []), $r['updates'], $r['comments']];
            $esc = function ($v) {
                $s = (string) ($v ?? '');
                if (preg_match('/^[=+\-@]/', $s)) {
                    $s = "'".$s;
                }

                return preg_match('/[",\n\r]/', $s) ? '"'.str_replace('"', '""', $s).'"' : $s;
            };
            $rows = array_merge([$head], array_map($line, $table['rows']), [$line($table['total'])]);
            $csv = "\xEF\xBB\xBF".implode("\r\n", array_map(fn ($r) => implode(',', array_map($esc, $r)), $rows));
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
}
