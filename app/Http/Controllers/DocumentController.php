<?php

namespace App\Http\Controllers;

use App\Models\Attachment;
use App\Models\Page;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use App\Services\DocumentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

/**
 * Module Tài liệu và Page (UC20, UC21, BR16, BR38, BR41). Phụ trách: Ân.
 */
class DocumentController extends Controller
{
    public function __construct(private DocumentService $docs) {}

    // ---------- Tab Documents & Tệp đính kèm (UC20) ----------

    public function index(Request $request)
    {
        $user = $request->user();
        $project = $request->filled('project') ? Project::findOrFail($request->query('project')) : null;
        abort_if($project && ! $project->roleOf($user), 403);
        $owner = $project ?? $user;

        return response()->json([
            'pages' => $owner->pages()->with(['creator:id,name', 'attachments.creator:id,name'])->orderByDesc('updated_at')->get()
                ->map(fn ($p) => $this->docs->presentPage($p, $user))->values(),
            'files' => $owner->attachments()->with('creator:id,name')->orderByDesc('id')->get()
                ->map(fn ($a) => $this->docs->presentAttachment($a, $user))->values(),
        ]);
    }

    public function store(Request $request)
    {
        $user = $request->user();
        $project = $request->filled('project_id') ? Project::findOrFail($request->input('project_id')) : null;
        abort_if($project && ! $project->isEditableBy($user), 403);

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
            'field_values' => ['sometimes', 'nullable', 'array'],
        ]);

        return response()->json([
            'attachment' => $this->docs->presentAttachment($this->docs->updateAttachment($attachment, $request->user(), $data), $request->user()),
        ]);
    }

    public function destroyAttachment(Attachment $attachment)
    {
        $this->authorize('update', $attachment);

        return response()->json(['batch_id' => $this->docs->deleteAttachment($attachment)]);
    }

    // ---------- Page (UC21, BR41) ----------

    public function storePage(Request $request)
    {
        $user = $request->user();
        $data = $request->validate([
            'project_id' => ['nullable', 'integer', 'exists:projects,id'],
            'title' => ['nullable', 'string', 'max:255'],
            'icon' => ['nullable', 'string', 'max:40'],
            'content' => ['nullable', 'array'],
            'field_values' => ['nullable', 'array'],
        ]);
        $project = ! empty($data['project_id']) ? Project::findOrFail($data['project_id']) : null;
        abort_if($project && ! $project->isEditableBy($user), 403);

        $page = $this->docs->createPage($project ?? $user, $user, $data);

        return response()->json(['page' => $this->docs->presentPage($page, $user)], 201);
    }

    public function showPage(Request $request, Page $page)
    {
        $this->authorize('view', $page);

        return response()->json(['page' => $this->docs->presentPage($page, $request->user())]);
    }

    public function updatePage(Request $request, Page $page)
    {
        $this->authorize('update', $page);
        $data = $request->validate([
            'title' => ['sometimes', 'nullable', 'string', 'max:255'],
            'icon' => ['sometimes', 'nullable', 'string', 'max:40'],
            'content' => ['sometimes', 'nullable', 'array'],
            'content_text' => ['sometimes', 'nullable', 'string'],
            'field_values' => ['sometimes', 'nullable', 'array'],
        ]);

        return response()->json([
            'page' => $this->docs->presentPage($this->docs->updatePage($page, $request->user(), $data), $request->user()),
        ]);
    }

    public function destroyPage(Page $page)
    {
        $this->authorize('update', $page);

        return response()->json(['batch_id' => $this->docs->deletePage($page)]);
    }

    public function editingPage(Request $request, Page $page)
    {
        $this->authorize('update', $page);

        return response()->json(['editors' => $this->docs->editing($page, $request->user(), $request->boolean('stop'))]);
    }

    private function storeFor(Request $request, Task|Page|Project|User $owner)
    {
        if ($request->has('url')) {
            $data = $request->validate([
                'url' => ['required', 'string', 'max:1000'],
                'name' => ['nullable', 'string', 'max:255'],
            ]);
            $attachment = $this->docs->addLink($owner, $request->user(), $data['url'], $data['name'] ?? null);
        } else {
            $request->validate([
                'file' => ['required', 'file', 'max:10240'],
            ], [
                'file.max' => 'Each file can be up to 10 MB.',
            ]);
            $attachment = $this->docs->upload($owner, $request->user(), $request->file('file'));
        }

        return response()->json([
            'attachment' => $this->docs->presentAttachment($attachment, $request->user()),
        ], 201);
    }
}
