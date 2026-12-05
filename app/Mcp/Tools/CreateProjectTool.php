<?php

namespace App\Mcp\Tools;

use App\Services\AuditService;
use App\Services\ProjectService;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;

#[Name('create_project')]
#[Description('Create a project owned by the user: blank (one section, Story points) or from one of the user\'s templates (template_id from list_projects); a template with tasks schedules them from start_date, or leaves them undated. The batch_id can be passed to undo.')]
class CreateProjectTool extends KairoTool
{
    const PER_DAY = 20;

    public function handle(Request $request, ProjectService $projects, AuditService $audit): ResponseFactory
    {
        $user = $this->user($request);
        $in = $request->validate(['name' => 'required|string|max:100', 'template_id' => 'nullable|integer', 'start_date' => 'nullable|date_format:Y-m-d|after:2000-01-01|before:2100-01-01']);
        $template = null;
        if ($in['template_id'] ?? null) { // như ProjectController::store: chỉ mẫu của chính mình
            $template = $user->projectTemplates()->find($in['template_id'])
                ?? throw ValidationException::withMessages(['template_id' => 'Template not found.']);
        }
        // Rà soát bảo mật 2b: agent bị lừa không tạo dự án hàng loạt (tên dự án đi vào thư mời)
        if (! RateLimiter::attempt("mcp-projects:$user->id", self::PER_DAY, fn () => true, 86400)) {
            throw ValidationException::withMessages(['name' => 'Apps can create up to '.self::PER_DAY.' projects a day. Create more in Kairo.']);
        }
        $project = null;
        $batch = $audit->batch(function () use ($projects, $user, $in, $template, &$project) {
            $project = $projects->create($user, trim($in['name']), $template, $in['start_date'] ?? null);
        });

        return Response::structured(['project' => $project->only('id', 'name'), 'batch_id' => $batch]);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'name' => $schema->string()->description('Up to 100 characters')->required(),
            'template_id' => $schema->integer()->description('One of the user\'s templates; omit for a blank project'),
            'start_date' => $schema->string()->description('YYYY-MM-DD, project start for a template with tasks (BR03.09)'),
        ];
    }
}
