<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Models\StatusUpdate;
use App\Services\StatusUpdateService;
use Illuminate\Http\Request;

/** BR110: bài cập nhật trạng thái của dự án (Set status) và mô tả dự án ở Overview. */
class StatusUpdateController extends Controller
{
    public function __construct(private StatusUpdateService $updates) {}

    public function store(Request $request, Project $project)
    {
        $this->authorize('edit', $project);
        $update = $this->updates->send($project, $request->user(), $request->validate(['title' => 'sometimes|nullable|string|max:255'] + $this->rules('required')));

        return response()->json($this->updates->present($update, $request->user()), 201);
    }

    public function update(Request $request, StatusUpdate $update)
    {
        $this->authorize('update', $update);
        $this->updates->edit($update, $request->validate(['title' => 'sometimes|required|string|max:255'] + $this->rules('sometimes')));

        return response()->json($this->updates->present($update, $request->user()));
    }

    public function destroy(StatusUpdate $update)
    {
        $this->authorize('update', $update);

        return response()->json(['batch_id' => $this->updates->delete($update)]);
    }

    public function description(Request $request, Project $project)
    {
        $this->authorize('edit', $project);
        $project->update($request->validate(['description' => 'present|nullable|string|max:60000']));

        return response()->json(['description' => (string) $project->description]);
    }

    private function rules(string $status): array
    {
        return ['status' => [$status, 'in:'.implode(',', Project::STATUSES)], 'body' => 'sometimes|nullable|string|max:60000'];
    }
}
