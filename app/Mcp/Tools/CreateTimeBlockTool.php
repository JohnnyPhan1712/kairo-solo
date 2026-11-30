<?php

namespace App\Mcp\Tools;

use App\Services\PlannerService;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Validation\ValidationException;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;

#[Name('create_time_block')]
#[Description('Block time on the user\'s calendar to work on an open task assigned to them. It must be in the future and end before the task\'s due date. Returns warnings if it overlaps other blocks or busy events.')]
class CreateTimeBlockTool extends KairoTool
{
    public function handle(Request $request, PlannerService $planner): ResponseFactory
    {
        $user = $this->user($request);
        $in = $request->validate(['task_id' => 'required|integer', 'start' => self::LOCAL_TIME, 'end' => self::LOCAL_TIME]);
        $task = $this->findTask($in['task_id'], $user);
        if ($user->cannot('update', $task)) {
            throw ValidationException::withMessages(['task_id' => 'You cannot edit this task.']);
        }

        return Response::structured($this->presentBlock($planner->create($user, $task, ...$this->blockTimes($in, $user)), $user, $planner)); // BR06.02, BR06.04 ở PlannerService
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'task_id' => $schema->integer()->required(),
            'start' => $schema->string()->description('"YYYY-MM-DDTHH:MM" in the user\'s timezone')->required(),
            'end' => $schema->string()->description('"YYYY-MM-DDTHH:MM" in the user\'s timezone')->required(),
        ];
    }
}
