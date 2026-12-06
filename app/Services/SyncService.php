<?php

namespace App\Services;

use App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * Đánh dấu phiên bản thay đổi theo từng phạm vi (user:{id}, project:{id}, inbox:{id}, schedule:{id}, timesheets:{id},
 * meeting:{id}) trong bảng sync_stamps. Mọi thao tác ghi trong cùng request/job/lệnh được gom lại và ghi một lần bằng
 * một câu UPSERT duy nhất để không làm chậm Import CSV hay xóa theo lô; thứ tự scope luôn sắp xếp tăng dần để tránh
 * deadlock MySQL khi nhiều request ghi song song.
 */
class SyncService
{
    /** @var array<string, true> */
    private array $pending = [];

    /** Còn phạm vi nào chờ đẩy xuống DB hay không. */
    public function hasPending(): bool
    {
        return $this->pending !== [];
    }

    /** Đánh dấu một hoặc nhiều phạm vi đã thay đổi. */
    public function touch(string|array $scopes): void
    {
        foreach ((array) $scopes as $scope) {
            if ($scope !== '') {
                $this->pending[$scope] = true;
            }
        }
    }

    /** Đánh dấu user:{id} cho mọi thành viên hiện tại của một dự án (danh sách Projects, thanh bên Starred). */
    public function touchProjectMembers(int $projectId): void
    {
        $this->touch("project:$projectId");
        $ids = DB::table('project_members')->where('project_id', $projectId)->pluck('user_id');
        foreach ($ids as $uid) {
            $this->touch("user:$uid");
        }
    }

    /** Đánh dấu project:{id} cho mọi dự án mà người dùng đang tham gia (đổi tên/About me, Out of office). */
    public function touchUserProjects(int $userId): void
    {
        $this->touch(["user:$userId", "schedule:$userId"]);
        $ids = DB::table('project_members')->where('user_id', $userId)->pluck('project_id');
        foreach ($ids as $pid) {
            $this->touch("project:$pid");
        }
    }

    /** Đánh dấu timesheets của người nộp và người duyệt (người duyệt chỉ định hoặc Chủ các dự án họ tham gia). */
    public function touchTimesheetReviewers(int $userId): void
    {
        $this->touch(["user:$userId", "timesheets:$userId"]);
        $assigned = DB::table('users')->where('id', $userId)->value('timesheet_reviewer_id');
        if ($assigned) {
            $this->touch("timesheets:$assigned");
        }
        $projectIds = DB::table('project_members')->where('user_id', $userId)->pluck('project_id');
        if ($projectIds->isNotEmpty()) {
            $owners = DB::table('project_members')
                ->whereIn('project_id', $projectIds)
                ->where('role', Models\ProjectMember::OWNER)
                ->pluck('user_id');
            foreach ($owners as $ownerId) {
                $this->touch("timesheets:$ownerId");
            }
        }
    }

    /** Đánh dấu phạm vi của một việc (dự án hiện tại/cũ, người phụ trách hiện tại/cũ, người tạo nếu việc cá nhân, meeting). */
    public function touchTask(Models\Task $t, bool $checkOriginal = false): void
    {
        $scopes = [];
        if ($t->project_id) {
            $scopes[] = "project:$t->project_id";
        }
        if ($t->assignee_id) {
            $scopes[] = "user:$t->assignee_id";
            $scopes[] = "schedule:$t->assignee_id";
        } elseif (! $t->project_id && $t->creator_id) {
            $scopes[] = "user:$t->creator_id";
            $scopes[] = "schedule:$t->creator_id";
        }
        if ($t->source === 'meeting' && $t->source_ref && ctype_digit((string) $t->source_ref)) {
            $scopes[] = "meeting:$t->source_ref";
        }
        if ($checkOriginal) {
            $oldProject = $t->getOriginal('project_id');
            if ($oldProject && $oldProject !== $t->project_id) {
                $scopes[] = "project:$oldProject";
            }
            $oldAssignee = $t->getOriginal('assignee_id');
            if ($oldAssignee && $oldAssignee !== $t->assignee_id) {
                $scopes[] = "user:$oldAssignee";
                $scopes[] = "schedule:$oldAssignee";
            }
        }
        $this->touch($scopes);
    }

    /**
     * Đẩy toàn bộ các phạm vi đang gom vào MySQL bằng một câu lệnh UPSERT duy nhất.
     * Khi truyền $forUserId, trả thêm map scope => version mới của các phạm vi an toàn cho người dùng đó (phạm vi dự án,
     * cuộc họp và phạm vi cá nhân của chính họ) để gắn header X-Sync-Stamps tránh tab tự tải lại chính thao tác của mình.
     *
     * @return array<string, int>
     */
    public function flush(?int $forUserId = null): array
    {
        if (! $this->pending) {
            return [];
        }
        $scopes = array_keys($this->pending);
        $this->pending = [];
        sort($scopes);
        $now = now()->format('Y-m-d H:i:s');
        $placeholders = implode(', ', array_fill(0, count($scopes), '(?, 1, ?)'));
        $bindings = [];
        foreach ($scopes as $scope) {
            $bindings[] = $scope;
            $bindings[] = $now;
        }
        DB::statement(
            "INSERT INTO sync_stamps (scope, version, updated_at) VALUES {$placeholders} ON DUPLICATE KEY UPDATE version = version + 1, updated_at = VALUES(updated_at)",
            $bindings
        );

        if ($forUserId === null) {
            return [];
        }

        // Chỉ trả về các scope thuộc dự án/cuộc họp hoặc của chính người đang ghi (không lộ user/inbox/schedule người khác)
        $visible = array_values(array_filter($scopes, static function (string $s) use ($forUserId): bool {
            if (str_starts_with($s, 'project:') || str_starts_with($s, 'meeting:')) {
                return true;
            }

            return str_ends_with($s, ":$forUserId");
        }));
        if (! $visible) {
            return [];
        }

        return DB::table('sync_stamps')
            ->whereIn('scope', $visible)
            ->pluck('version', 'scope')
            ->map(fn ($v) => (int) $v)
            ->all();
    }

    /**
     * Lấy phiên bản hiện tại của các phạm vi yêu cầu. Khi $flush = true (mặc định), đẩy pending trước để các lần đọc
     * ngay trong cùng tiến trình/test luôn thấy số mới nhất; khi nhúng mốc ban đầu lúc render trang GET thì đặt false
     * để request GET không bao giờ ghi xuống DB.
     *
     * @param  list<string>  $scopes
     * @return array<string, int>
     */
    public function stamps(array $scopes, bool $flush = true): array
    {
        if ($flush) {
            $this->flush();
        }
        if (! $scopes) {
            return [];
        }
        $rows = DB::table('sync_stamps')->whereIn('scope', $scopes)->pluck('version', 'scope');
        $out = [];
        foreach ($scopes as $scope) {
            $out[$scope] = (int) ($rows[$scope] ?? 0);
        }

        return $out;
    }

    /** Gắn hook tự động lên các Eloquent model nghiệp vụ trong AppServiceProvider::boot(). */
    public static function registerHooks(): void
    {
        $sync = fn (): self => app(self::class);
        $hook = function (string $class, callable $fn, bool $soft = false): void {
            /** @var class-string<Model> $class */
            $class::saved($fn);
            $class::deleted($fn);
            if ($soft && method_exists($class, 'restored')) {
                $class::restored($fn);
            }
        };

        // Việc (kể cả chuyển dự án, đổi người phụ trách)
        Models\Task::saved(fn (Models\Task $t) => $sync()->touchTask($t, true));
        Models\Task::deleted(fn (Models\Task $t) => $sync()->touchTask($t));
        Models\Task::restored(fn (Models\Task $t) => $sync()->touchTask($t));

        // Bình luận trên việc, message, page
        $hook(Models\Comment::class, function (Models\Comment $c) use ($sync): void {
            if ($c->task_id) {
                $t = $c->relationLoaded('task') ? $c->task : Models\Task::withTrashed()->find($c->task_id, ['id', 'project_id', 'assignee_id', 'creator_id', 'source', 'source_ref']);
                if ($t) {
                    $sync()->touchTask($t);
                }
            } elseif ($c->message_id) {
                $pid = $c->relationLoaded('message') ? $c->message?->project_id : DB::table('messages')->where('id', $c->message_id)->value('project_id');
                if ($pid) {
                    $sync()->touch("project:$pid");
                }
            } elseif ($c->page_id) {
                $page = $c->relationLoaded('page') ? $c->page : DB::table('pages')->where('id', $c->page_id)->first(['project_id', 'user_id']);
                if ($page) {
                    $sync()->touch($page->project_id ? "project:$page->project_id" : ($page->user_id ? "user:$page->user_id" : ''));
                }
            }
        }, true);

        // Message dự án
        $hook(Models\Message::class, fn (Models\Message $m) => $sync()->touch("project:$m->project_id"), true);

        // Page (tài liệu và biên bản họp)
        $hook(Models\Page::class, function (Models\Page $p) use ($sync): void {
            $scopes = [];
            if ($p->project_id) {
                $scopes[] = "project:$p->project_id";
            }
            if ($p->user_id) {
                $scopes[] = "user:$p->user_id";
            }
            $oldProject = $p->getOriginal('project_id');
            if ($oldProject && $oldProject !== $p->project_id) {
                $scopes[] = "project:$oldProject";
            }
            $oldUser = $p->getOriginal('user_id');
            if ($oldUser && $oldUser !== $p->user_id) {
                $scopes[] = "user:$oldUser";
            }
            $meetingId = DB::table('meetings')->where('page_id', $p->id)->value('id');
            if ($meetingId) {
                $scopes[] = "meeting:$meetingId";
            }
            $sync()->touch($scopes);
        }, true);

        // Tệp đính kèm / liên kết
        $hook(Models\Attachment::class, function (Models\Attachment $a) use ($sync): void {
            $touchOwner = function (?string $type, ?int $id) use ($sync): void {
                if (! $type || ! $id) {
                    return;
                }
                match ($type) {
                    'project' => $sync()->touch("project:$id"),
                    'user' => $sync()->touch("user:$id"),
                    'task' => ($t = Models\Task::withTrashed()->find($id, ['id', 'project_id', 'assignee_id', 'creator_id', 'source', 'source_ref'])) ? $sync()->touchTask($t) : null,
                    'page' => ($p = DB::table('pages')->where('id', $id)->first(['project_id', 'user_id']))
                        ? $sync()->touch($p->project_id ? "project:$p->project_id" : ($p->user_id ? "user:$p->user_id" : ''))
                        : null,
                    default => null,
                };
            };
            $touchOwner($a->attachable_type, $a->attachable_id ? (int) $a->attachable_id : null);
            $oldType = $a->getOriginal('attachable_type');
            $oldId = $a->getOriginal('attachable_id');
            if ($oldType && $oldId && ($oldType !== $a->attachable_type || (int) $oldId !== (int) $a->attachable_id)) {
                $touchOwner((string) $oldType, (int) $oldId);
            }
        }, true);

        // Field & View tab
        $hook(Models\Field::class, fn (Models\Field $f) => $sync()->touch($f->project_id ? "project:$f->project_id" : ($f->user_id ? "user:$f->user_id" : '')));
        $hook(Models\View::class, fn (Models\View $v) => $sync()->touch($v->project_id ? "project:$v->project_id" : ($v->user_id ? "user:$v->user_id" : '')));

        // Khối giờ, ghi giờ, đồng hồ, timesheet
        $hook(Models\TimeBlock::class, fn (Models\TimeBlock $b) => $sync()->touch(["user:$b->user_id", "schedule:$b->user_id"]));
        $hook(Models\TimeEntry::class, function (Models\TimeEntry $e) use ($sync): void {
            $sync()->touchTimesheetReviewers($e->user_id);
            if ($e->project_id) {
                $sync()->touch("project:$e->project_id");
            }
        }, true);
        $hook(Models\Timer::class, fn (Models\Timer $t) => $sync()->touch("user:$t->user_id"));
        $hook(Models\TimesheetSubmission::class, fn (Models\TimesheetSubmission $s) => $sync()->touchTimesheetReviewers($s->user_id));
        $hook(Models\TimesheetRow::class, fn (Models\TimesheetRow $r) => $sync()->touch(["user:$r->user_id", "timesheets:$r->user_id"]));

        // Dự án, thành viên, lời mời, trạng thái, budget, đơn giá
        $hook(Models\Project::class, fn (Models\Project $p) => $sync()->touchProjectMembers($p->id), true);
        $hook(Models\ProjectMember::class, fn (Models\ProjectMember $m) => $sync()->touch(["project:$m->project_id", "user:$m->user_id", "timesheets:$m->user_id"]));
        $hook(Models\ProjectInvitation::class, fn (Models\ProjectInvitation $i) => $sync()->touch("project:$i->project_id"));
        $hook(Models\StatusUpdate::class, fn (Models\StatusUpdate $u) => $sync()->touchProjectMembers($u->project_id), true);
        $hook(Models\StatusDraft::class, fn (Models\StatusDraft $d) => $sync()->touch("project:$d->project_id"));
        $hook(Models\ProjectBudget::class, fn (Models\ProjectBudget $b) => $sync()->touch("project:$b->project_id"));
        $hook(Models\ProjectRate::class, fn (Models\ProjectRate $r) => $sync()->touch("project:$r->project_id"));

        // Inbox
        $hook(Models\InboxNotification::class, fn (Models\InboxNotification $n) => $sync()->touch("inbox:$n->user_id"));

        // Lịch ngoài & cuộc họp
        $hook(Models\CalendarSource::class, fn (Models\CalendarSource $s) => $sync()->touch(["user:$s->user_id", "schedule:$s->user_id"]));
        $hook(Models\CalendarEvent::class, function (Models\CalendarEvent $e) use ($sync): void {
            $uid = $e->relationLoaded('source') ? $e->source?->user_id : DB::table('calendar_sources')->where('id', $e->source_id)->value('user_id');
            if ($uid) {
                $sync()->touch("schedule:$uid");
            }
        });
        $hook(Models\ProjectMeeting::class, fn (Models\ProjectMeeting $m) => $sync()->touch("project:$m->project_id"));
        $hook(Models\Meeting::class, function (Models\Meeting $m) use ($sync): void {
            $scopes = ["meeting:$m->id", "user:$m->user_id"];
            if ($m->project_id) {
                $scopes[] = "project:$m->project_id";
            }
            $oldProject = $m->getOriginal('project_id');
            if ($oldProject && $oldProject !== $m->project_id) {
                $scopes[] = "project:$oldProject";
            }
            $sync()->touch($scopes);
        });

        // Hồ sơ, cài đặt, giờ làm việc, Out of office
        Models\User::saved(function (Models\User $u) use ($sync): void {
            if ($u->wasChanged(['name', 'about'])) {
                $sync()->touchUserProjects($u->id);
            } elseif ($u->wasChanged(['week_start', 'toast_seconds', 'compact', 'row_numbers', 'nav', 'time_tracking', 'lunch_from', 'lunch_to', 'doc_categories', 'timesheet_prepopulate', 'away_pause', 'timezone'])) {
                $sync()->touch(["user:$u->id", "schedule:$u->id"]);
            }
        });
        $hook(Models\WorkingHour::class, fn (Models\WorkingHour $w) => $sync()->touch(["user:$w->user_id", "schedule:$w->user_id"]));
        $hook(Models\AwayRange::class, fn (Models\AwayRange $a) => $sync()->touchUserProjects($a->user_id));
    }
}
