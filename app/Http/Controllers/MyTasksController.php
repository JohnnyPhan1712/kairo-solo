<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Services\CsvService;
use App\Services\MyTasksService;
use Illuminate\Http\Request;

/**
 * Module My tasks & Dashboard (UC11, UC36), Export CSV của List (UC15). Trang dùng lại view của mockup (_task-view, detail-panel) với dữ liệu thật.
 */
class MyTasksController extends Controller
{
    public function index(Request $request, MyTasksService $myTasks)
    {
        $state = $myTasks->state($request->user());

        // JSON: modules/organize.js tải lại field và việc sau Undo
        return $request->wantsJson() ? response()->json($state) : view('organize.my-tasks', ['state' => $state]);
    }

    /** UC36, BR38: số liệu Dashboard của My tasks hoặc của dự án (JSON). */
    public function dashboard(Request $request, MyTasksService $myTasks)
    {
        $project = null;
        if ($request->filled('project')) {
            $project = Project::findOrFail($request->query('project'));
            $this->authorize('view', $project);
        }
        // Mở thẳng bằng trình duyệt (gõ địa chỉ, hoặc bị đưa về đây sau khi đăng nhập): sang tab Dashboard thật, không hiện JSON
        if (! $request->wantsJson()) {
            return redirect(($project ? "/projects/{$project->id}" : '/my-tasks').'?view=dashboard');
        }

        return response()->json($myTasks->dashboard($request->user(), $project));
    }

    /**
     * UC15, BR12: trình duyệt gửi id việc theo thứ tự đang hiện (ids) và khóa cột theo thứ tự (cols); máy chủ kiểm quyền,
     * lấy lại việc từ CSDL và dựng tệp (My tasks khi không có project).
     */
    public function export(Request $request, CsvService $csv)
    {
        $data = $request->validate([
            'project' => ['nullable', 'integer'],
            'rows' => ['required', 'in:view,all'],
            'columns' => ['required', 'in:shown,all'],
            'subtasks' => ['nullable', 'boolean'],
            'ids' => ['nullable', 'string', 'regex:/^[\d,]*$/'],
            'cols' => ['nullable', 'string', 'max:5000'],
        ]);
        $project = null;
        if (! empty($data['project'])) {
            $project = Project::findOrFail($data['project']);
            $this->authorize('view', $project);
        }
        $split = fn ($s) => array_values(array_filter(explode(',', $s ?? ''), 'strlen'));

        [$file, $body] = $csv->export($request->user(), $project, array_map('intval', $split($data['ids'] ?? null)),
            $split($data['cols'] ?? null), $data['rows'] === 'all', $data['columns'] === 'all', (bool) ($data['subtasks'] ?? false));

        return response($body, 200, ['Content-Type' => 'text/csv; charset=UTF-8', 'Content-Disposition' => "attachment; filename=\"$file\""]);
    }
}
