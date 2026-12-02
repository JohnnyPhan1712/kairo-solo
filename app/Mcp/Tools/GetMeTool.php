<?php

namespace App\Mcp\Tools;

use App\Http\Controllers\ProfileController;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('get_me')]
#[Description('Get the signed-in user: id, name, email, timezone (all dates use it), first day of the week (0 = Sunday), working hours, lunch break and Out of office days.')]
#[IsReadOnly]
class GetMeTool extends KairoTool
{
    public function handle(Request $request): ResponseFactory
    {
        $user = $this->user($request);

        return Response::structured(['user' => $user->only('id', 'name', 'email', 'timezone')
            + ['week_start' => (int) ($user->week_start ?? 1), 'today' => now($user->timezone)->toDateString(), // model mới tạo chưa nạp mặc định của DB
                // đợt 3: giờ làm việc theo thứ (0 = CN; thứ không có là ngày nghỉ) và Out of office, cho set_away gửi cả danh sách
                'working_hours' => $user->workingHours()->orderBy('weekday')->get()->map(fn ($h) => ['weekday' => $h->weekday, 'start' => substr($h->start_time, 0, 5), 'end' => substr($h->end_time, 0, 5)])->all(),
                'lunch_break' => $user->lunch_from ? ['start' => substr($user->lunch_from, 0, 5), 'end' => substr($user->lunch_to, 0, 5)] : null,
                'away' => ProfileController::awayOf($user)]]);
    }
}
