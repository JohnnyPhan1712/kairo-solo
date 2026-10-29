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
        return view('organize.my-tasks', ['state' => $myTasks->state($request->user())]);
    }
}
