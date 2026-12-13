<?php

namespace App\Mcp\Tools;

use App\Models\Field;
use App\Models\ProjectBudget;
use App\Services\AuditService;
use App\Services\FieldService;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Validation\ValidationException;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;

#[Name('create_field')]
#[Description('Create a custom field in a project (requires Editor or Owner on an unarchived project). Supports all 6 field types: single_select, multi_select, number, text, date, people. Pass options for select types and optional format (number/percent/currency) for number fields. Returns the created field and batch_id.')]
class CreateFieldTool extends KairoTool
{
    public function handle(Request $request, FieldService $fields, AuditService $audit): ResponseFactory
    {
        $user = $this->user($request);
        $in = $request->validate([
            'project_id' => ['required', 'integer', 'min:1'],
            'name' => ['required', 'string', 'max:255', 'regex:/\S/'],
            'type' => ['required', 'in:'.implode(',', FieldService::TYPES)],
            'options' => ['sometimes', 'array', 'max:100'],
            'options.*.name' => ['required', 'string', 'max:100', 'regex:/\S/'],
            'options.*.color' => ['nullable', 'integer', 'between:1,16'],
        ] + FieldService::formatRules());

        $project = $this->findProject((int) $in['project_id'], $user);
        if ($user->cannot('edit', $project)) {
            throw ValidationException::withMessages(['project_id' => 'You cannot edit custom fields in this project.']);
        }

        /** @var Field|null $created */
        $created = null;
        $batch = $audit->batch(function () use ($fields, $project, $in, &$created) {
            $created = $fields->create($project, $in);
        });
        assert($created instanceof Field);
        $created->loadMissing('project');

        return Response::structured([
            'field' => $this->presentField($created, $user),
            'batch_id' => $batch,
        ]);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'project_id' => $schema->integer()->description('Project id (from list_projects)')->required(),
            'name' => $schema->string()->description('Unique field name in this project')->required(),
            'type' => $schema->string()->enum(FieldService::TYPES)->description('One of: single_select, multi_select, number, text, date, people')->required(),
            'options' => $schema->array()->items($schema->object([
                'name' => $schema->string()->required(),
                'color' => $schema->integer()->description('Color index 1-16'),
            ]))->description('Initial options for single_select or multi_select fields'),
            'format' => $schema->object([
                'kind' => $schema->string()->enum(FieldService::FORMATS)->required(),
                'decimals' => $schema->integer()->description('Decimal places 0-6')->required(),
                'currency' => $schema->string()->enum(ProjectBudget::CURRENCIES)->description('Required when kind is currency'),
            ])->description('Display format for number fields (optional)'),
        ];
    }
}
