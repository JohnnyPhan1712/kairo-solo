<?php

namespace App\Mcp\Tools;

use App\Models\TimeBlock;
use App\Services\AuditService;
use App\Services\PlannerService;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Validation\ValidationException;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;

#[Name('move_time_block')]
#[Description('Move or resize one of the user\'s time blocks (ids from get_schedule), or remove it from the schedule with remove: true (the task stays). It must end before the task\'s due date.')]
class MoveTimeBlockTool extends KairoTool
{
    public function handle(Request $request, PlannerService $planner, AuditService $audit): ResponseFactory
    {
        $user = $this->user($request);
        $in = $request->validate(['block_id' => 'required|integer', 'remove' => 'nullable|boolean']);
        $block = TimeBlock::find($in['block_id']);
        if (! $block || $user->cannot('manage', $block) || ! $block->task || $user->cannot('view', $block->task)) { // khối cũ của dự án đã rời
            throw ValidationException::withMessages(['block_id' => 'Time block not found.']);
        }
        if (filter_var($in['remove'] ?? false, FILTER_VALIDATE_BOOLEAN)) { // như TimeBlockController::destroy: xóa hẳn (BR15.07), có nhật ký nên undo được
            return Response::structured(['removed' => $block->id, 'batch_id' => $audit->batch(fn () => $block->delete())]);
        }
        $in += $request->validate(['start' => self::LOCAL_TIME, 'end' => self::LOCAL_TIME]);

        return Response::structured($this->presentBlock($planner->move($block, ...$this->blockTimes($in, $user)), $user, $planner));
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'block_id' => $schema->integer()->required(),
            'start' => $schema->string()->description('"YYYY-MM-DDTHH:MM" in the user\'s timezone (not needed with remove)'),
            'end' => $schema->string()->description('"YYYY-MM-DDTHH:MM" in the user\'s timezone (not needed with remove)'),
            'remove' => $schema->boolean()->description('true to take the block off the schedule'),
        ];
    }
}
