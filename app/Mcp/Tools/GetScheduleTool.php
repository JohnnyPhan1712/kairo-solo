<?php

namespace App\Mcp\Tools;

use App\Services\PlannerService;
use App\Support\TaskDates;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Carbon;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('get_schedule')]
#[Description('Get the user\'s schedule for a day or a week: time blocks (task work planned at a time), busy time and deadlines from external calendars, tasks planned for a day, and tasks due.')]
#[IsReadOnly]
class GetScheduleTool extends KairoTool
{
    public function handle(Request $request, PlannerService $planner): ResponseFactory
    {
        $user = $this->user($request);
        $in = $request->validate(['date' => ['nullable', 'date_format:Y-m-d'], 'view' => 'nullable|in:day,week']);
        $from = Carbon::parse($in['date'] ?? now($user->timezone)->toDateString(), $user->timezone)->startOfDay();
        if (($in['view'] ?? 'day') === 'week') {
            $from->startOfWeek((int) ($user->week_start ?? 1));
        }
        $to = $from->copy()->addDays(($in['view'] ?? 'day') === 'week' ? 7 : 1);

        return Response::structured(['from' => $from->toDateString(), 'to' => $to->copy()->subDay()->toDateString(), 'timezone' => $user->timezone]
            + $planner->agenda($user, $from, $to));
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'date' => $schema->string()->description('Day "YYYY-MM-DD" in the user\'s timezone (default today)'),
            'view' => $schema->string()->enum(['day', 'week'])->description('One day, or the whole week containing the date (default day)'),
        ];
    }
}
