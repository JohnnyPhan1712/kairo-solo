<?php

namespace App\Mcp\Tools;

use App\Services\AuditService;
use App\Services\TaskCopyService;
use App\Services\TaskPresenter;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Validation\ValidationException;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;

#[Name('duplicate_task')]
#[Description('Duplicate a top-level task in the same place, with its description, fields and subtasks, named "<title> (copy)". The batch_id can be passed to undo.')]
class DuplicateTaskTool extends KairoTool
{
    public function handle(Request $request, TaskCopyService $copies, AuditService $audit): ResponseFactory
    {
        $user = $this->user($request);
        $task = $this->findTask($request->validate(['task_id' => 'required|integer'])['task_id'], $user);
        if ($task->project_id && $user->cannot('edit', $task->project)) { // như TaskController::duplicate
            throw ValidationException::withMessages(['task_id' => 'You cannot add tasks to this project (not an editor, or archived).']);
        }
        $copy = null;
        $batch = $audit->batch(function () use ($copies, $user, $task, &$copy) {
            $copy = $copies->duplicate($user, $task);
        });

        return Response::structured(['task' => TaskPresenter::brief($copy->fresh(TaskPresenter::BRIEF_WITH), $user), 'batch_id' => $batch]);
    }

    public function schema(JsonSchema $schema): array
    {
        return ['task_id' => $schema->integer()->description('Task id (not a subtask)')->required()];
    }
}
