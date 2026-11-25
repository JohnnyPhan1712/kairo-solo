<?php

namespace App\Mcp\Tools;

use App\Services\InboxService;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('get_notifications')]
#[Description('List the user\'s Inbox notifications (assigned, comment, mention, unblocked, email, calendar...), newest first. Archived ones are skipped unless asked.')]
#[IsReadOnly]
class GetNotificationsTool extends KairoTool
{
    public function handle(Request $request, InboxService $inbox): ResponseFactory
    {
        $in = $request->validate(['unread_only' => 'nullable|boolean', 'include_archived' => 'nullable|boolean']);
        $limit = $this->limit($request);
        $rows = collect($inbox->feed($this->user($request)))
            ->when(! ($in['include_archived'] ?? false), fn ($c) => $c->reject(fn ($n) => $n['archived']))
            ->when($in['unread_only'] ?? false, fn ($c) => $c->reject(fn ($n) => $n['read']))
            ->map(fn ($n) => array_intersect_key($n, array_flip(['id', 'type', 'task', 'title', 'text', 'excerpt', 'items', 'more', 'at', 'read', 'archived'])));

        return Response::structured(['notifications' => $rows->take($limit)->values()->all(), 'truncated' => $rows->count() > $limit]);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'unread_only' => $schema->boolean()->description('Only unread notifications (default false)'),
            'include_archived' => $schema->boolean()->description('Also include archived notifications (default false)'),
            'limit' => self::limitSchema($schema),
        ];
    }
}
