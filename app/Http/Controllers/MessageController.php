<?php

namespace App\Http\Controllers;

use App\Models\Message;
use App\Models\Project;
use App\Services\CommentService;
use Illuminate\Http\Request;

/**
 * Module Dự án, bình luận, Messages (UC04.01–UC04.03, UC04.07–UC04.08). Phụ trách: Chiến. Tab Messages của dự án (UC04.08, BR04.06); trả lời message
 * đi qua CommentController::reply.
 */
class MessageController extends Controller
{
    public function __construct(private CommentService $comments) {}

    public function index(Project $project)
    {
        $this->authorize('view', $project);

        return response()->json($this->comments->messages($project));
    }

    public function store(Request $request, Project $project)
    {
        $this->authorize('edit', $project);
        // UC04.08 2a: thiếu Subject hoặc nội dung thì báo tại ô
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'body' => ['required', 'string', 'max:65535'],
            'mentions' => ['sometimes', 'array', 'max:100'],
            'mentions.*' => ['integer'],
        ]);
        $message = $this->comments->send($project, $request->user(), $data['title'], $data['body'], $data['mentions'] ?? []);

        return response()->json($this->comments->presentMessage($message), 201);
    }

    public function destroy(Message $message)
    {
        $this->authorize('delete', $message);

        return response()->json(['batch_id' => $this->comments->delete($message)]);
    }
}
