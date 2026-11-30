<?php

namespace App\Mcp\Tools;

use App\Services\TaskPresenter;
use App\Services\TaskService;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Validation\ValidationException;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;

#[Name('plan_task')]
#[Description('Plan an open task assigned to the user for a day (shown in Planner), or clear the plan with date null. The day must be before the due date. For a specific time use create_time_block.')]
class PlanTaskTool extends KairoTool
{
    public function handle(Request $request, TaskService $tasks): ResponseFactory
    {
        $user = $this->user($request);
        $in = $request->validate(['task_id' => 'required|integer', 'date' => ['present', 'nullable', 'date_format:Y-m-d']]);
        $task = $this->findTask($in['task_id'], $user);
        if ($user->cannot('update', $task)) {
            throw ValidationException::withMessages(['task_id' => 'You cannot edit this task.']);
        }
        $tasks->update($task, $user, ['planned' => $in['date']]); // BR06.01 ở TaskDates::setPlanned

        $task = $task->fresh(TaskPresenter::BRIEF_WITH);

        return Response::structured(['task' => TaskPresenter::brief($task, $user) + ['planned' => $task->planned_on?->toDateString()]]);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'task_id' => $schema->integer()->required(),
            'date' => $schema->string()->description('"YYYY-MM-DD" in the user\'s timezone, or null to clear')->required(),
        ];
    }
}
