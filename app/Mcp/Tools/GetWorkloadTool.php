<?php

namespace App\Mcp\Tools;

use App\Services\PlannerService;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('get_workload')]
#[Description('How full each day is, up to 31 days. Within working hours: working minutes, minutes taken by meetings and calendar events, minutes in time blocks (overlaps counted once), free minutes. Also estimated minutes of tasks planned for the day that have no time block yet (60 when no estimate), tasks due, day_off (no working hours or Out of office) and overloaded when the planned work does not fit the free time of a working day.')]
#[IsReadOnly]
class GetWorkloadTool extends KairoTool
{
    public function handle(Request $request, PlannerService $planner): ResponseFactory
    {
        $user = $this->user($request);
        [$from, $to] = $this->dayRange($request, $user, 31);

        return Response::structured(['timezone' => $user->timezone, 'working_hours_set' => $user->workingHours()->exists(), 'days' => $planner->workload($user, $from, $to)]);
    }

    public function schema(JsonSchema $schema): array
    {
        return self::rangeSchema($schema);
    }
}
