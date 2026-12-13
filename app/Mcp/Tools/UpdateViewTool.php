<?php

namespace App\Mcp\Tools;

use App\Models\View;
use App\Services\MyTasksService;
use App\Services\ViewService;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Validation\ValidationException;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

#[Name('update_view')]
#[Description('Update a project view tab: rename, set as default, or customize filters, sorts, grouping, hideEmpty, hiddenGroups, and column/field visibility (List columns, Board board.fields, Gantt timeline.columns). By default (merge_config=true) config keys and nested board/timeline/calendar/workload keys are merged into existing settings (pass null for a key to clear it); set merge_config=false to replace config completely.')]
class UpdateViewTool extends KairoTool
{
    public function handle(Request $request, ViewService $views): ResponseFactory
    {
        $user = $this->user($request);
        $in = $request->validate(ViewService::configRules('') + [
            'project_id' => ['required', 'integer', 'min:1'],
            'view_key' => ['required', 'string', 'max:40'],
            'name' => ['sometimes', 'string', 'max:255', 'regex:/\S/'],
            'is_default' => ['sometimes', 'boolean'],
            'merge_config' => ['sometimes', 'boolean'],
            'version' => ['nullable', 'string', 'max:40'],
        ]);

        if (! array_key_exists('name', $in) && ! array_key_exists('is_default', $in) && ! array_key_exists('config', $in)) {
            throw ValidationException::withMessages(['view_key' => 'Provide at least one of name, is_default, or config.']);
        }

        $project = $this->findProject((int) $in['project_id'], $user);
        if ($user->cannot('edit', $project)) {
            throw ValidationException::withMessages(['project_id' => 'You cannot edit views in this project.']);
        }

        $existing = $views->findView($project, $in['view_key']);
        if (! $existing) {
            throw ValidationException::withMessages(['view_key' => 'View not found.']);
        }

        $patch = [];
        if (array_key_exists('name', $in)) {
            $patch['name'] = trim($in['name']);
        }
        if (! empty($in['is_default'])) {
            $patch['default'] = true;
        }
        if (array_key_exists('config', $in)) {
            $incoming = $in['config'] ?? [];
            $merge = (bool) ($in['merge_config'] ?? true);
            $nextConfig = $merge
                ? $this->mergeConfig(array_diff_key($existing->config ?? [], ['key' => 1]), $incoming)
                : $incoming;
            if ($existing->type === 'page') {
                if (empty($nextConfig['page'])) {
                    throw ValidationException::withMessages(['config.page' => 'Page views require config.page (a page id in this project).']);
                }
                $page = $this->findPage((int) $nextConfig['page'], $user);
                if ($page->project_id !== $project->id) {
                    throw ValidationException::withMessages(['config.page' => 'Page must belong to this project.']);
                }
            }
            $patch['config'] = $nextConfig;
        }

        try {
            $saved = $views->update($project, $in['view_key'], $patch, $in['version'] ?? null);
        } catch (HttpExceptionInterface $e) {
            throw ValidationException::withMessages(['version' => $e->getMessage() ?: ViewService::STALE]);
        }

        $updated = $saved->first(fn (View $v) => ViewService::key($v) === $in['view_key']);
        assert($updated instanceof View);

        return Response::structured([
            'view' => $this->presentView($updated),
            'tabs_version' => MyTasksService::version($saved),
        ]);
    }

    /**
     * Gộp nông cấu hình mới vào cấu hình hiện có (gộp riêng từng nhánh board/timeline/calendar/workload để bật tắt 1 mục
     * không làm mất thiết lập khác); giá trị null sẽ gỡ khóa khỏi config.
     *
     * @param  array<string, mixed>  $base
     * @param  array<string, mixed>  $incoming
     * @return array<string, mixed>
     */
    private function mergeConfig(array $base, array $incoming): array
    {
        $out = $base;
        foreach ($incoming as $k => $v) {
            if ($v === null) {
                unset($out[$k]);

                continue;
            }
            if (array_key_exists($k, ViewService::NESTED) && is_array($v) && is_array($out[$k] ?? null)) {
                $nested = $out[$k];
                foreach ($v as $nk => $nv) {
                    if ($nv === null) {
                        unset($nested[$nk]);
                    } else {
                        $nested[$nk] = $nv;
                    }
                }
                $out[$k] = $nested;

                continue;
            }
            $out[$k] = $v;
        }

        return $out;
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'project_id' => $schema->integer()->description('Project id (from list_projects)')->required(),
            'view_key' => $schema->string()->description('Tab key from get_project (e.g. "list", "board", "timeline", or custom tab key)')->required(),
            'name' => $schema->string()->description('New display name for the tab'),
            'is_default' => $schema->boolean()->description('Set true to make this tab the project default'),
            'merge_config' => $schema->boolean()->description('Merge config into existing view settings (default true) or replace completely (false)'),
            'version' => $schema->string()->description('Optional tabs_version from get_project for optimistic concurrency'),
            'config' => $schema->object()->description('View config keys: quick, filters, sort ([{key,dir}]), group, groupDir, subgroup, subgroupDir, hideEmpty, subHideEmpty, hiddenGroups ([optionId]), columns ([{key,show,w?}]), board ({cardSize,colorColumns,wrapTaskName,subtasks,fields:[{key,show}]}), timeline ({columns:[{key,show}],colorBy,critical,baseline,showBaseline,autoSchedule,widths}), calendar ({colorBy,narrowWeekends,subtasks}), workload, zoom, subtasks, layout, page, url'),
        ];
    }
}
