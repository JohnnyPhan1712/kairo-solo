<?php

namespace App\Http\Controllers;

use App\Services\MyTasksService;
use Illuminate\Http\Request;

/**
 * Module My tasks (UC11). Trang dùng lại view của mockup (_task-view, detail-panel) với dữ liệu thật.
 */
class MyTasksController extends Controller
{
    public function index(Request $request, MyTasksService $myTasks)
    {
        $state = $myTasks->state($request->user());

        // JSON: modules/organize.js tải lại field và việc sau Undo
        return $request->wantsJson() ? response()->json($state) : view('organize.my-tasks', ['state' => $state]);
    }
}
