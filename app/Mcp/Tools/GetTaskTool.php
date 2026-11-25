<?php

namespace App\Mcp\Tools;

use App\Services\TaskPresenter;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('get_task')]
#[Description('Get full details of one task: title, description (HTML), status, dates, assignee, project, subtasks, dependencies, files.')]
#[IsReadOnly]
class GetTaskTool extends KairoTool
{
    public function handle(Request $request, TaskPresenter $presenter): ResponseFactory
    {
        $user = $this->user($request);
        $task = $this->findTask($request->validate(['task_id' => 'required|integer'])['task_id'], $user);

        return Response::structured(['task' => $presenter->present($task, $user)]);
    }

    public function schema(JsonSchema $schema): array
    {
        return ['task_id' => $schema->integer()->description('Task id')->required()];
    }
}
