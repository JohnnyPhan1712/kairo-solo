<?php

namespace App\Mcp\Tools;

use App\Services\AuditService;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Validation\ValidationException;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Symfony\Component\HttpKernel\Exception\HttpException;

#[Name('undo')]
#[Description('Undo one change the user made in the last 10 minutes, using the batch_id a write tool returned (create_tasks, update_tasks, duplicate_task, delete_task, move_time_block remove...). Brings deleted tasks back. Refused when something in it was changed after; then the user can restore values from History or Trash in Kairo.')]
class UndoTool extends KairoTool
{
    public function handle(Request $request, AuditService $audit): ResponseFactory
    {
        $batch = $request->validate(['batch_id' => 'required|uuid'])['batch_id'];
        try {
            $audit->undo($batch, $this->user($request), AuditService::MCP_UNDO_SECONDS);
        } catch (HttpException $e) {
            // 404 và 403 không lý do chung một câu: không cho dò lô của người khác có tồn tại không
            throw ValidationException::withMessages(['batch_id' => $e->getMessage() ?: 'Nothing to undo: only the user\'s own changes from the last 10 minutes can be undone.']);
        }

        return Response::structured(['undone' => $batch]);
    }

    public function schema(JsonSchema $schema): array
    {
        return ['batch_id' => $schema->string()->description('batch_id from a write tool result')->required()];
    }
}
