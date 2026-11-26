<?php

namespace App\Mcp\Tools;

use App\Services\AuditService;
use App\Services\DocumentService;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;

#[Name('add_link')]
#[Description('Attach a web link (http or https) to a task, a page or a project (give one id; none = the user\'s My tasks Documents). The batch_id can be passed to undo.')]
class AddLinkTool extends KairoTool
{
    public function handle(Request $request, DocumentService $docs, AuditService $audit): ResponseFactory
    {
        $user = $this->user($request);
        $in = $request->validate(['url' => 'required|string|max:1000', 'name' => 'nullable|string|max:255']);
        $owner = $this->attachmentOwner($request, $user, 'update');
        $link = null;
        $batch = $audit->batch(function () use ($docs, $owner, $user, $in, &$link) {
            $link = $docs->addLink($owner, $user, $in['url'], $in['name'] ?? null); // chỉ http/https: PagePolicy::view dựa vào điều này
        });

        return Response::structured(['attachment' => $docs->presentAttachment($link, $user), 'batch_id' => $batch]);
    }

    public function schema(JsonSchema $schema): array
    {
        return self::ownerSchema($schema) + [
            'url' => $schema->string()->description('http:// or https:// address')->required(),
            'name' => $schema->string()->description('Label; defaults to the host name'),
        ];
    }
}
