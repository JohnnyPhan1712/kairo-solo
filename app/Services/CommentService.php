<?php

namespace App\Services;

use App\Models\Comment;
use App\Models\Message;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;

/**
 * Module Dự án, bình luận, Messages (UC15–UC19). Phụ trách: Chiến. Bình luận của việc (UC18) và trả lời message (UC19)
 * cùng một bảng; luật ở BR15.
 */
class CommentService
{
    public function __construct(private AuditService $audit) {}

    public function add(Task|Message $on, User $author, string $body, array $mentions): Comment
    {
        $comment = Comment::create([
            $on instanceof Task ? 'task_id' : 'message_id' => $on->id,
            'author_id' => $author->id,
            'body' => $body,
            'mentions' => $this->members($on, $mentions),
        ]);
        if ($on instanceof Message) {
            $on->update(['last_activity_at' => now()]); // UC19 1a: trả lời đưa message lên đầu
        }

        return $comment;
    }

    /** UC19: message mới của dự án, báo mọi thành viên (BR15). */
    public function send(Project $project, User $author, string $title, string $body, array $mentions): Message
    {
        return $project->messages()->create([
            'author_id' => $author->id,
            'title' => $title,
            'body' => $body,
            'mentions' => $this->members($project, $mentions),
            'last_activity_at' => now(),
        ]);
    }

    /** UC19 1b: xóa mềm message kèm trả lời trong một lô (cascade của Message), Undo được (BR37, BR38). */
    public function delete(Comment|Message $item): string
    {
        return $this->audit->batch(fn () => $item->delete());
    }

    /** Message của dự án, bài mới nhất (message hoặc trả lời) trước. */
    public function messages(Project $project): array
    {
        return $project->messages()->with(['author:id,name', 'comments' => fn ($q) => $q->with('author:id,name')->orderBy('id')])
            ->latest('last_activity_at')->latest('id')->get()->map($this->presentMessage(...))->all();
    }

    public function presentMessage(Message $message): array
    {
        $message->loadMissing(['author:id,name', 'comments.author:id,name']);

        return [
            'id' => $message->id,
            'project_id' => $message->project_id,
            'author' => $message->author->only('id', 'name'),
            'title' => $message->title,
            'body' => $message->body,
            'mentions' => $message->mentions ?? [],
            'created_at' => $message->created_at->toIso8601String(),
            'replies' => $message->comments->sortBy('id')->map($this->present(...))->values()->all(),
        ];
    }

    /** UC18 3a: đổi nội dung thì ghi edited_at (Auditable ghi dòng updated cho body). */
    public function edit(Comment $comment, string $body, array $mentions): Comment
    {
        if ($body !== $comment->body) {
            $comment->update(['body' => $body, 'mentions' => $this->members($comment->auditContainer(), $mentions), 'edited_at' => now()]);
        }

        return $comment;
    }

    public function present(Comment $comment): array
    {
        $comment->loadMissing('author:id,name');

        return [
            'id' => $comment->id,
            'author' => $comment->author->only('id', 'name'),
            'body' => $comment->body,
            'mentions' => $comment->mentions ?? [],
            'edited' => (bool) $comment->edited_at,
            'created_at' => $comment->created_at->toIso8601String(),
        ];
    }

    /** BR15: chỉ nhắc thành viên hiện tại của dự án; ai không còn là thành viên thì bỏ. */
    private function members(Task|Message|Project $on, array $ids): ?array
    {
        $ids = ($on instanceof Project ? $on : $on->project)->members()->whereIn('user_id', $ids)->pluck('user_id')->sort()->values()->all();

        return $ids ?: null;
    }
}
