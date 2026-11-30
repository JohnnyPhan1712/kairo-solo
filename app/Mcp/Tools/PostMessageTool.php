<?php

namespace App\Mcp\Tools;

use App\Services\CommentService;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Validation\ValidationException;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;

#[Name('post_message')]
#[Description('Post a Message to all members of a project (like a status update): a subject and plain text (no HTML, Markdown is shown as typed). Every member is notified; mentions are user ids of members. Needs editor or owner role.')]
class PostMessageTool extends KairoTool
{
    public function handle(Request $request, CommentService $comments): ResponseFactory
    {
        $user = $this->user($request);
        // luật chép từ MessageController::store
        $in = $request->validate(['project_id' => 'required|integer', 'title' => 'required|string|max:255', 'body' => 'required|string|max:65535',
            'mentions' => 'nullable|array|max:100', 'mentions.*' => 'integer']);
        $project = $this->findProject($in['project_id'], $user);
        if ($user->cannot('edit', $project)) {
            throw ValidationException::withMessages(['project_id' => 'You cannot post in this project (not an editor, or archived).']);
        }

        return Response::structured(['message' => $comments->presentMessage($comments->send($project, $user, $in['title'], $in['body'], $in['mentions'] ?? []))]);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'project_id' => $schema->integer()->required(),
            'title' => $schema->string()->description('Subject')->required(),
            'body' => $schema->string()->description('Message, HTML or plain text')->required(),
            'mentions' => $schema->array()->items($schema->integer())->description('User ids of project members to mention'),
        ];
    }
}
