<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\Field;
use App\Models\Page;
use App\Models\Project;
use App\Models\ProjectMember;
use App\Models\Task;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Database\QueryException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use LogicException;

/**
 * Lịch sử và khôi phục (UC40–UC43, FR40–FR44, BR36–BR38): ghi nhật ký, Undo theo lô,
 * Restore this value, History, Activity, Trash. Singleton (AppServiceProvider) vì giữ lô đang mở.
 */
class AuditService
{
    const MERGE_MINUTES = 5;    // BR36
    const UNDO_SECONDS = 60;    // toast 6 giây (FR41) + trễ mạng; quá hạn thì chỉ còn Trash (BR38)
    const TRASH_DAYS = 30;      // BR38
    const TRASHABLE = ['task', 'project', 'page', 'comment', 'message', 'attachment', 'calendar_source'];

    /** Đang tạo lại mục xóa hẳn khi Undo: sự kiện created ghi thành restored. */
    public bool $recreating = false;

    private ?string $batch = null;

    // ---------- Ghi (FR40) ----------

    /** Chạy một thao tác trong một giao dịch, mọi dòng nhật ký chung batch_id; trả batch_id cho nút Undo. */
    public function batch(callable $fn): string
    {
        if ($this->batch) {
            $fn();

            return $this->batch;
        }

        $this->batch = (string) Str::uuid();
        try {
            DB::transaction($fn);

            return $this->batch;
        } finally {
            $this->batch = null;
        }
    }

    public function requireBatch(Model $model): void
    {
        if (! $this->batch) {
            throw new LogicException('Xóa '.class_basename($model).' phải chạy trong AuditService::batch() để Undo được (BR37).');
        }
    }

    public function record(Model $model, string $action, ?array $old = null, ?array $new = null): AuditLog
    {
        $ua = request()->userAgent();

        return AuditLog::create([
            'user_id' => Auth::id(), // rỗng khi hệ thống làm (đồng bộ, webhook)
            'project_id' => $model->auditProjectId(),
            'action' => $action,
            'auditable_type' => $model->getMorphClass(),
            'auditable_id' => $model->getKey(),
            'old_values' => $old ?: null,
            'new_values' => $new ?: null,
            'batch_id' => $this->batch,
            'ip' => request()->ip(),
            'user_agent' => $ua ? mb_substr($ua, 0, 255) : null,
        ]);
    }

    public function recordUpdate(Model $model): void
    {
        [$old, $new] = $this->diff($model);
        if (! $old && ! $new) {
            return;
        }

        $action = 'updated';
        if ($model instanceof Task && array_key_exists('status', $new)) {
            if ($new['status'] === Task::DONE) {
                $action = 'completed';
            } elseif ($old['status'] === Task::DONE) {
                $action = 'reopened';
            }
        }

        // BR36: sửa liên tiếp cùng người, cùng trường trong 5 phút gộp một dòng (giữ cũ đầu tiên, mới cuối cùng)
        if ($action === 'updated' && ! $this->batch && $target = $this->mergeTarget($model, array_keys($new))) {
            DB::table('audit_logs')->where('id', $target->id)->update(['new_values' => json_encode($new)]);

            return;
        }

        $this->record($model, $action, $old, $new);
    }

    /** Chỉ trường thay đổi trong danh sách theo dõi; field_values tách theo từng field (field_values.<id>). */
    private function diff(Model $model): array
    {
        $old = $new = [];
        foreach (array_intersect(array_keys($model->getChanges()), $model->auditFields()) as $key) {
            $before = $model->auditValue($key, $model->getRawOriginal($key));
            $after = $model->auditValue($key, $model->getAttributes()[$key]);

            if ($key !== 'field_values') {
                [$old[$key], $new[$key]] = [$before, $after];
                continue;
            }

            $before = $before ?? [];
            $after = $after ?? [];
            foreach (array_keys($before + $after) as $id) {
                if (($before[$id] ?? null) !== ($after[$id] ?? null)) {
                    [$old["field_values.$id"], $new["field_values.$id"]] = [$before[$id] ?? null, $after[$id] ?? null];
                }
            }
        }

        // BR10: field cá nhân trên việc dự án chỉ chủ thấy, nên không đưa vào History/Activity của cả nhóm
        $ids = array_map(fn ($k) => (int) substr($k, 13), preg_grep('/^field_values\./', array_keys($new)));
        if ($model instanceof Task && $model->project_id && $ids) {
            foreach (Field::whereIn('id', $ids)->whereNotNull('user_id')->pluck('id') as $id) {
                unset($old["field_values.$id"], $new["field_values.$id"]);
            }
        }

        return [$old, $new];
    }

    private function mergeTarget(Model $model, array $keys): ?AuditLog
    {
        $last = $model->auditLogs()->latest('id')->first();
        $lastKeys = array_keys($last->new_values ?? []);
        sort($keys);
        sort($lastKeys);

        return $last
            && Auth::id() !== null
            && $last->user_id === Auth::id()
            && $last->action === 'updated'
            && $last->batch_id === null
            && $last->created_at->gt(now()->subMinutes(self::MERGE_MINUTES))
            && $lastKeys === $keys ? $last : null;
    }

    // ---------- Undo (UC40) ----------

    public function undo(string $batch, User $user): string
    {
        $logs = AuditLog::where('batch_id', $batch)->orderBy('id')->get();
        abort_if($logs->isEmpty(), 404);
        $root = $logs->first();

        // BR33, BR37: lô Import (có dòng "imported" của dự án, UC38) thì người nhập hoặc Chủ dự án, bất cứ lúc nào
        if ($logs->contains('action', 'imported')) {
            $allowed = $root->user_id === $user->id || $this->project($root->project_id)?->roleOf($user) === ProjectMember::OWNER;
        } else {
            $allowed = $root->user_id === $user->id && $root->created_at->gt(now()->subSeconds(self::UNDO_SECONDS));
        }
        abort_unless($allowed, 403);
        $this->abortIfBlocked($root, $this->find($root->auditable_type, $root->auditable_id), $user);

        return $this->safely(fn () => $this->batch(fn () => $logs->reverse()->each(fn ($log) => $this->reverse($log))));
    }

    /** Dữ liệu đã đổi khiến không tạo lại được (ví dụ thành viên đã được thêm lại): báo lỗi thay vì 500. */
    private function safely(callable $fn): string
    {
        try {
            return $fn();
        } catch (QueryException) {
            abort(422, 'This can no longer be restored because the data has changed.');
        }
    }

    private function reverse(AuditLog $log): void
    {
        $model = $this->find($log->auditable_type, $log->auditable_id);

        match ($log->action) {
            'deleted' => $this->undelete($log, $model),
            'created' => $model && ! ($model->isSoftDeletable() && $model->trashed()) ? $model->delete() : null,
            'updated', 'completed', 'reopened' => $model ? $this->apply($model, $log->old_values ?? []) : null,
            default => null,
        };
    }

    private function undelete(AuditLog $log, ?Model $model): void
    {
        if (! $model) {
            $class = Relation::getMorphedModel($log->auditable_type);
            if ($class::isSoftDeletable()) {
                return; // đã bị dọn khỏi Trash, không lấy lại được
            }
            // section, field, khối giờ... xóa hẳn: tạo lại đúng dòng cũ (BR37)
            $this->recreating = true;
            try {
                (new $class)->setRawAttributes($log->old_values)->save();
            } finally {
                $this->recreating = false;
            }

            return;
        }

        // Mục đã bị xóa riêng sau đó (dòng xóa mới hơn) thì không thuộc lô này
        if ($model->isSoftDeletable() && $model->trashed()
            && $model->auditLogs()->where('action', 'deleted')->max('id') === $log->id) {
            $model->restore();
        }
    }

    private function apply(Model $model, array $values): void
    {
        foreach ($values as $key => $value) {
            if (str_starts_with($key, 'field_values.')) {
                $fv = $model->field_values ?? [];
                $id = substr($key, 13);
                if ($value === null) {
                    unset($fv[$id]);
                } else {
                    $fv[$id] = $value;
                }
                $model->field_values = $fv;
            } else {
                $model->setAttribute($key, $value);
            }
        }

        if ($model instanceof Task && $model->isDirty('status')) {
            $model->completed_at = $model->status === Task::DONE ? now() : null;
        }
        $model->save();
    }

    // ---------- Restore this value / version (UC41) ----------

    public function restoreValue(AuditLog $log, ?string $key, User $user, bool $confirmed): void
    {
        $model = $log->auditable; // mục trong Trash: History chỉ xem (BR38)
        abort_unless($model instanceof Task || $model instanceof Page, 404);
        abort_unless(in_array($log->action, $this->restorableActions($model)), 404);

        // Page: đặt lại cả bản đã lưu ở dòng đó; việc: đặt lại giá trị cũ của một trường
        $values = $model instanceof Page
            ? array_intersect_key($log->new_values ?? [], array_flip(['title', 'content']))
            : (array_key_exists((string) $key, $log->old_values ?? []) ? [$key => $log->old_values[$key]] : []);
        abort_if(! $values, 404);
        $this->abortIfBlocked($log, $model, $user);
        if ($reason = $this->invalidValue($model, $values, $user)) {
            abort(422, $reason);
        }

        $changedLater = $model->auditLogs()->where('id', '>', $log->id)->get()
            ->contains(fn ($l) => array_intersect_key($l->new_values ?? [], $values));
        if ($changedLater && ! $confirmed) {
            abort(response()->json([
                'message' => 'This was changed again after this point. Restore anyway?',
                'needs_confirmation' => true,
            ], 409));
        }

        try {
            $this->batch(fn () => $this->apply($model, $values)); // trong lô để không gộp vào dòng cũ: luôn là dòng mới
        } catch (QueryException) {
            abort(422, 'This value is no longer valid.'); // CHECK của CSDL (BR06, BR07)
        }
    }

    /** Page: mỗi lần lưu (kể cả bản đầu) là một phiên bản; việc: dòng sửa có giá trị cũ. */
    private function restorableActions(Model $model): array
    {
        return $model instanceof Page ? ['created', 'updated'] : ['updated', 'completed', 'reopened'];
    }

    /** BR37: giá trị không còn hợp lệ thì từ chối kèm lý do. */
    private function invalidValue(Model $model, array $values, User $user): ?string
    {
        foreach ($values as $key => $value) {
            if ($key === 'status' && $value === Task::INBOX) {
                return 'Tasks cannot go back to Inbox.'; // BR02
            }
            if ($key === 'assignee_id' && $value && ($model->project_id
                ? ! $model->project->roleOf(User::find($value))
                : $value !== $model->auditOwnerId())) { // việc cá nhân không giao cho người khác
                return 'This person is no longer a member of the project.';
            }
            if ($key === 'project_id' && ($value
                ? ! $this->project($value)?->isEditableBy($user)
                : $user->id !== $model->auditOwnerId())) { // đưa về việc cá nhân: chỉ người phụ trách
                return 'You cannot move the task back there.';
            }
            if (str_starts_with($key, 'field_values.') && $value !== null) {
                $field = Field::find((int) substr($key, 13));
                $options = array_column($field?->options ?? [], 'id');
                // Field phải thuộc nơi hiện tại của việc (việc có thể đã chuyển dự án)
                $missing = ! $field
                    || ($model->project_id ? $field->project_id !== $model->project_id : $field->user_id !== $model->auditOwnerId())
                    || (in_array($field->type, ['single_select', 'multi_select']) && array_diff((array) $value, $options));
                if ($missing) {
                    return 'This section, field or option no longer exists.';
                }
            }
        }

        return null;
    }

    // ---------- Xem (UC41, UC42) ----------

    public function history(Model $model, User $user): array
    {
        abort_unless($this->canView($model, $user), 403);
        $canRestore = ! ($model->isSoftDeletable() && $model->trashed()) && ! $this->blockReason(new AuditLog, $model, $user);

        return $model->auditLogs()->with('user:id,name')->latest('id')->get()
            ->map(fn ($l) => $this->row($l) + [
                'restorable' => $canRestore && in_array($l->action, $this->restorableActions($model)),
            ])->all();
    }

    public function activity(Project $project, User $user, ?int $byUser)
    {
        abort_unless($project->roleOf($user), 403);
        $page = AuditLog::where('project_id', $project->id)
            ->when($byUser, fn ($q) => $q->where('user_id', $byUser))
            ->with('user:id,name')->latest('id')->simplePaginate(50);

        // Dòng xóa: In Trash (Chủ dự án Restore được) hoặc Permanently deleted (BR36)
        $deleted = $page->getCollection()->where('action', 'deleted');
        $alive = $this->findMany($deleted);
        $page->setCollection($page->getCollection()->map(fn ($l) => $this->row($l) + [
            'state' => $l->action !== 'deleted' ? null
                : (! ($m = $alive->get("$l->auditable_type:$l->auditable_id")) ? 'permanently_deleted'
                    : ($m->isSoftDeletable() && $m->trashed() ? 'in_trash' : 'restored')),
        ]));

        return $page;
    }

    private function row(AuditLog $l): array
    {
        return [
            'id' => $l->id,
            'user' => $l->user?->only('id', 'name'),
            'action' => $l->action,
            'type' => $l->auditable_type,
            'object_id' => $l->auditable_id,
            'old' => $l->old_values,
            'new' => $l->new_values,
            'batch_id' => $l->batch_id,
            'at' => $l->created_at->toIso8601String(),
        ];
    }

    // ---------- Trash (UC43) ----------

    /**
     * Mục người dùng đã xóa, còn trong Trash, chưa quá 30 ngày. Mục xóa kèm (nơi chứa cũng trong Trash)
     * không hiện riêng vì khôi phục nơi chứa sẽ khôi phục chúng (BR38).
     */
    public function trash(User $user, ?string $place = null, ?string $search = null): Collection
    {
        $logs = AuditLog::where('user_id', $user->id)
            ->where('action', 'deleted')
            ->whereIn('auditable_type', self::TRASHABLE)
            ->where('created_at', '>=', now()->subDays(self::TRASH_DAYS))
            ->latest('id')->get();
        $models = $this->findMany($logs);
        $projects = Project::withTrashed()->whereIn('id', $logs->pluck('project_id')->filter())->pluck('name', 'id');

        return $logs->map(function ($log) use ($models, $projects, $user) {
            $model = $models->get("$log->auditable_type:$log->auditable_id");
            if (! $model?->trashed()
                || $model->auditLogs()->where('action', 'deleted')->max('id') !== $log->id
                || $this->containerReason($log, $model)) {
                return null; // đã khôi phục, đã dọn, bị xóa lại bởi người khác, hoặc xóa kèm nơi chứa
            }
            $reason = $this->blockReason($log, $model, $user);

            return [
                'type' => $log->auditable_type,
                'id' => $log->auditable_id,
                'name' => $model->title ?? $model->name ?? Str::limit((string) $model->body, 60),
                'project_id' => $log->project_id,
                'place' => $log->project_id ? $projects[$log->project_id]
                    : ($model instanceof Task && $model->status === Task::INBOX ? 'Inbox' : 'My tasks'),
                'deleted_at' => $log->created_at->toIso8601String(),
                'days_left' => max(0, self::TRASH_DAYS - (int) $log->created_at->diffInDays(now())),
                'can_restore' => ! $reason,
                'reason' => $reason,
            ];
        })->filter()
            ->when($place, fn ($c) => $c->where('project_id', $place === 'my' ? null : (int) $place))
            ->when($search, fn ($c) => $c->filter(fn ($i) => Str::contains($i['name'], $search, true)))
            ->values();
    }

    /** Khôi phục mục cùng các mục bị xóa kèm (chung lô); từ Trash của người xóa hoặc từ Activity của Chủ dự án. */
    public function restoreFromTrash(string $type, int $id, User $user): string
    {
        abort_unless(in_array($type, self::TRASHABLE), 404);
        $model = Relation::getMorphedModel($type)::onlyTrashed()->findOrFail($id);
        $log = $model->auditLogs()->where('action', 'deleted')->latest('id')->firstOrFail();

        $isOwner = $this->project($log->project_id)?->roleOf($user) === ProjectMember::OWNER;
        abort_unless($log->user_id === $user->id || $isOwner, 403);
        $this->abortIfBlocked($log, $model, $user);

        return $this->safely(fn () => $this->batch(fn () => AuditLog::where('batch_id', $log->batch_id)->where('action', 'deleted')
            ->orderByDesc('id')->get()->each(fn ($l) => $this->undelete($l, $this->find($l->auditable_type, $l->auditable_id)))));
    }

    /** BR38: Bộ lập lịch xóa hẳn mục quá 30 ngày (tệp bị xóa theo trong Attachment); dòng nhật ký giữ nguyên. */
    public function purgeTrash(): int
    {
        $count = 0;
        // Tệp trước để mục cha xóa hẳn (cascade ở CSDL) không bỏ lại tệp trên đĩa
        foreach (['attachment', 'comment', 'message', 'page', 'task', 'project', 'calendar_source'] as $type) {
            Relation::getMorphedModel($type)::onlyTrashed()
                ->where('deleted_at', '<', now()->subDays(self::TRASH_DAYS))
                ->get() // không dùng each() (phân trang theo offset sẽ bỏ sót dòng khi vừa đọc vừa xóa)
                ->each(function ($model) use (&$count) {
                    $model->forceDelete();
                    $count++;
                });
        }

        return $count;
    }

    // ---------- Quyền ----------

    private function canView(Model $model, User $user): bool
    {
        $projectId = $model->auditProjectId();

        return $projectId ? (bool) $this->project($projectId)?->roleOf($user) : $model->auditOwnerId() === $user->id;
    }

    private function abortIfBlocked(AuditLog $log, ?Model $model, User $user): void
    {
        if ($reason = $this->blockReason($log, $model, $user)) {
            abort(403, $reason);
        }
    }

    /** Nơi chứa (việc cha, việc, message, dự án) đang trong Trash thì phải khôi phục nó trước (BR38). */
    private function containerReason(AuditLog $log, ?Model $model): ?string
    {
        if (($container = $model?->auditContainer()) && $container->isSoftDeletable() && $container->trashed()) {
            return 'Restore the '.Str::lower(Str::headline(class_basename($container))).' first.';
        }
        $project = $this->project($model?->auditProjectId() ?? $log->project_id);
        $isProject = $model instanceof Project || $log->auditable_type === 'project';

        return $project && ! $isProject && $project->trashed() ? 'Restore the project first.' : null;
    }

    /** Lý do không được khôi phục: nơi chứa đã xóa hoặc lưu trữ, hết quyền Biên tập (Bảng 2.3, BR14, BR38). */
    private function blockReason(AuditLog $log, ?Model $model, User $user): ?string
    {
        if ($reason = $this->containerReason($log, $model)) {
            return $reason;
        }

        $projectId = $model?->auditProjectId() ?? $log->project_id;
        if (! $projectId) {
            return ($model ? $model->auditOwnerId() : $log->user_id) === $user->id ? null : 'You cannot restore this item.';
        }

        $project = $this->project($projectId);
        $isProject = $model instanceof Project || $log->auditable_type === 'project';
        if ($project->archived_at) {
            return 'Archived projects are read-only.';
        }
        $role = $project->roleOf($user);

        return ($isProject ? $role === ProjectMember::OWNER : in_array($role, [ProjectMember::OWNER, ProjectMember::EDITOR]))
            ? null : 'You no longer have edit access to this project.';
    }

    // ---------- Tiện ích ----------

    private function project(?int $id): ?Project
    {
        return $id ? Project::withTrashed()->find($id) : null;
    }

    /** Tìm cả mục trong Trash. */
    private function find(string $type, int $id): ?Model
    {
        return Relation::getMorphedModel($type)::withoutGlobalScopes()->find($id);
    }

    /** Nạp đối tượng của nhiều dòng nhật ký, khóa "type:id". */
    private function findMany(Collection $logs): Collection
    {
        return $logs->groupBy('auditable_type')->flatMap(fn ($group, $type) => Relation::getMorphedModel($type)::withoutGlobalScopes()
            ->whereIn('id', $group->pluck('auditable_id'))->get()->keyBy(fn ($m) => "$type:{$m->getKey()}"));
    }
}
