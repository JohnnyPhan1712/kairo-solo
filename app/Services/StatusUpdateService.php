<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\InboxNotification;
use App\Models\Project;
use App\Models\ProjectMember;
use App\Models\StatusUpdate;
use App\Models\User;
use App\Support\Html;
use Carbon\CarbonImmutable;
use Illuminate\Support\Str;

/** BR110: bài cập nhật trạng thái và dữ liệu tab Overview của dự án. */
class StatusUpdateService
{
    // shortcut: trang dự án chỉ nạp 100 bài mới nhất kèm nội dung; nhiều hơn thì nạp dần theo trang
    const LIMIT = 100;

    public function __construct(private AuditService $audit) {}

    /** Đăng bài và báo Inbox mọi thành viên khác; không đặt tên thì "<dự án> - Nov 30" như Asana. */
    public function send(Project $project, User $author, array $data): StatusUpdate
    {
        $update = $project->statusUpdates()->create([
            'author_id' => $author->id, 'status' => $data['status'], 'body' => $data['body'] ?? null,
            'title' => trim($data['title'] ?? '') ?: "$project->name - ".now($author->timezone)->format('M j'),
        ]);
        $notice = ['project_id' => $project->id, 'project' => $project->name, 'update_id' => $update->id, 'title' => $update->title, 'status' => $update->status,
            'url' => "/projects/$project->id?status=$update->id", 'excerpt' => Str::limit(Str::squish(Html::plain($update->body)), 160) ?: null];
        $project->members()->pluck('user_id')->each(fn ($id) => InboxNotification::send($id, 'status', null, $author->id, $notice));

        return $update;
    }

    public function edit(StatusUpdate $update, array $data): void
    {
        $update->fill($data);
        $update->isDirty() && $update->fill(['edited_at' => now()])->save();
    }

    /** Trả mã lô cho Undo. */
    public function delete(StatusUpdate $update): string
    {
        return $this->audit->batch(fn () => $update->delete());
    }

    public function present(StatusUpdate $u, User $viewer): array
    {
        return [
            'id' => $u->id, 'status' => $u->status, 'title' => $u->title, 'body' => (string) $u->body,
            'by' => $u->author->name ?? 'Someone', 'author' => $u->author_id,
            'at' => $u->created_at->toIso8601String(), 'edited' => (bool) $u->edited_at,
            'can' => $viewer->can('update', $u),
        ];
    }

    /** Dữ liệu tab Overview và menu Set status: mô tả, thành viên kèm vai trò, bài cập nhật (mới trước), ai tạo dự án. */
    public function overview(Project $project, User $viewer): array
    {
        $created = AuditLog::where(['auditable_type' => 'project', 'auditable_id' => $project->id, 'action' => 'created'])->with('user:id,name')->first();
        $members = $project->members()->with('user:id,name')->get();
        $joined = AuditLog::where(['auditable_type' => 'project_member', 'action' => 'created'])->whereIn('auditable_id', $members->pluck('id'))->orderBy('id')->pluck('created_at', 'auditable_id');
        $order = array_flip([ProjectMember::OWNER, ProjectMember::EDITOR, ProjectMember::COMMENTER, ProjectMember::VIEWER]);

        return [
            'project' => $project->id, 'status' => $project->status, 'description' => (string) $project->description,
            'members' => $members->filter(fn ($m) => (bool) $m->user)
                ->sortBy(fn ($m) => [$order[$m->role] ?? 9, mb_strtolower($m->user->name)])
                ->map(fn ($m) => ['id' => $m->user_id, 'name' => $m->user->name, 'role' => $m->role, 'at' => isset($joined[$m->id]) ? CarbonImmutable::parse($joined[$m->id])->toIso8601String() : null])->values()->all(),
            'updates' => $project->statusUpdates()->with('author:id,name')->latest('id')->limit(self::LIMIT)->get()
                ->each(fn (StatusUpdate $u) => $u->setRelation('project', $project))
                ->map(fn (StatusUpdate $u) => $this->present($u, $viewer))->all(),
            'created' => ['by' => $created?->user?->name, 'at' => $project->created_at?->toIso8601String()],
        ];
    }
}
