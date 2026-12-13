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
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

#[Name('update_field')]
#[Description('Update a project custom field or Section field: rename (non-system fields), update number format, replace/add/remove select options, or reorder sections/options via option_order. Respects FieldPolicy (including Field access locks) and BR04.03/BR04.04. Returns the updated field and batch_id.')]
class UpdateFieldTool extends KairoTool
{
    public function handle(Request $request, FieldService $fields, AuditService $audit): ResponseFactory
    {
        $user = $this->user($request);
        $in = $request->validate([
            'field_id' => ['required', 'integer', 'min:1'],
            'name' => ['sometimes', 'string', 'max:255', 'regex:/\S/'],
            'options' => ['sometimes', 'array', 'max:100'],
            'options.*.id' => ['nullable', 'string', 'max:20', 'regex:/^[A-Za-z0-9_-]+$/'],
            'options.*.name' => ['required', 'string', 'max:100', 'regex:/\S/'],
            'options.*.color' => ['nullable', 'integer', 'between:1,16'],
            'add_options' => ['sometimes', 'array', 'min:1', 'max:50'],
            'add_options.*.name' => ['required', 'string', 'max:100', 'regex:/\S/'],
            'add_options.*.color' => ['nullable', 'integer', 'between:1,16'],
            'add_options.*.after' => ['nullable', 'string', 'max:20'],
            'option_order' => ['sometimes', 'array', 'min:1', 'max:100'],
            'option_order.*' => ['required', 'string', 'max:20', 'distinct'],
            'version' => ['nullable', 'string', 'max:40'],
        ] + FieldService::formatRules());

        $hasChange = array_key_exists('name', $in)
            || array_key_exists('format', $in)
            || array_key_exists('options', $in)
            || array_key_exists('add_options', $in)
            || array_key_exists('option_order', $in);
        if (! $hasChange) {
            throw ValidationException::withMessages(['field_id' => 'Provide at least one change (name, format, options, add_options, or option_order).']);
        }
        $optionModes = (int) isset($in['options']) + (int) isset($in['add_options']) + (int) isset($in['option_order']);
        if ($optionModes > 1) {
            throw ValidationException::withMessages(['options' => 'Use only one of options, add_options, or option_order per call.']);
        }

        // Tìm field mà không lộ tồn tại nếu người dùng không thuộc dự án / không sở hữu field cá nhân (BR14.02)
        $field = Field::with('project')->find((int) $in['field_id']);
        $canSee = $field && ($field->project_id
            ? ($field->project && $user->can('view', $field->project))
            : $field->user_id === $user->id);
        if (! $canSee) {
            throw ValidationException::withMessages(['field_id' => 'Field not found.']);
        }
        if ($user->cannot('manage', $field)) {
            throw ValidationException::withMessages(['field_id' => 'You cannot edit this field (read-only, archived, or locked by field access).']);
        }

        try {
            $batch = $audit->batch(function () use ($fields, $field, $in) {
                $update = array_intersect_key($in, array_flip(['name', 'format', 'options']));
                if (isset($update['options']) && isset($in['version'])) {
                    $locked = Field::lockForUpdate()->findOrFail($field->id);
                    if ($in['version'] !== $locked->version()) {
                        throw ValidationException::withMessages(['version' => 'Someone else changed these options. Refresh with get_project and try again.']);
                    }
                }
                if ($update !== []) {
                    $fields->update($field, $update);
                }
                foreach ($in['add_options'] ?? [] as $opt) {
                    $fields->addOption($field, array_intersect_key($opt, array_flip(['name', 'color'])), $opt['after'] ?? null);
                }
                if (isset($in['option_order'])) {
                    $fields->reorderOptions($field, $in['option_order'], $in['version'] ?? null);
                }
            });
        } catch (HttpExceptionInterface $e) {
            throw ValidationException::withMessages(['version' => $e->getMessage() ?: 'Conflict updating options; refresh with get_project and try again.']);
        }

        $fresh = $field->fresh(['project']) ?? $field;

        return Response::structured([
            'field' => $this->presentField($fresh, $user),
            'batch_id' => $batch,
        ]);
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'field_id' => $schema->integer()->description('Field id (from get_project)')->required(),
            'name' => $schema->string()->description('New field name (cannot rename Section or Story points)'),
            'format' => $schema->object([
                'kind' => $schema->string()->enum(FieldService::FORMATS)->required(),
                'decimals' => $schema->integer()->description('Decimal places 0-6')->required(),
                'currency' => $schema->string()->enum(ProjectBudget::CURRENCIES)->description('Required when kind is currency'),
            ])->description('Display format for custom number fields (null clears format)'),
            'options' => $schema->array()->items($schema->object([
                'id' => $schema->string()->description('Existing option id to preserve task values; omit for new options'),
                'name' => $schema->string()->required(),
                'color' => $schema->integer()->description('Color index 1-16'),
            ]))->description('Full replacement list of options for select/Section fields (omitted option ids are removed)'),
            'add_options' => $schema->array()->items($schema->object([
                'name' => $schema->string()->required(),
                'color' => $schema->integer()->description('Color index 1-16'),
                'after' => $schema->string()->description('Insert after this option id (defaults to end)'),
            ]))->description('Incrementally add options/sections without replacing existing ones'),
            'option_order' => $schema->array()->items($schema->string())->description('Complete ordered list of all existing option/section ids'),
            'version' => $schema->string()->description('Optional field.version from get_project for optimistic concurrency when reordering'),
        ];
    }
}
