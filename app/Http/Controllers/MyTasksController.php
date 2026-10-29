<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Services\MyTasksService;
use Illuminate\Http\Request;

/**
 * Module My tasks & Dashboard (UC11, UC33). Trang dùng lại view của mockup (_task-view, detail-panel) với dữ liệu thật.
 */
class MyTasksController extends Controller
{
    public function index(Request $request, MyTasksService $myTasks)
    {
        $state = $myTasks->state($request->user());

        // JSON: modules/organize.js tải lại field và việc sau Undo
        return $request->wantsJson() ? response()->json($state) : view('organize.my-tasks', ['state' => $state]);
    }

    /** UC33, BR30: số liệu Dashboard của My tasks hoặc của dự án (JSON). */
    public function dashboard(Request $request, MyTasksService $myTasks)
    {
        $project = null;
        if ($request->filled('project')) {
            $project = Project::findOrFail($request->query('project'));
            $this->authorize('view', $project);
        }

        return response()->json($myTasks->dashboard($request->user(), $project));
    }
}
