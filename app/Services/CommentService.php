<?php

namespace App\Services;

use App\Models\Comment;
use App\Models\Message;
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
        return Comment::create([
            $on instanceof Task ? 'task_id' : 'message_id' => $on->id,
            'author_id' => $author->id,
            'body' => $body,
            'mentions' => $this->members($on, $mentions),
        ]);
    }

    /** UC18 3a: đổi nội dung thì ghi edited_at (Auditable ghi dòng updated cho body). */
    public function edit(Comment $comment, string $body, array $mentions): Comment
    {
        if ($body !== $comment->body) {
            $comment->update(['body' => $body, 'mentions' => $this->members($comment->auditContainer(), $mentions), 'edited_at' => now()]);
        }

        return $comment;
    }

    /** UC18 3b: xóa mềm trong một lô để Undo (BR37). */
    public function delete(Comment $comment): string
    {
        return $this->audit->batch(fn () => $comment->delete());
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
    private function members(Task|Message $on, array $ids): ?array
    {
        $ids = $on->project->members()->whereIn('user_id', $ids)->pluck('user_id')->sort()->values()->all();

        return $ids ?: null;
    }
}
