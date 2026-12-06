<?php

namespace App\Services;

use App\Models\Attachment;
use App\Models\AuditLog;
use App\Models\Comment;
use App\Models\Field;
use App\Models\InboxNotification;
use App\Models\Message;
use App\Models\Page;
use App\Models\Project;
use App\Models\ProjectMember;
use App\Models\StatusUpdate;
use App\Models\Task;
use App\Models\TimeEntry;
use App\Models\User;
use App\Support\Html;
use App\Support\TaskDates;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Database\QueryException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use LogicException;

/**
 * Lịch sử và khôi phục (UC15.01–UC15.04, FR38–FR42, BR15.01, BR15.04, BR15.07): ghi nhật ký, Undo theo lô,
 * Restore this value, History, Activity, Trash. Singleton (AppServiceProvider) vì giữ lô đang mở.
 */
class AuditService
{
    const MERGE_MINUTES = 5;    // BR15.01

    const UNDO_SECONDS = 60;    // toast 6 giây (FR39) + trễ mạng; quá hạn thì chỉ còn Trash (BR15.07)

    const MCP_UNDO_SECONDS = 600; // tool undo của MCP (2026-11-26)

    const TRASH_DAYS = 30;      // BR15.07

    const TRASHABLE = ['task', 'project', 'page', 'comment', 'message', 'status_update', 'attachment', 'calendar_source'];

    /** Đang tạo lại mục xóa hẳn khi Undo: sự kiện created ghi thành restored. */
    public bool $recreating = false;

    /** Rà soát H1: người thực hiện đặt bằng as(), thay cho người đăng nhập; null là hệ thống. */
    private bool $acting = false;

    private ?User $actor = null;

    private ?string $batch = null;

    /** Mục đã xóa trong lô đang mở, khóa "type:id"; cascade bỏ qua mục đã xóa kèm ở nhánh khác (Auditable). */
    public array $deleted = [];

    /** Đang xóa kèm: quan hệ của mục con đã được mục cha nạp theo lô (Auditable). */
    public int $cascading = 0;

    /** Dự án nạp sẵn trong lúc dựng Trash (rà soát P3); null là tra từng lần. */
    private ?Collection $projects = null;

    // ---------- Ghi (FR38) ----------

    /**
     * Chạy $fn với người thực hiện cố định (rà soát H1, thay mẹo Auth::setUser): webhook email ghi đúng chủ địa chỉ;
     * $actor null là hệ thống làm (đồng bộ lịch), dòng nhật ký không có người nên không vào Trash của ai.
     */
    public function as(?User $actor, callable $fn): mixed
    {
        [$acting, $before] = [$this->acting, $this->actor];
        [$this->acting, $this->actor] = [true, $actor];
        try {
            return $fn();
        } finally {
            [$this->acting, $this->actor] = [$acting, $before];
        }
    }

    /** Người thực hiện thao tác đang chạy: người đặt bằng as(), ngoài ra là người đăng nhập của request. */
    public function actorId(): ?int
    {
        return $this->acting ? $this->actor?->id : Auth::id();
    }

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
            $this->deleted = [];
        }
    }

    /** batch_id của lô đang mở (dòng Inbox ghi kèm để Undo xóa được, Q4); null khi không trong lô. */
    public function batchId(): ?string
    {
        return $this->batch;
    }

    public function requireBatch(Model $model): void
    {
        if (! $this->batch) {
            throw new LogicException('Xóa '.class_basename($model).' phải chạy trong AuditService::batch() để Undo được (BR15.04).');
        }
    }

    public function record(Model $model, string $action, ?array $old = null, ?array $new = null, ?int $projectId = null): AuditLog
    {
        $ua = request()->userAgent();

        return AuditLog::create([
            'user_id' => $this->actorId(), // rỗng khi hệ thống làm (đồng bộ lịch)
            'project_id' => $projectId ?? $model->auditProjectId(),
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

        if ($model instanceof User && array_key_exists('is_locked', $new)) {
            $action = $new['is_locked'] ? 'locked' : 'unlocked'; // UC16.01, lọc được ở Admin → Audit log (UC16.02)
        }

        // BR15.01: sửa liên tiếp cùng người, cùng trường trong 5 phút gộp một dòng (giữ cũ đầu tiên, mới cuối cùng)
        if ($action === 'updated' && ! $this->batch && $target = $this->mergeTarget($model, array_keys($new))) {
            DB::table('audit_logs')->where('id', $target->id)->update([
                'old_values' => json_encode(($target->old_values ?? []) + $old),
                'new_values' => json_encode($new),
            ]);

            return;
        }

        // BR15.01: việc chuyển khỏi dự án thì dòng thuộc dự án cũ, để Activity của dự án mất việc thấy ai chuyển đi đâu
        $this->record($model, $action, $old, $new, $model instanceof Task ? ($old['project_id'] ?? null) : null);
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

        // BR04.04: field cá nhân trên việc dự án chỉ chủ thấy, nên không đưa vào History/Activity của cả nhóm
        $ids = array_map(fn ($k) => (int) substr($k, 13), preg_grep('/^field_values\./', array_keys($new)));
        if ($model instanceof Task && $model->project_id && $ids) {
            foreach (Field::whereIn('id', $ids)->whereNotNull('user_id')->pluck('id') as $id) {
                unset($old["field_values.$id"], $new["field_values.$id"]);
            }
        }

        // 2026-12-05: phiên bản nội dung page lưu ở bảng page_versions (gom 30 phút); audit_logs không gánh JSON 1 MB
        // Ngoại lệ: sửa trong lô (như MCP update_page) giữ old.content để Undo đảo ngược được
        if ($model instanceof Page && array_key_exists('content', $new)) {
            if (! $this->batch) {
                $old['content'] = true;
            }
            $new['content'] = true;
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
            && $this->actorId() !== null
            && $last->user_id === $this->actorId()
            && $last->action === 'updated'
            && $last->batch_id === null
            && $last->created_at->gt(now()->subMinutes(self::MERGE_MINUTES))
            && $lastKeys === $keys ? $last : null;
    }

    // ---------- Undo (UC15.01) ----------

    /**
     * $within: MCP cho 10 phút (MCP_UNDO_SECONDS) vì người dùng đọc kết quả rồi mới bảo gỡ; cửa sổ dài thì thêm chặn: mục
     * trong lô đã có thay đổi sau lô (của bất kỳ ai, kể cả một lần undo trước) thì từ chối, không ghi đè.
     */
    public function undo(string $batch, User $user, int $within = self::UNDO_SECONDS): string
    {
        $logs = AuditLog::where('batch_id', $batch)->orderBy('id')->get();
        abort_if($logs->isEmpty(), 404);
        $long = $within > self::UNDO_SECONDS; // MCP: cửa sổ dài thì chặn chặt hơn
        // Gỡ Import xóa cả lô, bất cứ lúc nào, không lấy lại được: chỉ làm trên web (có hộp xác nhận)
        abort_if($long && $logs->contains(fn ($l) => in_array($l->action, ['imported', 'import_undone'])), 403, 'Imports can only be undone in Kairo.');
        if ($import = $logs->firstWhere('action', 'imported')) {
            return $this->undoImport($import, $logs, $user);
        }
        // Gỡ import không hoàn tác lại được (dòng Import đã ghi Undone); việc lấy lại từng cái ở Trash
        abort_if($logs->contains('action', 'import_undone'), 422, 'An undone import cannot be brought back. Restore the tasks from Trash.');
        // BR03.01: không Undo lô chuyển chủ, cũng không Undo lô cũ (mời, đổi vai trò) của người nay là Chủ dự án
        $members = $logs->where('auditable_type', 'project_member');
        abort_if($members->contains(fn ($l) => $l->action === 'updated' && in_array(ProjectMember::OWNER, [$l->old_values['role'] ?? null, $l->new_values['role'] ?? null], true))
            || ($members->isNotEmpty() && ProjectMember::whereIn('id', $members->pluck('auditable_id'))->where('role', ProjectMember::OWNER)->exists()), 403, 'A change of owner cannot be undone.');
        $root = $logs->first();
        abort_unless($root->user_id === $user->id && $root->created_at->gt(now()->subSeconds($within)), 403);
        $items = $long ? $logs->unique('project_id') : collect([$root]); // lô MCP có thể trải nhiều dự án: xét quyền dòng đầu của mỗi dự án
        $items->each(fn ($l) => $this->abortIfBlocked($l, $this->find($l->auditable_type, $l->auditable_id), $user));
        // Undo chuyển dự án đưa việc về dự án cũ: dòng đầu chỉ xét dự án hiện tại, nên xét thêm quyền Biên tập ở dự án cũ
        $moves = $logs->filter(fn ($l) => $l->action === 'updated' && array_key_exists('project_id', $l->new_values ?? []));
        $moves->pluck('old_values.project_id')->filter()->unique()->each(function ($from) use ($user) {
            abort_if($this->project($from) === null, 403, 'You cannot restore this item.');
            $this->abortIfBlocked((new AuditLog)->forceFill(['auditable_type' => 'task', 'project_id' => $from]), null, $user);
        });
        abort_if($long && $this->changedSince($logs), 409, 'Something in it was changed after, so it cannot be undone. Restore single values from History in Kairo.');
        // Q5, Q7: web chỉ chặn khi người khác sửa xen giữa; sửa của chính mình (trình duyệt tự gửi tiếp) không chặn
        abort_if(! $long && $this->changedSince($logs, $user->id), 409, "Someone changed this, so it can't be undone.");

        return $this->safely(fn () => $this->batch(function () use ($logs, $batch) {
            $hard = $this->untouchedRepeats($logs);
            $logs->reverse()->each(fn ($log) => $this->reverse($log, $log->auditable_type === 'task' && in_array($log->auditable_id, $hard)));
            $inboxes = InboxNotification::whereIn('type', ['unblocked', 'completed', 'collaborator', 'attachment'])->where('data->batch_id', $batch);
            $uids = (clone $inboxes)->pluck('user_id')->unique()->all();
            if ($uids) {
                $inboxes->delete(); // Q4; 2026-12-01 dòng collaborator
                app(SyncService::class)->touch(array_map(fn ($id) => "inbox:$id", $uids));
            }
        }));
    }

    /**
     * BR13.14, BR15.04: lô Import (nhận diện bằng dòng "imported" của dự án, UC13.12) do người nhập hoặc Chủ dự án gỡ, bất cứ lúc
     * nào, khi còn quyền Biên tập. Xóa mềm mọi việc của lô còn ở dự án (kể cả đã sửa sau đó; việc con, bình luận đi kèm),
     * việc đã vào Trash để nguyên; gỡ section lô đã tạo trừ khi còn việc ngoài lô nằm trong đó; section thêm sau không đụng.
     */
    private function undoImport(AuditLog $import, Collection $logs, User $user): string
    {
        $project = $this->project($import->project_id) ?? abort(404);
        abort_unless($import->user_id === $user->id || $project->roleOf($user) === ProjectMember::OWNER, 403);
        $reason = match (true) {
            $project->trashed() => 'Restore the project first.',
            (bool) $project->archived_at => 'Archived projects are read-only.',
            ! $project->isEditableBy($user) => 'You no longer have edit access to this project.',
            default => null,
        };
        abort_if((bool) $reason, 403, (string) $reason);
        abort_if($this->importUndone($import), 422, 'This import was already undone.');

        return $this->safely(fn () => $this->batch(function () use ($import, $logs, $project, $user) {
            $tasks = Task::whereIn('id', $logs->where('auditable_type', 'task')->where('action', 'created')->pluck('auditable_id'))
                ->where('project_id', $project->id)->get();
            $tasks->each->delete();

            foreach ($logs->where('auditable_type', 'field')->where('action', 'updated') as $log) {
                if (! $field = Field::find($log->auditable_id)) {
                    continue;
                }
                $added = array_diff(array_column($log->new_values['options'] ?? [], 'id'), array_column($log->old_values['options'] ?? [], 'id'));
                $keep = array_values(array_filter($field->options ?? [], fn ($o) => ! in_array($o['id'], $added)
                    || Task::where('project_id', $project->id)->where("field_values->$field->id", $o['id'])->exists()));
                if (count($keep) < count($field->options ?? [])) {
                    $field->update(['options' => $keep]);
                }
            }

            $this->record($project, 'import_undone', null, ['batch_id' => $import->batch_id, 'count' => $tasks->count(), 'file' => $import->new_values['file'] ?? null]);
            // BR13.15: dự án tạo để nhập CSV vào Trash cùng lần gỡ, chỉ khi người gỡ đang là Chủ dự án và dự án chưa có gì ngoài lô
            $untouched = $project->roleOf($user) === ProjectMember::OWNER && $project->members()->count() === 1
                && ! Task::withTrashed()->where('project_id', $project->id)->whereNotIn('id', $tasks->pluck('id'))->exists();
            if (($import->new_values['new_project'] ?? false) && $untouched) {
                $project->delete();
            }
        }));
    }

    private function importUndone(AuditLog $import): bool
    {
        return AuditLog::where('project_id', $import->project_id)->where('action', 'import_undone')
            ->where('new_values->batch_id', $import->batch_id)->exists();
    }

    /** Dữ liệu đã đổi khiến không tạo lại được (ví dụ thành viên đã được thêm lại): báo lỗi thay vì 500. */
    /**
     * Mục của lô có dòng nhật ký sau lô, hoặc việc của lô có thêm bình luận, việc con sau lô (undo tạo việc sẽ xóa kèm chúng).
     * $exceptUser: bỏ qua thay đổi của người này (dòng không có người làm, như việc nền, cũng bỏ qua: `!=` không khớp NULL).
     */
    private function changedSince(Collection $logs, ?int $exceptUser = null): bool
    {
        $by = fn (string $col) => fn ($q) => $exceptUser === null ? $q : $q->where($col, '!=', $exceptUser);
        $items = $logs->groupBy('auditable_type')->map(fn ($l) => $l->pluck('auditable_id')->unique()->values()); // lô xóa dự án có thể rất nhiều mục
        $tasks = $logs->where('auditable_type', 'task')->pluck('auditable_id')->unique()->all();
        $after = $logs->first()->created_at; // dấu giờ theo giây: so `>=` để bình luận, việc con cùng giây với lô vẫn tính

        return AuditLog::where('id', '>', $logs->max('id'))->where($by('user_id'))
            ->where(fn ($q) => $items->each(fn ($ids, $type) => $q->orWhere(fn ($q) => $q->where('auditable_type', $type)->whereIn('auditable_id', $ids))))
            ->exists()
            || ($tasks && (Comment::whereIn('task_id', $tasks)->where('created_at', '>=', $after)->where($by('author_id'))->exists()
                || Task::whereIn('parent_id', $tasks)->whereNotIn('id', $tasks)->where('created_at', '>=', $after)->where($by('creator_id'))->exists()));
    }

    /**
     * Q3: lần lặp kế tiếp sinh trong lô hoàn thành (cùng việc con của nó) còn nguyên thì Undo xóa hẳn, không để bản thừa trong
     * Trash. Đã bị sửa, xong, bình luận, thêm tệp, việc con, khối giờ hay kế hoạch ngày thì vào Trash như Undo tạo việc.
     *
     * @return list<int> id việc được xóa hẳn
     */
    private function untouchedRepeats(Collection $logs): array
    {
        if (! $logs->contains('action', 'completed')) {
            return [];
        }
        $created = $logs->where('auditable_type', 'task')->where('action', 'created')->pluck('auditable_id')->all();
        $tasks = Task::whereIn('id', $created)->get()->keyBy('id');
        $after = $logs->max('id');
        $clean = fn (Task $t) => $t->status === Task::TODO && $t->planned_on === null
            && ! AuditLog::where('auditable_type', 'task')->where('auditable_id', $t->id)->where('id', '>', $after)->exists()
            && ! $t->comments()->withTrashed()->exists() && ! $t->attachments()->withTrashed()->exists() && ! $t->timeBlocks()->exists() && ! $t->timeEntries()->exists()
            && ! Task::withTrashed()->where('parent_id', $t->id)->whereNotIn('id', $created)->exists();

        // Cả nhà còn nguyên mới xóa hẳn: xóa hẳn việc cha kéo theo việc con (khóa ngoại cascade)
        return $tasks->filter(fn (Task $t) => ! in_array($t->parent_id, $created))
            ->flatMap(fn (Task $root) => ($family = $tasks->filter(fn (Task $t) => $t->id === $root->id || $t->parent_id === $root->id))
                ->every($clean) ? $family->keys()->all() : [])
            ->values()->all();
    }

    private function safely(callable $fn): string
    {
        try {
            return $fn();
        } catch (QueryException) {
            abort(422, 'This can no longer be restored because the data has changed.');
        }
    }

    private function reverse(AuditLog $log, bool $hard = false): void
    {
        $model = $this->find($log->auditable_type, $log->auditable_id);

        match ($log->action) {
            'deleted' => $this->undelete($log, $model),
            'created' => $model && ! ($model->isSoftDeletable() && $model->trashed()) ? ($hard ? $model->forceDelete() : $model->delete()) : null,
            // moved: page đổi nơi chứa (2026-11-21); việc đổi dự án giữ position, my_position, planned_on cũ (kế hoạch Undo bước 6)
            'updated', 'completed', 'reopened', 'moved' => $model ? $this->apply($model, $log->old_values ?? []) : null,
            'dependency_added', 'dependency_removed' => $model instanceof Task ? $this->relink($model, $log) : null,
            // 2026-12-01: gỡ người vừa thêm; thêm lại người vừa bỏ khi còn là thành viên (follow lọc)
            'collaborator_added' => (function () use ($log, $model): void {
                if (DB::table('task_collaborators')->where(['task_id' => $log->auditable_id, 'user_id' => $log->new_values['user_id'] ?? 0])->delete() && $model instanceof Task) {
                    app(SyncService::class)->touchTask($model);
                }
            })(),
            'collaborator_removed' => $model instanceof Task && ! $model->trashed() ? app(CollaboratorService::class)->follow($model, [$log->old_values['user_id'] ?? null]) : null,
            default => null,
        };
    }

    /**
     * Kế hoạch Undo bước 6: gỡ liên kết vừa thêm, gắn lại liên kết vừa gỡ khi hai việc còn (không trong Trash) và còn gắn
     * được (cùng dự án, không thành vòng: TaskDependencyService::add); không gắn được thì bỏ qua, phần còn lại vẫn Undo.
     */
    private function relink(Task $task, AuditLog $log): void
    {
        $deps = app(TaskDependencyService::class);
        $blocker = Task::find(($log->old_values ?? $log->new_values)['blocked_by_id'] ?? 0);
        if ($log->action === 'dependency_added') {
            if ($blocker) {
                $deps->remove($task, $blocker);
            } elseif ($task->blockedBy()->detach($log->new_values['blocked_by_id'] ?? 0)) {
                app(SyncService::class)->touchTask($task);
            }

            return;
        }
        if (! $blocker || $task->trashed()) {
            return;
        }
        try {
            $deps->add($task, $blocker);
        } catch (ValidationException) {
            // đã gắn lại, khác dự án hoặc thành vòng
        }
    }

    private function undelete(AuditLog $log, ?Model $model): void
    {
        if (! $model) {
            $class = Relation::getMorphedModel($log->auditable_type);
            if ($class::isSoftDeletable()) {
                return; // đã bị dọn khỏi Trash, không lấy lại được
            }
            // section, field, khối giờ... xóa hẳn: tạo lại đúng dòng cũ (BR15.04)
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
                $model->field_values = $fv ?: null; // như TaskService: không còn giá trị là null
            } else {
                $model->setAttribute($key, $value);
            }
        }

        if ($model instanceof Task && $model->isDirty('status')) {
            // Nhật ký trước 2026-11-19 còn trạng thái inbox, pending (đã bỏ, như Asana): về todo
            in_array($model->status, ['inbox', 'pending'], true) && $model->status = Task::TODO;
            $model->completed_at = $model->status === Task::DONE ? now() : null;
        }
        $model->save();
        if ($model instanceof Task && $model->wasChanged('project_id')) { // Undo, Restore đổi dự án: như TaskService::move (BR02.04)
            app(CollaboratorService::class)->moved([$model->id], $model->project_id);
        }
    }

    // ---------- Restore this value (UC15.02; phiên bản Page khôi phục qua PageVersionService) ----------

    public function restoreValue(AuditLog $log, ?string $key, User $user, bool $confirmed): void
    {
        $model = $log->auditable; // mục trong Trash: History chỉ xem (BR15.07)
        abort_unless($model instanceof Task, 404);
        abort_unless(in_array($log->action, $this->restorableActions($model)), 404);

        $values = array_key_exists((string) $key, $log->old_values ?? []) ? [$key => $log->old_values[$key]] : [];
        abort_if(! $values, 404);
        $this->abortIfBlocked($log, $model, $user);

        $changedLater = $model->auditLogs()->where('id', '>', $log->id)->get()
            ->contains(fn ($l) => array_intersect_key($l->new_values ?? [], $values));
        if ($changedLater && ! $confirmed) {
            abort(response()->json([
                'message' => 'This was changed again after this point. Restore anyway?',
                'needs_confirmation' => true,
            ], 409));
        }

        // Trong lô để không gộp vào dòng cũ: luôn là dòng mới. Việc đi qua TaskService như sửa thường,
        // nên giá trị không còn hợp lệ bị từ chối kèm lý do (422, BR15.04)
        $this->batch(fn () => app(TaskService::class)->restoreValue($model, $user, $key, $values[$key]));
    }

    /** Dòng sửa của việc có giá trị cũ để khôi phục. */
    private function restorableActions(Model $model): array
    {
        return $model instanceof Task ? ['updated', 'completed', 'reopened'] : [];
    }

    // ---------- Xem (UC15.02, UC15.03) ----------

    /** $perPage: rà soát P6, History của page trả theo trang (mỗi dòng mang nguyên nội dung phiên bản). */
    public function history(Model $model, User $user, ?int $perPage = null)
    {
        abort_unless($this->canView($model, $user), 403);
        $canRestore = ! ($model->isSoftDeletable() && $model->trashed()) && ! $this->blockReason(new AuditLog, $model, $user);
        $row = fn ($l) => $this->row($l) + [
            'restorable' => $canRestore && in_array($l->action, $this->restorableActions($model)),
        ];
        $query = $model->auditLogs()->with('user:id,name')->latest('id');
        if (! $perPage) {
            return $query->get()->map($row)->all();
        }
        $page = $query->simplePaginate($perPage);

        return $page->setCollection($page->getCollection()->map($row));
    }

    public function activity(Project $project, User $user, ?int $byUser)
    {
        abort_unless($project->roleOf($user), 403);
        $page = AuditLog::where('project_id', $project->id)
            ->when($byUser, fn ($q) => $q->where('user_id', $byUser))
            ->with('user:id,name')->latest('id')->simplePaginate(50);

        // Dòng xóa: In Trash (Chủ dự án Restore được) hoặc Permanently deleted (BR15.01)
        $alive = $this->findMany($page->getCollection());
        $page->setCollection($page->getCollection()->map(fn ($l) => $this->row($l)
            + $this->subject($l, $m = $alive->get("$l->auditable_type:$l->auditable_id")) + [
                'state' => $l->action !== 'deleted' || ! in_array($l->auditable_type, self::TRASHABLE) ? null
                    : (! $m ? 'permanently_deleted' : ($m->isSoftDeletable() && $m->trashed() ? 'in_trash' : 'restored')),
            ] + ($l->action === 'imported' ? $this->importState($l) : [])));

        return $page;
    }

    /** UC15.03 4b: dòng Import CSV kèm số việc đã sửa sau khi nhập (hộp xác nhận Undo import) và đã gỡ chưa. */
    private function importState(AuditLog $import): array
    {
        $batch = AuditLog::where('batch_id', $import->batch_id);
        $ids = (clone $batch)->where('auditable_type', 'task')->where('action', 'created')->pluck('auditable_id');

        return [
            'changed' => AuditLog::where('auditable_type', 'task')->whereIn('auditable_id', $ids)->where('id', '>', $batch->max('id'))
                ->whereIn('action', ['updated', 'completed', 'reopened'])->distinct()->count('auditable_id'),
            'undone' => $this->importUndone($import),
        ];
    }

    /**
     * Activity (UC15.03 bước 4): tên đối tượng (đã xóa hẳn thì lấy từ nhật ký, BR15.01), loại và việc mở khi bấm (việc con,
     * bình luận mở việc chứa nó).
     */
    private function subject(AuditLog $l, ?Model $m): array
    {
        $v = ($l->old_values ?? []) + ($l->new_values ?? []);
        $m ??= $this->deletedEntry($l);
        $c = $m instanceof Comment || $m instanceof Attachment || $m instanceof TimeEntry ? $m->auditContainer() : null;
        $on = $c && (! ($c instanceof Project) || $m instanceof TimeEntry) ? $c : $m; // giờ chung: tên dự án. ponytail: mỗi dòng bình luận, tệp, thành viên một truy vấn; 50 dòng/trang
        $name = $l->auditable_type === 'project_member' ? User::find($m->user_id ?? $v['user_id'] ?? null)?->name
            : $on?->title ?? $on?->name ?? $on?->email ?? $v['title'] ?? $v['name'] ?? $v['email'] ?? null;
        $task = $on instanceof Task ? $on : null;

        return [
            'kind' => $task ? ($task->parent_id ? 'subtask' : 'task') : ($on instanceof Message ? 'message' : ($on instanceof Page ? 'page' : $l->auditable_type)),
            'ref' => $task ? ($task->parent_id ?: $task->id) : $on?->getKey(),
            'name' => ($name ?: null) ?? ($l->auditable_type === 'page' || $on instanceof Page ? 'Untitled page' : ''),
        ];
    }

    /** Giờ đã xóa hẳn: dựng lại từ nhật ký để biết thuộc việc nào. */
    private function deletedEntry(AuditLog $log): ?TimeEntry
    {
        return $log->auditable_type === 'time_entry' && $log->action === 'deleted' ? (new TimeEntry)->setRawAttributes($log->old_values ?? []) : null;
    }

    private function row(AuditLog $l): array
    {
        return [
            'id' => $l->id,
            'user' => $l->user?->only('id', 'name'),
            'action' => $l->action,
            'type' => $l->auditable_type,
            'object_id' => $l->auditable_id,
            'old' => $this->shownValues($l, $l->old_values),
            'new' => $this->shownValues($l, $l->new_values),
            'batch_id' => $l->batch_id,
            'at' => $l->created_at->toIso8601String(),
        ];
    }

    /** Ẩn mô tả lần ghi giờ (BR07.01) và JSON nội dung page khỏi Activity để không kéo hàng chục MB xuống trình duyệt. */
    private function shownValues(AuditLog $l, ?array $values): ?array
    {
        if (! $values) {
            return $values;
        }
        if ($l->auditable_type === 'time_entry') {
            return array_diff_key($values, ['description' => true]);
        }
        if ($l->auditable_type === 'page') {
            return array_diff_key($values, ['content' => true]);
        }

        return $values;
    }

    // ---------- Trash (UC15.04) ----------

    /**
     * Mục người dùng đã xóa, còn trong Trash, chưa quá 30 ngày. Mục xóa kèm (nơi chứa cũng trong Trash)
     * không hiện riêng vì khôi phục nơi chứa sẽ khôi phục chúng (BR15.07).
     */
    public function trash(User $user, ?string $place = null): Collection
    {
        $logs = AuditLog::where('user_id', $user->id)
            ->where('action', 'deleted')
            ->whereIn('auditable_type', self::TRASHABLE)
            ->where('created_at', '>=', now()->subDays(self::TRASH_DAYS))
            ->latest('id')->get();
        $models = $this->findMany($logs);
        // Lần xóa gần nhất của mỗi mục: bị người khác xóa lại sau mình thì dòng của mình không hiện
        $latest = $logs->isEmpty() ? collect() : AuditLog::where('action', 'deleted')
            ->where(fn ($q) => $logs->groupBy('auditable_type')->each(fn ($group, $type) => $q->orWhere(fn ($q) => $q
                ->where('auditable_type', $type)->whereIn('auditable_id', $group->pluck('auditable_id')->unique()))))
            ->groupBy('auditable_type', 'auditable_id')->selectRaw('max(id) as id')->pluck('id')->flip();
        $this->projects = Project::withTrashed()->whereIn('id', $logs->pluck('project_id')->filter()->unique())->get()->keyBy('id');

        $items = $logs->map(function ($log) use ($models, $latest, $logs, $user) {
            $model = $models->get("$log->auditable_type:$log->auditable_id");
            if (! $model?->trashed() || ! $latest->has($log->id)
                || ($log->auditable_type !== 'project' && $this->project($log->project_id)?->trashed())
                || $this->containerReason($log, $model)) {
                return null; // đã khôi phục, đã dọn, bị xóa lại bởi người khác, hoặc xóa kèm dự án hay nơi chứa
            }
            $reason = $this->blockReason($log, $model, $user);

            return [
                'type' => $log->auditable_type,
                'id' => $log->auditable_id,
                'name' => $model->title ?? $model->name ?? Str::limit((string) $model->body, 60),
                'project_id' => $log->project_id,
                'place' => $log->project_id ? $this->project($log->project_id)?->name
                    : 'My tasks',
                'deleted_at' => $log->created_at->toIso8601String(),
                'days_left' => max(0, self::TRASH_DAYS - (int) $log->created_at->diffInDays(now())),
                'can_restore' => ! $reason,
                'reason' => $reason,
            ] + $this->trashDetail($log, $model, $user, $logs);
        })->filter()
            ->when($place, fn ($c) => $c->where('project_id', $place === 'my' ? null : (int) $place))
            ->values();
        $this->projects = null;

        return $items;
    }

    /**
     * Trang Trash (UC15.04 bước 2, 3): loại để chọn biểu tượng, mục nằm ở đâu (section của việc, việc cha, việc của bình
     * luận), những gì xóa kèm trong cùng lô, và chi tiết việc cho panel chỉ đọc.
     */
    private function trashDetail(AuditLog $log, Model $model, User $user, Collection $logs): array
    {
        $kind = match (true) {
            $model instanceof Task => $model->parent_id ? 'subtask' : 'task',
            $model instanceof Attachment => $model->kind,
            default => $log->auditable_type,
        };
        $on = $model->auditContainer();
        $where = match (true) {
            $kind === 'task' => $this->sectionOf($model),
            $model instanceof Message => 'Messages',
            $model instanceof StatusUpdate => 'Overview',
            $model instanceof Page => 'Documents',
            default => $on?->title ?? $on?->name,
        };
        // Mục xóa kèm chung lô, cùng người xóa nên đã có trong $logs (rà soát P3)
        // ponytail: việc hiện chi tiết vẫn tốn vài truy vấn mỗi việc; Trash của một người ít mục nên chưa gom
        $names = ['task' => $model instanceof Task ? 'subtask' : 'task', 'comment' => $model instanceof Message ? 'reply' : 'comment',
            'message' => 'message', 'status_update' => 'status update', 'attachment' => 'file', 'page' => 'page'];
        $with = $logs->where('batch_id', $log->batch_id)->where('id', '!=', $log->id)
            ->whereIn('auditable_type', array_keys($names))->sortBy('id')->countBy('auditable_type')
            ->map(fn ($n, $type) => $n.' '.Str::plural($names[$type], $n))->implode(', ');

        $task = null;
        if ($model instanceof Task && ! $model->parent_id) {
            $task = [
                'assignee' => $model->assignee()->value('name') ?? '',
                'due' => TaskDates::formatDue($model->due_at, $user->timezone),
                'description' => Html::plain($model->description), // Trash hiện chữ thuần (Đợt 14)
                'subtasks' => $model->subtasks()->withTrashed()->orderBy('position')->pluck('title')->all(),
                'comments' => $model->comments()->withTrashed()->with('author:id,name')->orderBy('id')->get()
                    ->map(fn ($c) => ['by' => $c->author->name, 'at' => $c->created_at->toIso8601String(), 'body' => $c->body])->all(),
            ];
        }

        return ['kind' => $kind, 'where' => $where ?? '', 'with' => $with, 'task' => $task];
    }

    /** Tên section của việc: section dự án nếu là việc dự án, không thì section của My tasks. */
    private function sectionOf(Task $task): ?string
    {
        $values = $task->field_values ?? [];
        $field = Field::where('system_key', Field::SECTION)->whereIn('id', array_keys($values))
            ->orderByRaw('project_id is null')->first();

        return $field ? collect($field->options)->firstWhere('id', $values[$field->id])['name'] ?? null : null;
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

    /** BR15.07: Bộ lập lịch xóa hẳn mục quá 30 ngày (tệp bị xóa theo trong Attachment); dòng nhật ký giữ nguyên. */
    public function purgeTrash(): int
    {
        $count = 0;
        // Tệp trước để mục cha xóa hẳn (cascade ở CSDL) không bỏ lại tệp trên đĩa
        foreach (['attachment', 'comment', 'message', 'status_update', 'page', 'task', 'project', 'calendar_source'] as $type) {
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

    /** Nơi chứa (việc cha, việc, message, dự án) đang trong Trash thì phải khôi phục nó trước (BR15.07). */
    private function containerReason(AuditLog $log, ?Model $model): ?string
    {
        $model ??= $this->deletedEntry($log);
        if (($container = $model?->auditContainer()) && $container->isSoftDeletable() && $container->trashed()) {
            return 'Restore the '.Str::lower(Str::headline(class_basename($container))).' first.';
        }
        $project = $this->project($model?->auditProjectId() ?? $log->project_id);
        $isProject = $model instanceof Project || $log->auditable_type === 'project';

        return $project && ! $isProject && $project->trashed() ? 'Restore the project first.' : null;
    }

    /** Lý do không được khôi phục: nơi chứa đã xóa hoặc lưu trữ, hết quyền Biên tập (Bảng 2.3, BR03.04, BR15.07). */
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

        $ok = match (true) {
            $isProject => $role === ProjectMember::OWNER,
            $role === ProjectMember::COMMENTER && $log->auditable_type === 'comment' => ($model->author_id ?? $log->user_id) === $user->id, // BR09.01: bình luận của mình
            default => in_array($role, ProjectMember::WORKERS),
        };

        return $ok ? null : 'You no longer have edit access to this project.';
    }

    // ---------- Tiện ích ----------

    private function project(?int $id): ?Project
    {
        return $id ? $this->projects?->get($id) ?? Project::withTrashed()->find($id) : null;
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
