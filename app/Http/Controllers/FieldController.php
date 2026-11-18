<?php

namespace App\Http\Controllers;

use App\Models\Field;
use App\Models\Project;
use App\Models\ProjectMember;
use App\Services\FieldService;
use App\Services\MyTasksService;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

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

        return response()->json($this->shape->field($this->fields->create($project ?? $request->user(), $data), $request->user()), 201);
    }

    public function update(Request $request, Field $field)
    {
        $this->authorize('manage', $field);
        $batch = $this->fields->update($field, $request->validate($this->rules(false)));

        return response()->json(['field' => $this->shape->field($field->fresh(), $request->user()), 'batch_id' => $batch]);
    }

    /** Đợt 20: Field access (Chủ dự án). Người được chọn phải là Biên tập của dự án; Chủ dự án luôn sửa được. */
    public function access(Request $request, Field $field)
    {
        $this->authorize('access', $field);
        $data = $request->validate([
            'edit_access' => ['required', 'in:'.implode(',', Field::ACCESS)],
            'editor_ids' => ['array', 'max:200'],
            'editor_ids.*' => ['integer'],
        ]);
        $ids = $data['edit_access'] === 'selected' ? array_values(array_unique($data['editor_ids'] ?? [])) : [];
        $editors = $field->project->members()->where('role', ProjectMember::EDITOR)->whereIn('user_id', $ids)->pluck('user_id')->all();
        if (count($editors) !== count($ids)) {
            throw ValidationException::withMessages(['editor_ids' => 'Pick editors of this project.']);
        }
        $field->update(['edit_access' => $data['edit_access'], 'editor_ids' => $editors ?: null]);

        return response()->json(['field' => $this->shape->field($field->fresh(), $request->user())]);
    }

    /** Đợt 20 bổ sung: Field access của cột có sẵn Assignee, Due date (Chủ dự án), như Asana. */
    public function columnAccess(Request $request, Project $project, string $key)
    {
        abort_unless(in_array($key, Project::LOCKABLE, true), 404);
        abort_unless($project->isEditableBy($request->user()) && $project->roleOf($request->user()) === ProjectMember::OWNER, 403);
        $data = $request->validate([
            'edit_access' => ['required', 'in:'.implode(',', Field::ACCESS)],
            'editor_ids' => ['array', 'max:200'],
            'editor_ids.*' => ['integer'],
        ]);
        $ids = $data['edit_access'] === 'selected' ? array_values(array_unique($data['editor_ids'] ?? [])) : [];
        $editors = $project->members()->where('role', ProjectMember::EDITOR)->whereIn('user_id', $ids)->pluck('user_id')->all();
        if (count($editors) !== count($ids)) {
            throw ValidationException::withMessages(['editor_ids' => 'Pick editors of this project.']);
        }
        $project->update(['column_access' => array_merge($project->column_access ?? [], [$key => ['access' => $data['edit_access'], 'editors' => $editors]])]);

        return response()->json(['column' => $this->shape->columnAccess($project->fresh(), $request->user())[$key]]);
    }

    public function destroy(Field $field)
    {
        $this->authorize('manage', $field);

        return response()->json(['batch_id' => $this->fields->delete($field)]);
    }

    /** Rà soát L3 (Đợt 17): thêm một option (section), đặt sau option `after` hoặc ở cuối; không kiểm version. */
    public function addOption(Request $request, Field $field)
    {
        $this->authorize('manage', $field);
        $data = $request->validate($this->optionRules(true) + ['after' => ['nullable', 'string', 'max:20']]);

        return $this->saved($request, $field, $this->fields->addOption($field, $data, $data['after'] ?? null));
    }

    public function editOption(Request $request, Field $field, string $option)
    {
        $this->authorize('manage', $field);
        $data = $request->validate($this->optionRules(false));
        $batch = $this->fields->editOption($field, $option, array_intersect_key($data, ['name' => 1, 'color' => 1]), $data['version'] ?? null);

        return $this->saved($request, $field, $batch);
    }

    public function removeOption(Request $request, Field $field, string $option)
    {
        $this->authorize('manage', $field);
        $data = $request->validate(['version' => ['nullable', 'string', 'max:40']]);

        return $this->saved($request, $field, $this->fields->removeOption($field, $option, $data['version'] ?? null));
    }

    private function saved(Request $request, Field $field, ?string $batch)
    {
        return response()->json(['field' => $this->shape->field($field->fresh(), $request->user()), 'batch_id' => $batch]);
    }

    private function optionRules(bool $creating): array
    {
        return [
            'id' => ['nullable', 'string', 'max:20', 'regex:/^[A-Za-z0-9_-]+$/'],
            'name' => [$creating ? 'required' : 'sometimes', 'string', 'max:100'],
            'color' => ['nullable', 'integer', 'between:1,6'],
            'version' => ['nullable', 'string', 'max:40'],
        ];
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
