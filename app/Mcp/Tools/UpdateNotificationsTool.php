<?php

namespace App\Mcp\Tools;

use App\Models\InboxNotification;
use App\Services\InboxService;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsIdempotent;

#[Name('update_notifications')]
#[Description('Mark 1-50 Inbox notifications (ids from get_notifications) as read or unread.')]
#[IsIdempotent]
class UpdateNotificationsTool extends KairoTool
{
    public function handle(Request $request, InboxService $inbox): ResponseFactory
    {
        $in = $request->validate(['notification_ids' => 'required|array|min:1|max:50', 'notification_ids.*' => 'integer', 'read' => 'required|boolean']);
        $rows = InboxNotification::where('user_id', $this->user($request)->id)->whereIn('id', $in['notification_ids'])->get();
        $rows->each(fn ($n) => $inbox->set($n, ['read' => $in['read']]));

        return Response::structured([
            'updated' => $rows->count(),
            'not_found' => array_values(array_diff($in['notification_ids'], $rows->pluck('id')->all())),
        ]);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'notification_ids' => $schema->array()->items($schema->integer())->min(1)->max(50)->required(),
            'read' => $schema->boolean()->description('true = read, false = unread')->required(),
        ];
    }
}
