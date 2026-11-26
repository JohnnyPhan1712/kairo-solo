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

#[Name('find_free_time')]
#[Description('Find free slots within the user\'s working hours (Settings › Schedule; Mon-Fri 09:00-17:00 if not set) from now on, up to 14 days: outside meetings and events from their calendars and outside existing time blocks; days off and Out of office days have none. Use it before create_time_block to plan tasks.')]
#[IsReadOnly]
class FindFreeTimeTool extends KairoTool
{
    public function handle(Request $request, PlannerService $planner): ResponseFactory
    {
        $user = $this->user($request);
        [$from, $to] = $this->dayRange($request, $user, 14);
        $min = $request->validate(['min_minutes' => 'nullable|integer|min:5|max:1440'])['min_minutes'] ?? 30;

        return Response::structured(['timezone' => $user->timezone, 'working_hours_set' => $user->workingHours()->exists()]
            + $planner->freeTime($user, $from, $to, $min));
    }

    public function schema(JsonSchema $schema): array
    {
        return self::rangeSchema($schema) + ['min_minutes' => $schema->integer()->description('Shortest slot to return (default 30)')];
    }
}
