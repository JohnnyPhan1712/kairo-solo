<?php

namespace App\Http\Controllers;

use App\Services\MyTasksService;
use App\Services\PlannerService;
use Illuminate\Http\Request;

/**
 * Module Lập kế hoạch (UC22). Phụ trách: Khang. Trang Schedule (màn mở mặc định): mockup/_planner với dữ liệu thật.
 */
class PlannerController extends Controller
{
    public function show(Request $request, PlannerService $planner, MyTasksService $state)
    {
        $data = $request->validate(['view' => ['nullable', 'in:planner,day,week'], 'date' => ['nullable', 'date_format:Y-m-d']]);
        $user = $request->user();

        return view('planner.schedule', $planner->schedule($user, $data['view'] ?? 'day', $data['date'] ?? now($user->timezone)->toDateString())
            + ['state' => $state->state($user)]); // store "tasks": panel chi tiết, hàng Due, thanh đang làm
    }
}
