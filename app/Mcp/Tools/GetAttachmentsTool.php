<?php

namespace App\Mcp\Tools;

use App\Services\DocumentService;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('get_attachments')]
#[Description('List files and links attached to a task, a page or a project (give one id; none = the user\'s My tasks Documents). Links to Kairo pages carry page_id (read them with get_page). File contents cannot be downloaded here.')]
#[IsReadOnly]
class GetAttachmentsTool extends KairoTool
{
    public function handle(Request $request, DocumentService $docs): ResponseFactory
    {
        $user = $this->user($request);
        $owner = $this->attachmentOwner($request, $user, 'view');
        $rows = $owner->attachments()->where('inline', false)->with('creator:id,name')->latest('id')->limit(self::MAX + 1)->get();

        return Response::structured([
            'attachments' => $rows->take(self::MAX)->map(fn ($a) => array_intersect_key($docs->presentAttachment($a, $user), array_flip(['id', 'kind', 'name', 'url', 'size', 'by', 'at']))
                + (preg_match('#^/pages/(\d+)/view$#', (string) $a->url, $m) ? ['page_id' => (int) $m[1]] : []))->values()->all(),
            'truncated' => $rows->count() > self::MAX,
        ]);
    }

    public function schema(JsonSchema $schema): array
    {
        return self::ownerSchema($schema);
    }
}
