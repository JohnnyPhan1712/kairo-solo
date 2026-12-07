<?php

namespace App\Services;

use App\Models\Comment;
use App\Models\InboxNotification;
use App\Models\Message;
use App\Models\Page;
use App\Models\Project;
use App\Models\Task;
use App\Models\User;
use App\Support\Html;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Module Dự án, bình luận, Messages (UC03.01–UC03.03, UC09.01–UC09.02). Phụ trách: Chiến. Bình luận của việc (UC09.01) và trả lời message (UC09.02)
 * cùng một bảng; luật ở BR09.01.
 */
class CommentService
{
    public function __construct(private AuditService $audit) {}

    /** Đợt 24: bình luận soạn bằng editor là HTML (lọc như mô tả việc); S4: chữ thường có dạng thẻ thì thoát ký tự. */
    public static function body(string $body): string
    {
        $body = Html::safe($body);
        // UC09.01 3c: editor gửi "<p></p>" khi để trống; chỉ có ảnh vẫn là bình luận
        if (trim(Html::plain($body)) === '' && ! str_contains($body, '<img')) {
            throw ValidationException::withMessages(['body' => 'Write something first.']);
        }

        return $body;
    }

    /** $thread, $quote: bình luận gắn chữ của page (Đợt 24), luồng là id dấu tô trong nội dung page. */
    public function add(Task|Message|Page $on, User $author, string $body, array $mentions, ?string $thread = null, ?string $quote = null): Comment
    {
        $comment = Comment::create([
            match (true) {
                $on instanceof Task => 'task_id', $on instanceof Page => 'page_id', default => 'message_id'
            } => $on->id,
            'author_id' => $author->id,
            'body' => self::body($body),
            'mentions' => $this->members($on, $mentions),
            'thread' => $on instanceof Page ? $thread : null,
            'quote' => $on instanceof Page && $quote !== null && ! Comment::where('page_id', $on->id)->where('thread', $thread)->exists() ? mb_substr($quote, 0, 500) : null,
        ]);
        if ($on instanceof Message) {
            $on->update(['last_activity_at' => now()]); // UC09.02 1a: trả lời đưa message lên đầu
        }
        if ($on instanceof Task) {
            app(CollaboratorService::class)->follow($on, [$author->id, ...$comment->mentions ?? []]); // 2026-12-01, như Asana
        }
        $this->notify($on, $author, $comment->body, $comment->mentions ?? [], true);

        return $comment;
    }

    /** UC09.02: message mới của dự án, báo mọi thành viên (BR09.01). */
    public function send(Project $project, User $author, string $title, string $body, array $mentions): Message
    {
        $message = $project->messages()->create([
            'author_id' => $author->id,
            'title' => $title,
            'body' => self::body($body), // 2026-11-30: soạn bằng editor như trả lời; chữ thường (MCP, message cũ) giữ nguyên
            'mentions' => $this->members($project, $mentions),
            'last_activity_at' => now(),
        ]);
        $this->notify($message, $author, $message->body, $message->mentions ?? []);

        return $message;
    }

    /**
     * 2026-11-19, Inbox: người được nhắc nhận dòng @mention; bình luận trên việc dự án còn báo collaborator của việc
     * (2026-12-01; trước đó người phụ trách, người tạo, người đã bình luận) (BR09.01, như email gom). Message mới báo mọi thành viên; trả lời ($reply) báo người viết message và
     * người đã trả lời (2026-11-30). Page chỉ báo người được nhắc.
     */
    private function notify(Task|Message|Page $on, User $author, string $body, array $mentions, bool $reply = false): void
    {
        $data = ['excerpt' => Str::limit(preg_replace('/\s+/', ' ', Html::plain($body)), 160)];
        $task = $on instanceof Task ? $on : null;
        if (! $task) {
            $data += $on instanceof Page
                ? ['title' => $on->title ?: 'Untitled page', 'url' => "/projects/{$on->project_id}?view=documents&page={$on->id}"]
                : ['title' => $on->title, 'url' => "/projects/{$on->project_id}?view=messages&message={$on->id}", 'message_id' => $on->id, 'project' => $on->project->name, 'reply' => $reply];
        }
        foreach ($mentions as $id) {
            InboxNotification::send($id, 'mention', $task, $author->id, $data);
        }
        if ($on instanceof Message) {
            $on->project->members()->whereNotIn('user_id', [...$mentions, $author->id])
                ->when($reply, fn ($q) => $q->whereIn('user_id', $on->comments()->pluck('author_id')->push($on->author_id)))
                ->pluck('user_id')->each(fn ($id) => InboxNotification::send($id, 'message', null, $author->id, $data));
        }
        if (! $task?->project) {
            return; // việc "Only me" không có thành viên nào khác
        }
        // 2026-12-01, như Asana: collaborator của việc (người được @ đã có dòng mention)
        collect(CollaboratorService::recipients($task, $author->id))->diff($mentions)
            ->each(fn ($id) => InboxNotification::send($id, 'comment', $task, $author->id, $data));
    }

    /** UC09.02 1b: xóa mềm message kèm trả lời trong một lô (cascade của Message), Undo được (BR15.04, BR15.07). */
    public function delete(Comment|Message $item): string
    {
        return $this->audit->batch(fn () => $item->delete());
    }

    /** Message của dự án, bài mới nhất (message hoặc trả lời) trước. */
    public function messages(Project $project): array
    {
        return $project->messages()->with(['author:id,name', 'comments.author:id,name'])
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

    /** UC09.01 3a: đổi nội dung thì ghi edited_at (Auditable ghi dòng updated cho body). */
    public function edit(Comment $comment, string $body, array $mentions): Comment
    {
        $body = self::body($body); // so bản đã lọc: lưu lại y nguyên thì không gắn "(edited)"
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
            'thread' => $comment->thread,
            'quote' => $comment->quote,
            'resolved' => (bool) $comment->resolved_at,
        ];
    }

    /** Đợt 24: Resolve / Reopen một luồng bình luận của page (mọi bình luận trong luồng cùng trạng thái). */
    public function resolve(Page $page, string $thread, bool $resolved): void
    {
        Comment::where('page_id', $page->id)->where('thread', $thread)->update(['resolved_at' => $resolved ? now() : null]);
        app(SyncService::class)->touch($page->project_id ? "project:$page->project_id" : ($page->user_id ? "user:$page->user_id" : ''));
    }

    /** BR09.01: chỉ nhắc thành viên hiện tại của dự án; ai không còn là thành viên thì bỏ. */
    private function members(Task|Message|Project|Page $on, array $ids): ?array
    {
        $project = $on instanceof Project ? $on : $on->project;
        $ids = $project ? $project->members()->whereIn('user_id', $ids)->pluck('user_id')->sort()->values()->all() : [];

        return $ids ?: null;
    }
}
