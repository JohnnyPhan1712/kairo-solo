<?php

namespace App\Http\Controllers;

use App\Models\Comment;
use App\Models\Message;
use App\Models\Page;
use App\Models\Task;
use App\Services\CommentService;
use App\Services\DocumentService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Module Dự án, bình luận, Messages (UC03.01–UC03.03, UC09.01–UC09.02). Phụ trách: Chiến. Bình luận của việc dự án (UC09.01) và trả lời message
 * (UC09.02), BR09.01.
 */
class CommentController extends Controller
{
    public function __construct(private CommentService $comments) {}

    public function index(Task $task)
    {
        $this->authorize('viewAny', [Comment::class, $task]);

        return response()->json($task->comments()->with('author:id,name')->orderBy('id')->get()->map($this->comments->present(...)));
    }

    public function store(Request $request, Task $task)
    {
        $this->authorize('create', [Comment::class, $task]);
        $data = $this->validated($request);

        return response()->json($this->comments->present($this->comments->add($task, $request->user(), $data['body'], $data['mentions'] ?? [])), 201);
    }

    /** UC09.02 1a: trả lời message là một bình luận của message (một cấp, BR09.01). */
    public function reply(Request $request, Message $message)
    {
        $this->authorize('reply', $message);
        $data = $this->validated($request);

        return response()->json($this->comments->present($this->comments->add($message, $request->user(), $data['body'], $data['mentions'] ?? [])), 201);
    }

    // ---- Đợt 24: bình luận gắn chữ của page dự án (như Asana)
    public function pageIndex(Page $page)
    {
        $this->authorize('viewOnPage', [Comment::class, $page]);

        return response()->json($page->comments()->with('author:id,name')->orderBy('id')->get()->map($this->comments->present(...)));
    }

    public function pageStore(Request $request, Page $page)
    {
        $this->authorize('createOnPage', [Comment::class, $page]);
        $data = $this->validated($request) + $request->validate([
            'thread' => ['required', 'string', 'max:36', 'regex:/^[A-Za-z0-9-]+$/'],
            'quote' => ['sometimes', 'nullable', 'string', 'max:2000'],
            // Commenter không lưu được page: máy chủ tự tô đoạn chữ của luồng mới (DocumentService::markThread)
            'mark' => ['sometimes', 'array:from,to,text'],
            'mark.from' => ['required_with:mark', 'integer', 'min:0'],
            'mark.to' => ['required_with:mark', 'integer', 'gt:mark.from'],
            'mark.text' => ['required_with:mark', 'string', 'max:1048576'],
        ]);
        $comment = DB::transaction(function () use ($page, $request, $data) {
            if (isset($data['mark'])) {
                app(DocumentService::class)->markThread($page, $request->user(), $data['thread'], $data['mark']);
            }

            return $this->comments->add($page, $request->user(), $data['body'], $data['mentions'] ?? [], $data['thread'], $data['quote'] ?? null);
        });

        return response()->json($this->comments->present($comment), 201);
    }

    public function pageResolve(Request $request, Page $page, string $thread)
    {
        $this->authorize('resolveOnPage', [Comment::class, $page]);
        $this->comments->resolve($page, $thread, $request->boolean('resolved', true));

        return response()->json(['resolved' => $request->boolean('resolved', true)]);
    }

    public function update(Request $request, Comment $comment)
    {
        $this->authorize('update', $comment);
        $data = $this->validated($request);

        return response()->json($this->comments->present($this->comments->edit($comment, $data['body'], $data['mentions'] ?? [])));
    }

    public function destroy(Comment $comment)
    {
        $this->authorize('update', $comment);

        return response()->json(['batch_id' => $this->comments->delete($comment)]);
    }

    /** UC09.01 3c: nội dung rỗng (chỉ khoảng trắng cũng là rỗng sau TrimStrings) không gửi. */
    private function validated(Request $request): array
    {
        return $request->validate([
            'body' => ['required', 'string', 'max:65535'],
            'mentions' => ['sometimes', 'array', 'max:100'],
            'mentions.*' => ['integer'],
        ]);
    }
}
