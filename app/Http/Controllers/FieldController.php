<?php

namespace App\Http\Controllers;

use App\Models\Field;
use App\Models\Project;
use App\Services\FieldService;
use App\Services\MyTasksService;
use Illuminate\Http\Request;

/**
 * Module Tổ chức việc (UC13, UC14). Phụ trách: Chiến. Section là option của field Section nên đi qua update.
 */
class FieldController extends Controller
{
    public function __construct(private FieldService $fields, private MyTasksService $shape) {}

    public function store(Request $request)
    {
        $data = $request->validate($this->rules(true) + [
            'type' => ['required', 'in:'.implode(',', FieldService::TYPES)],
            'project_id' => ['nullable', 'integer'],
        ]);
        $project = ($data['project_id'] ?? null) ? Project::findOrFail($data['project_id']) : null;
        abort_if($project && ! $project->isEditableBy($request->user()), 403);

        return response()->json($this->shape->field($this->fields->create($project ?? $request->user(), $data)), 201);
    }

    public function update(Request $request, Field $field)
    {
        $this->authorize('manage', $field);
        $batch = $this->fields->update($field, $request->validate($this->rules(false)));

        return response()->json(['field' => $this->shape->field($field->fresh()), 'batch_id' => $batch]);
    }

    public function destroy(Field $field)
    {
        $this->authorize('manage', $field);

        return response()->json(['batch_id' => $this->fields->delete($field)]);
    }

    private function rules(bool $creating): array
    {
        return [
            'name' => [$creating ? 'required' : 'sometimes', 'string', 'max:255'],
            'options' => ['sometimes', 'array', 'max:100'],
            'options.*.id' => ['nullable', 'string', 'max:20', 'regex:/^[A-Za-z0-9_-]+$/'],
            'options.*.name' => ['required', 'string', 'max:100'],
            'options.*.color' => ['nullable', 'integer', 'between:1,6'],
        ];
    }
}
