<?php

namespace App\Mcp\Tools;

use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Laravel\Mcp\Server\Tools\Annotations\IsReadOnly;

#[Name('get_me')]
#[Description('Get the signed-in user: id, name, email, timezone (all dates use it) and first day of the week (0 = Sunday).')]
#[IsReadOnly]
class GetMeTool extends KairoTool
{
    public function handle(Request $request): ResponseFactory
    {
        $user = $this->user($request);

        return Response::structured(['user' => $user->only('id', 'name', 'email', 'timezone')
            + ['week_start' => (int) ($user->week_start ?? 1), 'today' => now($user->timezone)->toDateString()]]); // model mới tạo chưa nạp mặc định của DB
    }
}
