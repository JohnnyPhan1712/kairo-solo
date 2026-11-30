<?php

namespace App\Mcp\Tools;

use App\Models\Comment;
use App\Services\CommentService;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Validation\ValidationException;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;

#[Name('add_comment')]
#[Description('Add a comment to a project task (tasks in My tasks have no comments). Needs commenter, editor or owner role. Mentions notify those project members; others are ignored.')]
class AddCommentTool extends KairoTool
{
    public function handle(Request $request, CommentService $comments): ResponseFactory
    {
        $user = $this->user($request);
        $in = $request->validate(['task_id' => 'required|integer', 'text' => 'required|string|max:65535', 'mentions' => 'nullable|array|max:100', 'mentions.*' => 'integer']);
        $task = $this->findTask($in['task_id'], $user);
        if ($user->cannot('create', [Comment::class, $task])) {
            throw ValidationException::withMessages(['task_id' => 'You cannot comment on this task (only project tasks, as commenter, editor or owner).']);
        }

        return Response::structured(['comment' => $comments->present($comments->add($task, $user, $in['text'], $in['mentions'] ?? []))]);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'task_id' => $schema->integer()->required(),
            'text' => $schema->string()->description('Comment, HTML or plain text')->required(),
            'mentions' => $schema->array()->items($schema->integer())->description('User ids of project members to notify'),
        ];
    }
}
