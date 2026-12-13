<?php

namespace App\Mcp\Tools;

use App\Models\View;
use App\Services\MyTasksService;
use App\Services\ViewService;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

#[Name('create_view')]
#[Description('Create a new view tab in a project (requires Editor or Owner on an unarchived project). Supports list, board, timeline (Gantt), calendar, page, documents, dashboard, messages, embed, meetings, timesheets, overview, workload; enforces BR04.01 single-instance rules and ViewService config rules. Returns the created view, updated tabs list, and tabs_version.')]
class CreateViewTool extends KairoTool
{
    public function handle(Request $request, ViewService $views): ResponseFactory
    {
        $user = $this->user($request);
        $in = $request->validate(ViewService::configRules('') + [
            'project_id' => ['required', 'integer', 'min:1'],
            'type' => ['required', 'in:'.implode(',', ViewService::TYPES)],
            'name' => ['sometimes', 'string', 'max:255', 'regex:/\S/'],
            'key' => ['sometimes', 'string', 'max:40', 'regex:/^[A-Za-z0-9_-]+$/'],
            'after' => ['nullable', 'string', 'max:40'],
            'is_default' => ['sometimes', 'boolean'],
        ]);

        $project = $this->findProject((int) $in['project_id'], $user);
        if ($user->cannot('edit', $project)) {
            throw ValidationException::withMessages(['project_id' => 'You cannot edit views in this project.']);
        }

        $config = $in['config'] ?? [];
        if ($in['type'] === 'page') {
            if (empty($config['page'])) {
                throw ValidationException::withMessages(['config.page' => 'Page views require config.page (a page id in this project).']);
            }
            $page = $this->findPage((int) $config['page'], $user);
            if ($page->project_id !== $project->id) {
                throw ValidationException::withMessages(['config.page' => 'Page must belong to this project.']);
            }
        }

        $existingKeys = $project->views()->get()->map(fn (View $v) => ViewService::key($v))->all();
        $key = $in['key'] ?? ($in['type'] === 'page' && isset($config['page'])
            ? 'page'.$config['page']
            : (! in_array($in['type'], $existingKeys, true) ? $in['type'] : $in['type'].'_'.Str::lower(Str::random(6))));
        $name = trim((string) ($in['name'] ?? ($in['type'] === 'timeline' ? 'Gantt' : ucfirst($in['type']))));

        $saved = $views->create($project, [
            'id' => $key,
            'type' => $in['type'],
            'name' => $name,
            'config' => $config,
        ], $in['after'] ?? null);

        if (! empty($in['is_default'])) {
            try {
                $saved = $views->update($project, $key, ['default' => true]);
            } catch (HttpExceptionInterface $e) {
                throw ValidationException::withMessages(['is_default' => $e->getMessage() ?: ViewService::STALE]);
            }
        }

        $created = $saved->first(fn (View $v) => ViewService::key($v) === $key);
        assert($created instanceof View);

        return Response::structured([
            'view' => $this->presentView($created),
            'tabs' => $saved->map(fn (View $v) => $this->presentView($v))->all(),
            'tabs_version' => MyTasksService::version($saved),
        ]);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'project_id' => $schema->integer()->description('Project id (from list_projects)')->required(),
            'type' => $schema->string()->enum(ViewService::TYPES)->description('View tab type (use "timeline" for Gantt)')->required(),
            'name' => $schema->string()->description('Display name for the tab (defaults to type name)'),
            'key' => $schema->string()->description('Optional unique tab key (letters, numbers, -, _); auto-generated if omitted'),
            'after' => $schema->string()->description('Insert after this existing tab key (defaults to end)'),
            'is_default' => $schema->boolean()->description('Set this newly created tab as the project default tab'),
            'config' => $schema->object()->description('Optional view config: quick (array), filters (object), sort ([{key,dir}]), group/subgroup, groupDir/subgroupDir (custom|asc|desc), hideEmpty/subHideEmpty (bool), hiddenGroups ([optionId]), columns ([{key,show,w?}]), board ({cardSize,colorColumns,wrapTaskName,subtasks,fields:[{key,show}]}), timeline ({columns:[{key,show}],colorBy,critical,showBaseline,autoSchedule}), calendar ({colorBy,narrowWeekends,subtasks}), zoom, subtasks, layout, page, url'),
        ];
    }
}
