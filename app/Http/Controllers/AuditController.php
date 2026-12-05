<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\Page;
use App\Models\PageVersion;
use App\Models\Project;
use App\Models\Task;
use App\Services\AuditService;
use App\Services\DocumentService;
use App\Services\MyTasksService;
use App\Services\PageVersionService;
use Illuminate\Http\Request;

/**
 * Lịch sử và khôi phục (UC15.01–UC15.04). JSON cho toast Undo, tab History, Version History của Page, panel Activity, Trash.
 */
class AuditController extends Controller
{
    public function __construct(private AuditService $audit, private PageVersionService $versions) {}

    public function undo(Request $request, string $batch)
    {
        $this->audit->undo($batch, $request->user());
        // BR13.15: gỡ import của dự án tạo từ CSV đưa dự án vào Trash: trình duyệt về trang Projects
        $import = AuditLog::where(['batch_id' => $batch, 'action' => 'imported'])->first();
        $gone = ($import?->new_values['new_project'] ?? false) && Project::onlyTrashed()->whereKey($import->project_id)->exists();

        return response()->json(['message' => 'Restored', 'redirect' => $gone ? '/projects' : null]);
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

    public function pageVersions(Request $request, Page $page)
    {
        return response()->json($this->versions->list($page, $request->user()));
    }

    public function pageVersion(Request $request, Page $page, PageVersion $version)
    {
        return response()->json($this->versions->show($page, $version, $request->user()));
    }

    public function restorePageVersion(Request $request, Page $page, PageVersion $version, DocumentService $docs)
    {
        $restored = $this->versions->restore($page, $version, $request->user());

        return response()->json([
            'message' => 'Restored',
            'page' => $docs->presentPage($restored, $request->user()),
        ]);
    }

    public function activity(Request $request, Project $project)
    {
        $data = $request->validate(['user' => ['nullable', 'integer']]);

        return response()->json($this->audit->activity($project, $request->user(), $data['user'] ?? null));
    }

    /** UC15.04: trang Trash (lọc, tìm ở trình duyệt); JSON để trang lấy lại sau khi khôi phục. */
    public function trash(Request $request, MyTasksService $state)
    {
        $data = $request->validate(['place' => ['nullable', 'string', 'max:20']]);
        $items = $this->audit->trash($request->user(), $data['place'] ?? null);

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
