<?php

namespace App\Http\Controllers;

use App\Models\Comment;
use App\Models\Message;
use App\Models\Task;
use App\Services\CommentService;
use Illuminate\Http\Request;

/**
 * Module Dự án, bình luận, Messages (UC16–UC20). Phụ trách: Chiến. Bình luận của việc dự án (UC19) và trả lời message
 * (UC20), BR16.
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

    /** UC20 1a: trả lời message là một bình luận của message (một cấp, BR16). */
    public function reply(Request $request, Message $message)
    {
        $this->authorize('reply', $message);
        $data = $this->validated($request);

        return response()->json($this->comments->present($this->comments->add($message, $request->user(), $data['body'], $data['mentions'] ?? [])), 201);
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

    /** UC19 3c: nội dung rỗng (chỉ khoảng trắng cũng là rỗng sau TrimStrings) không gửi. */
    private function validated(Request $request): array
    {
        return $request->validate([
            'body' => ['required', 'string', 'max:65535'],
            'mentions' => ['sometimes', 'array', 'max:100'],
            'mentions.*' => ['integer'],
        ]);
    }
}
