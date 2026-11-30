<?php

namespace App\Http\Controllers;

use App\Models\FieldTemplate;
use App\Models\Project;
use App\Models\ProjectTemplate;
use App\Services\FieldService;
use App\Services\TemplateService;
use Illuminate\Http\Request;

/**
 * Mẫu dự án, mẫu thuộc tính do người dùng tự lưu (2026-11-05). Mẫu là của riêng người lưu: chỉ người đó thấy, dùng, xóa.
 */
class TemplateController extends Controller
{
    public function __construct(private TemplateService $templates) {}

    /** Thành viên nào xem được dự án cũng lưu được cấu trúc của nó thành mẫu của mình (không đổi gì ở dự án). */
    public function saveProject(Request $request, Project $project)
    {
        $this->authorize('view', $project);
        $data = $request->validate(['name' => ['required', 'string', 'max:100'], 'tasks' => ['sometimes', 'boolean']], ['name.max' => 'Keep the name under 100 characters.']);
        $template = $this->templates->saveProject($request->user(), $project, $data['name'], (bool) ($data['tasks'] ?? false));

        return response()->json($this->presentProject($template), $template->wasRecentlyCreated ? 201 : 200);
    }

    public function destroyProject(Request $request, ProjectTemplate $template)
    {
        abort_unless($template->user_id === $request->user()->id, 404);
        $template->delete();

        return response()->noContent();
    }

    /**
     * Lưu một field (tên, kiểu, option kèm màu) thành mẫu thuộc tính của mình. Trình duyệt gửi dữ liệu của field đang thấy
     * (kể cả field vừa tạo chưa có id thật); mẫu chỉ là của người lưu nên không cần kiểm quyền trên field gốc.
     */
    public function saveField(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'type' => ['required', 'in:'.implode(',', FieldService::TYPES)],
            'options' => ['sometimes', 'array', 'max:100'],
            'options.*.id' => ['nullable', 'string', 'max:20', 'regex:/^[A-Za-z0-9_-]+$/'],
            'options.*.name' => ['required', 'string', 'max:100'],
            'options.*.color' => ['nullable', 'integer', 'between:1,16'],
        ] + FieldService::formatRules(), ['name.max' => 'Keep the name under 100 characters.']);
        $template = $this->templates->saveField($request->user(), $data);

        return response()->json(TemplateService::libraryItem($template), $template->wasRecentlyCreated ? 201 : 200);
    }

    public function destroyField(Request $request, FieldTemplate $template)
    {
        abort_unless($template->user_id === $request->user()->id, 404);
        $template->delete();

        return response()->noContent();
    }

    /** Thẻ "Start from" của hộp New project: tên, section, số field, mốc; số việc, số ngày từ ngày bắt đầu tới ngày xa nhất (BR112). */
    public static function presentProject(ProjectTemplate $t): array
    {
        $c = $t->content;
        $tasks = collect($c['tasks'] ?? []);

        return ['id' => $t->id, 'name' => $t->name, 'sections' => array_column($c['sections'] ?? [], 'name'),
            'fields' => array_column($c['fields'] ?? [], 'name'),
            'milestones' => ($c['milestones'] ?? []) ?: $tasks->where('milestone', true)->whereNull('parent')->pluck('title')->all(),
            'tasks' => $tasks->count(), 'span' => (int) $tasks->flatMap(fn ($r) => [$r['start'], $r['due']])->max(), 'work_days' => $c['work_days'] ?? 'all'];
    }
}
