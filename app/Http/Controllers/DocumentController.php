<?php

namespace App\Http\Controllers;

use App\Models\Attachment;
use App\Models\Page;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use App\Services\DocumentService;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

/**
 * Module Tài liệu và Page (UC05.01, UC05.02, BR05.01, BR12.07, BR05.02). Phụ trách: Ân.
 */
class DocumentController extends Controller
{
    public function __construct(private DocumentService $docs) {}

    // ---------- Tab Documents & Tệp đính kèm (UC05.01) ----------

    public function index(Request $request)
    {
        $user = $request->user();
        $project = $request->filled('project') ? Project::findOrFail($request->query('project')) : null;
        $project && $this->authorize('view', $project);
        $owner = $project ?? $user;

        return response()->json([
            'pages' => $owner->pages()->whereDoesntHave('meeting')->with(['creator:id,name', 'attachments.creator:id,name'])->orderByDesc('updated_at')->get()
                ->map(fn ($p) => $this->docs->presentPage($p, $user))->values(),
            'files' => $owner->attachments()->with('creator:id,name')->orderByDesc('id')->get()
                ->map(fn ($a) => $this->docs->presentAttachment($a, $user))->values(),
        ]);
    }

    public function store(Request $request)
    {
        $user = $request->user();
        $project = $request->filled('project_id') ? Project::findOrFail($request->input('project_id')) : null;
        $project && $this->authorize('edit', $project);

        return $this->storeFor($request, $project ?? $user);
    }

    public function storeForTask(Request $request, Task $task)
    {
        $this->authorize('update', $task);

        return $this->storeFor($request, $task);
    }

    public function destroyForTask(Task $task, Attachment $attachment)
    {
        $this->authorize('update', $task);
        abort_unless($attachment->attachable_type === 'task' && (int) $attachment->attachable_id === $task->id, 404);

        return response()->json(['batch_id' => $this->docs->deleteAttachment($attachment)]);
    }

    public function storeForPage(Request $request, Page $page)
    {
        $this->authorize('update', $page);

        return $this->storeFor($request, $page);
    }

    public function showAttachment(Attachment $attachment)
    {
        $this->authorize('view', $attachment);
        if ($attachment->kind === 'link') {
            return redirect()->away($attachment->url);
        }
        abort_unless($attachment->path && Storage::exists($attachment->path), 404);

        // sandbox: tệp mở thẳng cũng không chạy được script cùng origin (PDF bỏ vì Chrome không mở PDF trong sandbox)
        $headers = ['X-Content-Type-Options' => 'nosniff'] + ($attachment->mime_type === 'application/pdf' ? [] : ['Content-Security-Policy' => 'sandbox']);
        if (in_array($attachment->mime_type, DocumentService::INLINE_MIME, true)) {
            return Storage::response($attachment->path, $attachment->name, $headers + ['Content-Type' => $attachment->mime_type]);
        }

        return Storage::download($attachment->path, $attachment->name, $headers);
    }

    public function updateAttachment(Request $request, Attachment $attachment)
    {
        $this->authorize('update', $attachment);
        $data = $request->validate([
            'name' => ['sometimes', 'string', 'max:255', 'not_regex:#[/\\\\]#'], // / \ làm hỏng header tải tệp
            'category' => ['sometimes', 'nullable', 'string', 'max:20'], // Đợt 19
        ]);

        return response()->json([
            'attachment' => $this->docs->presentAttachment($this->docs->updateAttachment($attachment, $request->user(), $data), $request->user()),
        ]);
    }

    /** 2026-11-21: Move to… của page (to = my | id dự án); trả page và batch_id để Undo. */
    public function movePage(Request $request, Page $page)
    {
        $this->authorize('update', $page);
        $this->notMinutes($page);
        $data = $request->validate(['to' => ['required', 'string', 'max:20']]);
        $batch = $this->docs->movePage($page, $request->user(), $data['to']);

        return response()->json(['page' => $this->docs->presentPage($page->fresh(), $request->user()), 'batch_id' => $batch]);
    }

    /** 2026-11-21: Move to… (to = my | id dự án). */
    public function moveAttachment(Request $request, Attachment $attachment)
    {
        $this->authorize('update', $attachment);
        $data = $request->validate(['to' => ['required', 'string', 'max:20']]);
        $moved = $this->docs->moveAttachment($attachment, $request->user(), $data['to']);

        return response()->json(['attachment' => $this->docs->presentAttachment($moved, $request->user())]);
    }

    /** Đợt 19: danh sách option Category của My tasks (scope = my) hoặc của dự án (Biên tập trở lên). */
    /** Rà soát L3 (Đợt 19): thêm một option, không gửi lại cả danh sách; trả danh sách mới và id của option. */
    public function addCategory(Request $request)
    {
        $data = $request->validate([
            'scope' => ['required', 'string', 'max:20'],
            'name' => ['required', 'string', 'max:60'],
            'color' => ['nullable', 'integer', 'min:1', 'max:16'],
        ]);
        $owner = $data['scope'] === 'my' ? $request->user() : Project::findOrFail($data['scope']);
        $owner instanceof Project && $this->authorize('edit', $owner);

        return $this->docs->addCategory($owner, $data['name'], $data['color'] ?? 3);
    }

    /**
     * 2026-11-19, Edit field của cột Category: đổi tên, màu, thứ tự, xóa (removed); quyền như thêm option. Không ghi đè mù cả
     * danh sách (rà soát L3): option người khác vừa thêm mà hộp thoại chưa thấy vẫn giữ.
     */
    public function saveCategories(Request $request)
    {
        $data = $request->validate([
            'scope' => ['required', 'string', 'max:20'],
            'options' => ['present', 'array', 'max:50'],
            'options.*.id' => ['required', 'string', 'max:20', 'distinct'],
            'options.*.name' => ['required', 'string', 'max:60'],
            'options.*.color' => ['required', 'integer', 'min:1', 'max:16'],
            'removed' => ['present', 'array', 'max:50'],
            'removed.*' => ['string', 'max:20'],
        ]);
        $owner = $data['scope'] === 'my' ? $request->user() : Project::findOrFail($data['scope']);
        $owner instanceof Project && $this->authorize('edit', $owner);

        return ['options' => $this->docs->saveCategories($owner, $data['options'], $data['removed'])];
    }

    public function destroyAttachment(Attachment $attachment)
    {
        $this->authorize('update', $attachment);

        return response()->json(['batch_id' => $this->docs->deleteAttachment($attachment)]);
    }

    // ---------- Page (UC05.02, BR05.02) ----------

    /** S5: nội dung page (JSON của editor) tối đa 1 MB. */
    private static function maxContent(string $attr, mixed $value, \Closure $fail): void
    {
        if (strlen(json_encode($value)) > 1048576) {
            $fail('The page is too large (max 1 MB).');
        }
    }

    public function storePage(Request $request)
    {
        $user = $request->user();
        $data = $request->validate([
            'project_id' => ['nullable', 'integer', 'exists:projects,id'],
            'title' => ['nullable', 'string', 'max:255'],
            'icon' => ['nullable', 'string', 'max:40'],
            'content' => ['nullable', 'array', self::maxContent(...)],
        ]);
        $project = ! empty($data['project_id']) ? Project::findOrFail($data['project_id']) : null;
        $project && $this->authorize('edit', $project);

        $page = $this->docs->createPage($project ?? $user, $user, $data);

        return response()->json(['page' => $this->docs->presentPage($page, $user)], 201);
    }

    public function showPage(Request $request, Page $page)
    {
        $this->authorize('view', $page);

        return response()->json(['page' => $this->docs->presentPage($page, $request->user())]);
    }

    /** Đợt 14: liên kết của Page đã gắn. Người sửa được về chỗ soạn; người được chia sẻ qua chỗ gắn xem bản chỉ đọc. */
    public function viewPage(Request $request, Page $page)
    {
        $this->authorize('view', $page);
        if ($request->user()->can('update', $page)) {
            return redirect($this->docs->pagePlace($page));
        }

        return view('documents.page', ['page' => $this->docs->presentPage($page, $request->user()), 'owner' => $page->user?->name ?? $page->project?->name]);
    }

    public function updatePage(Request $request, Page $page)
    {
        $this->authorize('update', $page);
        $data = $request->validate([
            'title' => ['sometimes', 'nullable', 'string', 'max:255'],
            'icon' => ['sometimes', 'nullable', 'string', 'max:40'],
            'content' => ['sometimes', 'nullable', 'array', self::maxContent(...)],
            'content_text' => ['sometimes', 'nullable', 'string', 'max:1048576'], // cắt còn 64 KB ở Page::booted()
            'category' => ['sometimes', 'nullable', 'string', 'max:20'], // Đợt 19
            'wide' => ['sometimes', 'boolean'], // Đợt 23: Width options
            'version' => ['sometimes', 'nullable', 'string', 'max:12'], // BR05.02
            'next_version' => ['sometimes', 'nullable', 'alpha_num:ascii', 'size:12'],
        ]);

        return response()->json([
            'page' => $this->docs->presentPage($this->docs->updatePage($page, $request->user(), $data), $request->user()),
        ]);
    }

    /** Đợt 23: Duplicate page (cần quyền sửa nơi chứa, như tạo page). */
    public function duplicatePage(Request $request, Page $page)
    {
        $this->authorize('update', $page);
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'content' => ['sometimes', 'boolean'],
            'doc' => ['sometimes', 'array', self::maxContent(...)], // BR05.02: chép bản đang sửa
        ]);

        return response()->json(['page' => $this->docs->presentPage($this->docs->duplicatePage($page, $request->user(), trim($data['title']), $data['content'] ?? true, $data['doc'] ?? null), $request->user())], 201);
    }

    public function destroyPage(Page $page)
    {
        $this->authorize('update', $page);
        $this->notMinutes($page);

        return response()->json(['batch_id' => $this->docs->deletePage($page)]);
    }

    /** 2026-11-26: biên bản đi theo meeting (dự án, xóa), không chuyển hay xóa riêng qua /pages. */
    private function notMinutes(Page $page): void
    {
        if ($page->meeting()->exists()) {
            throw ValidationException::withMessages(['page' => 'These are meeting minutes. Move or delete the meeting instead.']);
        }
    }

    public function editingPage(Request $request, Page $page)
    {
        $this->authorize('update', $page);

        return response()->json(['editors' => $this->docs->editing($page, $request->user(), $request->boolean('stop')), 'version' => $page->version]);
    }

    private function storeFor(Request $request, Task|Page|Project|User $owner)
    {
        if ($request->has('page_id')) {
            // Đợt 14: Page mình xem được; Documents của dự án chỉ gắn Page cá nhân của mình (Page vẫn thuộc chủ cũ)
            // Gắn là chia sẻ, nên không để Page lọt khỏi phạm vi của nó: Page dự án chỉ gắn vào việc của chính dự án đó;
            // Page cá nhân chỉ chủ Page gắn (vào việc hoặc Documents dự án)
            $page = Page::findOrFail($request->validate(['page_id' => ['required', 'integer']])['page_id']);
            $this->authorize('view', $page);
            $ok = $page->project_id
                ? $owner instanceof Task && $owner->project_id === $page->project_id
                : $page->user_id === $request->user()->id && ($owner instanceof Task || $owner instanceof Project);
            abort_unless($ok, 403);
            $attachment = $this->docs->attachPage($owner, $request->user(), $page);
        } elseif ($request->has('url')) {
            $data = $request->validate([
                'url' => ['required', 'string', 'max:1000'],
                'name' => ['nullable', 'string', 'max:255'],
            ]);
            $attachment = $this->docs->addLink($owner, $request->user(), $data['url'], $data['name'] ?? null);
        } else {
            $request->validate([
                'file' => ['required', 'file', 'max:102400'], // 100 MB như Asana
            ], [
                'file.max' => 'Each file can be up to 100 MB.',
                // Đợt 26: PHP của máy chủ chặn trước (upload_max_filesize nhỏ hơn 100 MB) thì nói rõ giới hạn thật
                'file.uploaded' => 'This file is too big for the server. Files up to '.round(UploadedFile::getMaxFilesize() / 1048576, 1).' MB can be uploaded here.',
            ]);
            $attachment = $this->docs->upload($owner, $request->user(), $request->file('file'), $request->boolean('inline'));
        }

        return response()->json([
            'attachment' => $this->docs->presentAttachment($attachment, $request->user()),
        ], 201);
    }
}
