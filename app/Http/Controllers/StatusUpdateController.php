<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Models\StatusUpdate;
use App\Services\StatusUpdateService;
use Illuminate\Http\Request;

/** BR03.06: xóa bài cập nhật trạng thái (soạn, sửa: StatusDraftController) và mô tả dự án ở Overview. */
class StatusUpdateController extends Controller
{
    public function __construct(private StatusUpdateService $updates) {}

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
}
