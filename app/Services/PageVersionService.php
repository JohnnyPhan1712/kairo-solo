<?php

namespace App\Services;

use App\Models\Page;
use App\Models\PageVersion;
use App\Models\Project;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Lịch sử phiên bản của Page kiểu Asana (BR05.02, UC12.02): gom tự động theo khung 30 phút cùng tác giả,
 * tách mốc khi đổi người, khi khôi phục hoặc khi AI viết lại biên bản họp; tải lười nội dung từng phiên bản.
 */
class PageVersionService
{
    private int $skipping = 0;

    private bool $forcing = false;

    private ?int $forcedActor = null;

    public function __construct(private AuditService $audit) {}

    /** Tạm bỏ qua ghi phiên bản (dùng khi Commenter chỉ tô vàng chữ để bình luận). */
    public function skip(callable $fn): mixed
    {
        $this->skipping++;
        try {
            return $fn();
        } finally {
            $this->skipping--;
        }
    }

    /** Ép tạo phiên bản mới thay vì gộp 30 phút (dùng cho Restore và AI viết lại biên bản họp). */
    public function forceNew(?int $actorId, callable $fn): mixed
    {
        [$forcing, $actor] = [$this->forcing, $this->forcedActor];
        [$this->forcing, $this->forcedActor] = [true, $actorId];
        try {
            return $fn();
        } finally {
            [$this->forcing, $this->forcedActor] = [$forcing, $actor];
        }
    }

    /** Ghi nhận trạng thái hiện tại của Page vào bảng page_versions (tự gộp 30 phút cùng tác giả). */
    public function record(Page $page, bool $created = false): ?PageVersion
    {
        if ($this->skipping > 0) {
            return null;
        }

        $actorId = $this->forcing ? $this->forcedActor : $this->audit->actorId();
        if ($created && ! $this->forcing && $actorId === null) {
            $actorId = $page->creator_id;
        }

        $last = $page->versions()->latest('id')->first();

        // Chỉ thêm hoặc bỏ dấu tô bình luận gắn chữ (comment mark), nội dung không đổi thì không nhiễu lịch sử
        if (! $created && ! $this->forcing && $last
            && $last->title === (string) $page->title
            && self::stripComments($last->content) == self::stripComments($page->content)) {
            return $last;
        }

        $now = now();
        if (! $this->forcing && $last && $actorId !== null && $last->user_id === $actorId
            && $last->created_at->gt($now->copy()->subMinutes(PageVersion::MERGE_MINUTES))) {
            $last->update([
                'title' => (string) $page->title,
                'content' => $page->content,
                'saved_at' => $now,
            ]);

            return $last;
        }

        return PageVersion::create([
            'page_id' => $page->id,
            'user_id' => $actorId,
            'title' => (string) $page->title,
            'content' => $page->content,
            'saved_at' => $now,
            'created_at' => $now,
        ]);
    }

    /** Danh sách phiên bản gọn (không mang cột JSON content), mới nhất trước, 30 mục một trang. */
    public function list(Page $page, User $user, int $perPage = 30): array
    {
        abort_unless($this->canView($page, $user), 403);

        // Bảo đảm page luôn có ít nhất 1 phiên bản (phòng trường hợp dữ liệu tạo trực tiếp bỏ qua event)
        $latestId = $page->versions()->max('id');
        if (! $latestId) {
            $v = $this->forceNew($page->creator_id, fn () => $this->record($page, true));
            $latestId = $v?->id;
        }

        $paginator = $page->versions()
            ->select(['id', 'page_id', 'user_id', 'title', 'saved_at', 'created_at'])
            ->with('user:id,name')
            ->latest('id')
            ->simplePaginate($perPage);

        $rows = $paginator->getCollection()->map(fn (PageVersion $v) => [
            'id' => $v->id,
            'user' => $v->user?->only('id', 'name'),
            'title' => $v->title,
            'at' => $v->saved_at->toIso8601String(),
            'is_current' => $v->id === $latestId,
        ])->values()->all();

        return [
            'data' => $rows,
            'next_page_url' => $paginator->nextPageUrl(),
            'can_restore' => $this->restoreBlockReason($page, $user) === null,
        ];
    }

    /** Lấy đầy đủ tiêu đề và nội dung JSON của một phiên bản cụ thể (tải lười khi bấm chọn). */
    public function show(Page $page, PageVersion $version, User $user): array
    {
        abort_unless($this->canView($page, $user), 403);
        abort_unless($version->page_id === $page->id, 404);
        $version->loadMissing('user:id,name');

        return [
            'id' => $version->id,
            'title' => $version->title,
            'content' => $version->content ?? ['type' => 'doc', 'content' => [['type' => 'paragraph']]],
            'at' => $version->saved_at->toIso8601String(),
            'user' => $version->user?->only('id', 'name'),
        ];
    }

    /** Khôi phục Page về một phiên bản cũ: luôn ghi thành phiên bản mới, giữ nguyên bản hiện tại trong lịch sử. */
    public function restore(Page $page, PageVersion $version, User $user): Page
    {
        abort_unless($version->page_id === $page->id, 404);
        if ($reason = $this->restoreBlockReason($page, $user)) {
            abort(403, $reason);
        }

        return DB::transaction(function () use ($page, $version, $user) {
            /** @var Page $locked */
            $locked = Page::lockForUpdate()->findOrFail($page->id);
            if ($locked->title === $version->title && $locked->content == $version->content) {
                return $locked;
            }

            $this->audit->batch(fn () => $this->forceNew($user->id, function () use ($locked, $version) {
                $locked->title = $version->title;
                $locked->content = $version->content;
                $locked->save();
            }));

            return $locked->fresh();
        });
    }

    /** Quyền xem lịch sử phiên bản: thành viên dự án với page dự án, chủ sở hữu với page cá nhân (không mở qua link gắn chỉ đọc). */
    public function canView(Page $page, User $user): bool
    {
        if (! $page->project_id) {
            return $page->user_id === $user->id;
        }

        return (bool) Project::withTrashed()->find($page->project_id)?->roleOf($user);
    }

    /** Lý do chặn khôi phục (null = được phép): page/dự án trong Trash, dự án lưu trữ, hoặc không có quyền sửa. */
    private function restoreBlockReason(Page $page, User $user): ?string
    {
        if ($page->trashed()) {
            return 'Restore the page from Trash first.';
        }
        if (! $page->project_id) {
            return $page->user_id === $user->id ? null : 'You cannot restore this page.';
        }
        $project = Project::withTrashed()->find($page->project_id);
        if (! $project || $project->trashed()) {
            return 'Restore the project first.';
        }
        if ($project->archived_at) {
            return 'Archived projects are read-only.';
        }

        return $project->isEditableBy($user) ? null : 'You no longer have edit access to this project.';
    }

    /** Bỏ mark `comment` khỏi cây JSON Tiptap để so sánh nội dung thực sự giữa 2 lần lưu. */
    private static function stripComments(mixed $node): mixed
    {
        if (! is_array($node)) {
            return $node;
        }
        if (isset($node['marks']) && is_array($node['marks'])) {
            $marks = array_values(array_filter($node['marks'], fn ($m) => ($m['type'] ?? null) !== 'comment'));
            if ($marks) {
                $node['marks'] = $marks;
            } else {
                unset($node['marks']);
            }
        }
        if (isset($node['content']) && is_array($node['content'])) {
            $node['content'] = array_map(self::stripComments(...), $node['content']);
        }

        return $node;
    }
}
