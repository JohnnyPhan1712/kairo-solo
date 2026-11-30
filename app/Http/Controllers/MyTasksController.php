<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Services\CsvService;
use App\Services\MyTasksService;
use Illuminate\Http\Request;

/**
 * Module My tasks & Dashboard (UC03.01, UC11.03), Export CSV của List (UC03.05). Trang dùng view chung shared/task-view và components/detail-panel.
 */
class MyTasksController extends Controller
{
    public function index(Request $request, MyTasksService $myTasks)
    {
        $state = $myTasks->state($request->user());

        // JSON: modules/organize.js tải lại field và việc sau Undo
        return $request->wantsJson() ? response()->json($state) : view('organize.my-tasks', ['state' => $state]);
    }

    /** UC11.03, BR11.03: số liệu Dashboard của My tasks hoặc của dự án (JSON). */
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
     * UC03.05, BR03.05: trình duyệt gửi id việc theo thứ tự đang hiện (ids) và khóa cột theo thứ tự (cols); máy chủ kiểm quyền,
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
            // Đợt 25: view đang nhóm: tên cách nhóm, danh sách tên nhóm (JSON) và chỉ số nhóm của từng id (cùng thứ tự ids)
            'group' => ['nullable', 'string', 'max:200'],
            'gn' => ['nullable', 'required_with:group', 'string', 'max:20000'],
            'gi' => ['nullable', 'string', 'regex:/^[\d,-]*$/'],
        ]);
        $project = null;
        if (! empty($data['project'])) {
            $project = Project::findOrFail($data['project']);
            $this->authorize('view', $project);
        }
        $split = fn ($s) => array_values(array_filter(explode(',', $s ?? ''), 'strlen'));

        $ids = array_map('intval', $split($data['ids'] ?? null));
        $groupOf = [];
        if (! empty($data['group'])) {
            $names = json_decode($data['gn'], true);
            abort_unless(is_array($names) && array_is_list($names), 422, 'Bad group names.');
            foreach (explode(',', $data['gi'] ?? '') as $i => $n) {
                if (isset($ids[$i], $names[(int) $n]) && is_string($names[(int) $n])) {
                    $groupOf[$ids[$i]] = $names[(int) $n];
                }
            }
        }

        [$file, $body] = $csv->export($request->user(), $project, $ids, $split($data['cols'] ?? null), $data['rows'] === 'all',
            $data['columns'] === 'all', (bool) ($data['subtasks'] ?? false), $data['group'] ?? null, $groupOf);

        return response($body, 200, ['Content-Type' => 'text/csv; charset=UTF-8', 'Content-Disposition' => "attachment; filename=\"$file\""]);
    }
}
