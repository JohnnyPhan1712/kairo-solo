<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Page;
use App\Models\Project;
use App\Models\Task;
use App\Services\AuditService;
use App\Services\MyTasksService;
use Illuminate\Http\Request;

/**
 * Lịch sử và khôi phục (UC40–UC43). JSON cho toast Undo, tab History, panel Activity, Trash.
 */
class AuditController extends Controller
{
    public function __construct(private AuditService $audit) {}

    public function undo(Request $request, string $batch)
    {
        $this->audit->undo($batch, $request->user());

        return response()->json(['message' => 'Restored']);
    }

    public function restore(Request $request, AuditLog $log)
    {
        $data = $request->validate(['key' => ['nullable', 'string', 'max:50'], 'confirm' => ['boolean']]);
        $this->audit->restoreValue($log, $data['key'] ?? null, $request->user(), $data['confirm'] ?? false);

        return response()->json(['message' => 'Restored']);
    }

    public function taskHistory(Request $request, Task $task)
    {
        return response()->json($this->audit->history($task, $request->user()));
    }

    public function pageHistory(Request $request, Page $page)
    {
        return response()->json($this->audit->history($page, $request->user()));
    }

    public function activity(Request $request, Project $project)
    {
        $data = $request->validate(['user' => ['nullable', 'integer']]);

        return response()->json($this->audit->activity($project, $request->user(), $data['user'] ?? null));
    }

    /** UC43: trang Trash (lọc, tìm ở trình duyệt); JSON để trang lấy lại sau khi khôi phục. */
    public function trash(Request $request, MyTasksService $state)
    {
        $data = $request->validate(['place' => ['nullable', 'string', 'max:20'], 'q' => ['nullable', 'string', 'max:255']]);
        $items = $this->audit->trash($request->user(), $data['place'] ?? null, $data['q'] ?? null);

        return $request->wantsJson() ? response()->json($items) : view('history.trash', [
            'items' => $items,
            'state' => $state->state($request->user()), // store "tasks" cho panel chỉ đọc (History, ngày giờ, field)
        ]);
    }

    public function restoreFromTrash(Request $request, string $type, int $id)
    {
        $this->audit->restoreFromTrash($type, $id, $request->user());

        return response()->json(['message' => 'Restored']);
    }
}
