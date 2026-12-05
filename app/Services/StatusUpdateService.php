<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\InboxNotification;
use App\Models\Project;
use App\Models\ProjectMember;
use App\Models\StatusDraft;
use App\Models\StatusUpdate;
use App\Models\User;
use App\Support\Html;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** BR03.06, BR03.07: bài cập nhật trạng thái, bản nháp của bài và dữ liệu tab Overview của dự án. */
class StatusUpdateService
{
    // shortcut: trang dự án chỉ nạp 100 bài mới nhất kèm nội dung; nhiều hơn thì nạp dần theo trang
    const LIMIT = 100;

    /** BR03.07: nhắc viết bài mỗi thứ Sáu từ giờ này (giờ của người nhận). */
    const REMIND_HOUR = 9;

    public function __construct(private AuditService $audit, private StatusHighlightService $highlights) {}

    /** Đăng bài và báo Inbox mọi thành viên khác; không đặt tên thì "<dự án> - Nov 30" như Asana. */
    public function send(Project $project, User $author, array $data): StatusUpdate
    {
        $update = $project->statusUpdates()->create([
            'author_id' => $author->id, 'status' => $data['status'], 'body' => $data['body'] ?? null,
            'highlights' => ($data['highlights'] ?? null) ?: null, 'fields' => $data['fields'] ?? null,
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
            'highlights' => $u->highlights ?? [], 'fields' => $u->fields ?? [],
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
            'drafts' => $this->drafts($project, $viewer)->map(fn (StatusDraft $d) => $this->presentDraft($d, $viewer))->values()->all(),
            'created' => ['by' => $created?->user?->name, 'at' => $project->created_at?->toIso8601String()],
        ];
    }

    /** Chọn trạng thái ở Draft an update: tạo nháp ngay rồi mở trang soạn, như Asana. */
    public function draft(Project $project, User $author, string $status): StatusDraft
    {
        return StatusDraft::create(['project_id' => $project->id, 'author_id' => $author->id, 'status' => $status, 'fields' => ['owner']]);
    }

    /** Sửa bài đã đăng: nháp riêng của người sửa, chép nội dung bài; bài đã đổi ở nơi khác thì chép lại. */
    public function revise(StatusUpdate $update, User $editor): StatusDraft
    {
        $draft = StatusDraft::firstOrNew(['update_id' => $update->id, 'author_id' => $editor->id]);
        if (! $draft->exists || $draft->base_at != $update->edited_at) {
            $draft->fill(['project_id' => $update->project_id, 'base_at' => $update->edited_at] + $update->only(['status', 'title', 'body', 'highlights', 'fields']))->save();
        }

        return $draft;
    }

    /** Đăng nháp, hoặc lưu vào bài đang sửa. Hai người cùng bấm thì người sau nhận 404 (nháp đã đi). */
    public function publish(StatusDraft $draft, User $by, array $data): StatusUpdate
    {
        return DB::transaction(function () use ($draft, $by, $data) {
            $draft = StatusDraft::lockForUpdate()->findOrFail($draft->id)->fill($data);
            $post = $draft->only(['status', 'title', 'body', 'highlights', 'fields']);
            if ($draft->update_id) {
                abort_if(! $draft->post || $draft->post->edited_at != $draft->base_at, 409, 'Someone else changed this update while you were editing. Copy your text, then open Edit again.');
                $this->edit($draft->post, ['title' => trim($post['title']) ?: $draft->post->title] + $post);
            }
            $update = $draft->post ?? $this->send($draft->project, $by, $post);
            $draft->delete();

            return $update;
        });
    }

    /** Thêm một mục nổi bật, hoặc tính lại mục đã có ($key); trả mọi mục của nháp. */
    public function highlight(StatusDraft $draft, User $viewer, array $of, ?string $key = null): array
    {
        return DB::transaction(function () use ($draft, $viewer, $of, $key) {
            $draft = StatusDraft::lockForUpdate()->findOrFail($draft->id);
            $list = collect($draft->highlights ?? []);
            $old = $key === null ? null : $list->firstWhere('key', $key);
            abort_if($key !== null && ! $old, 404);
            abort_if(! $old && $list->count() >= StatusHighlightService::MAX, 422, 'An update can have up to '.StatusHighlightService::MAX.' highlights.');
            $block = $this->highlights->block($draft->project, $viewer, $old ?? $of, $key);
            $list = $old ? $list->map(fn ($b) => $b['key'] === $key ? $block : $b) : $list->push($block);
            $draft->update(['highlights' => $list->values()->all()]);

            return $draft->highlights;
        });
    }

    public function dropHighlight(StatusDraft $draft, string $key): array
    {
        return DB::transaction(function () use ($draft, $key) {
            $draft = StatusDraft::lockForUpdate()->findOrFail($draft->id);
            $draft->update(['highlights' => collect($draft->highlights ?? [])->reject(fn ($b) => $b['key'] === $key)->values()->all()]);

            return $draft->highlights;
        });
    }

    /**
     * Nháp bài mới của mình và nháp mình cùng soạn, sửa gần nhất trước.
     *
     * @return Collection<int, StatusDraft>
     */
    public function drafts(Project $project, User $viewer): Collection
    {
        return $project->isEditableBy($viewer) ? StatusDraft::where('project_id', $project->id)->whereNull('update_id')
            ->where(fn ($q) => $q->where('author_id', $viewer->id)->orWhereJsonContains('collaborators', $viewer->id))
            ->with('author:id,name')->latest('updated_at')->latest('id')->limit(self::LIMIT)->get()->toBase() : collect();
    }

    public function presentDraft(StatusDraft $d, User $viewer): array
    {
        return [
            'id' => $d->id, 'update' => $d->update_id, 'status' => $d->status, 'title' => $d->title, 'body' => (string) $d->body,
            'highlights' => $d->highlights ?? [], 'fields' => $d->fields ?? [], 'collaborators' => $d->collaborators ?? [],
            'by' => $d->author->name ?? 'Someone', 'author' => $d->author_id, 'mine' => $d->author_id === $viewer->id,
            'at' => $d->updated_at?->toIso8601String(),
        ];
    }

    /** BR03.07: thứ Sáu, nhắc người bật Remind me (mỗi dự án) qua Inbox; tuần này dự án đã có bài thì thôi. */
    public function remind(User $user): void
    {
        $now = now($user->timezone);
        if (! $now->isFriday() || $now->hour < self::REMIND_HOUR) {
            return;
        }
        $today = $now->toDateString();
        $week = $now->copy()->startOfWeek(CarbonInterface::MONDAY)->utc();
        $due = $user->memberships()->where('status_reminder', true)->whereIn('role', ProjectMember::WORKERS)
            ->where(fn ($q) => $q->whereNull('status_reminded_on')->orWhere('status_reminded_on', '<', $today))
            ->whereHas('project', fn ($q) => $q->whereNull('archived_at')->whereDoesntHave('statusUpdates', fn ($u) => $u->where('created_at', '>=', $week)))
            ->with('project:id,name')->get();
        foreach ($due as $m) {
            DB::transaction(function () use ($m, $user, $today) {
                // giành quyền nhắc: lần chạy chồng không có dòng nào được cập nhật
                $won = ProjectMember::whereKey($m->id)->where(fn ($q) => $q->whereNull('status_reminded_on')->orWhere('status_reminded_on', '<', $today))->update(['status_reminded_on' => $today]);
                $won && InboxNotification::send($user->id, 'status_reminder', data: ['project_id' => $m->project_id, 'project' => $m->project->name, 'url' => "/projects/$m->project_id?view=overview"]);
            });
        }
    }
}
