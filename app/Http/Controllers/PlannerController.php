<?php

namespace App\Http\Controllers;

use App\Services\MyTasksService;
use App\Services\PlannerService;
use Illuminate\Http\Request;

/**
 * Module Lập kế hoạch (UC06.01). Phụ trách: Khang. Trang Schedule (màn mở mặc định): planner/partials/grid.
 */
class PlannerController extends Controller
{
    public function planner(Request $request, PlannerService $planner, MyTasksService $state)
    {
        $user = $request->user();
        $data = $planner->schedule($user, 'planner', now($user->timezone)->toDateString()) + ['state' => $state->state($user)];

        return $request->wantsJson() ? response()->json($data) : view('planner.index', $data);
    }

    public function show(Request $request, PlannerService $planner, MyTasksService $state)
    {
        $data = $request->validate(['view' => ['nullable', 'in:day,week,month'], 'date' => ['nullable', 'date_format:Y-m-d'], 'embed' => ['nullable', 'boolean']]);
        $user = $request->user();
        $payload = $planner->schedule($user, $data['view'] ?? 'day', $data['date'] ?? now($user->timezone)->toDateString())
            + ['state' => $state->state($user)]; // store "tasks": panel chi tiết, hàng Due, thanh đang làm

        if ($request->wantsJson()) {
            return response()->json($payload);
        }

        // embed=1: ngăn lịch ngày trên thanh trên (Đợt 8) nạp trang này trong iframe, không có khung app
        return view(! empty($data['embed']) ? 'planner.embed' : 'planner.schedule', $payload);
    }
}
