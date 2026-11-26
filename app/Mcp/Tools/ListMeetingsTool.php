<?php

namespace App\Mcp\Tools;

use App\Services\MeetingService;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('list_meetings')]
#[Description('List meetings (Google Meet transcripts or recordings with AI minutes), newest first: the user\'s own and those of their projects, or of one project. pending_suggestions counts tasks the AI suggested that nobody added or dismissed yet.')]
#[IsReadOnly]
class ListMeetingsTool extends KairoTool
{
    public function handle(Request $request, MeetingService $meetings): ResponseFactory
    {
        $user = $this->user($request);
        $id = $request->validate(['project_id' => 'nullable|integer|min:1'])['project_id'] ?? null;
        $rows = $meetings->presentRows($meetings->visibleTo($user, $id ? $this->findProject($id, $user) : null), $user);

        return Response::structured(['meetings' => array_map(fn ($m) => [
            'id' => $m['id'], 'title' => $m['title'], 'status' => $m['status'], 'at' => $m['at'], 'time' => $m['time'],
            'project' => $m['project'], 'by' => $m['by'], 'participants' => $m['participants'],
            'pending_suggestions' => $m['pending'], 'tasks_made' => $m['made'],
        ], $rows)]);
    }

    public function schema(JsonSchema $schema): array
    {
        return ['project_id' => $schema->integer()->description('Only this project\'s meetings')];
    }
}
