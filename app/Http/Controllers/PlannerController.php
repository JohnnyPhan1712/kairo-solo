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
    public function planner(Request $request, PlannerService $planner, MyTasksService $state)
    {
        $user = $request->user();

        return view('planner.index', $planner->schedule($user, 'planner', now($user->timezone)->toDateString())
            + ['state' => $state->state($user)]);
    }

    public function show(Request $request, PlannerService $planner, MyTasksService $state)
    {
        $data = $request->validate(['view' => ['nullable', 'in:day,week,month'], 'date' => ['nullable', 'date_format:Y-m-d'], 'embed' => ['nullable', 'boolean']]);
        $user = $request->user();

        // embed=1: ngăn lịch ngày trên thanh trên (Đợt 8) nạp trang này trong iframe, không có khung app
        return view(! empty($data['embed']) ? 'planner.embed' : 'planner.schedule', $planner->schedule($user, $data['view'] ?? 'day', $data['date'] ?? now($user->timezone)->toDateString())
            + ['state' => $state->state($user)]); // store "tasks": panel chi tiết, hàng Due, thanh đang làm
    }
}
