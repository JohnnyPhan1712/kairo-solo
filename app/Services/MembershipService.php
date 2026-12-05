<?php

namespace App\Services;

use App\Mail\NotificationMail;
use App\Mail\ProjectInvitationMail;
use App\Models\Field;
use App\Models\InboxNotification;
use App\Models\Project;
use App\Models\ProjectInvitation;
use App\Models\ProjectMember;
use App\Models\Task;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Thành viên và lời mời (UC03.03, UC03.04; BR03.01, BR03.02). Thu hồi lời mời hay tắt link là xóa dòng (có ghi nhật ký),
 * nên token không còn thì không phân biệt được "đã thu hồi" với "không có": cùng một thông báo.
 */
class MembershipService
{
    const EMAIL_DAYS = 7; // BR03.02

    const MAX_PENDING = 100; // lời mời qua email đang chờ mỗi dự án (rà soát S2)

    public function __construct(private AuditService $audit) {}

    /**
     * UC03.03 bước 2: email sai, đã là thành viên hoặc đang có lời mời chờ thì bỏ qua và báo. 2026-11-21 (như Asana): email
     * đã có tài khoản thì **thêm thẳng** vào dự án, kèm email và dòng "added" ở Inbox; email chưa có tài khoản thì gửi lời
     * mời (link, hạn 7 ngày) như cũ. Tắt đăng ký (dùng nội bộ, S3) thì email chưa có tài khoản bỏ qua, báo nhờ quản trị viên.
     */
    public function invite(Project $project, User $by, array $emails, string $role): array
    {
        $result = ['invited' => [], 'added' => [], 'failed' => []] + $this->sort($project, $emails);
        // Rà soát S2: kiểm trước khi gửi thư nào. Đếm cả địa chỉ sẽ bị bỏ qua (sai, đã là thành viên) nên có thể từ chối hơi sớm khi gần đầy.
        $left = self::MAX_PENDING - $project->invitations()->whereNotNull('email')->whereNull('accepted_at')->where('expires_at', '>', now())->count();
        if (array_sum(array_map('count', array_intersect_key($result, array_flip(['add', 'invite', 'invalid', 'skipped', 'unknown'])))) > $left) {
            throw ValidationException::withMessages(['emails' => 'A project can have '.self::MAX_PENDING.' pending invitations. '
                .($left > 0 ? "You can send $left more." : 'Revoke some before inviting more people.')]);
        }
        foreach ($result['add'] as $email => $account) {
            if ($this->add($project, $by, $account, $role)) {
                $result['added'][] = $account;
            } else {
                $result['skipped'][] = $email;
            }
        }
        foreach ($result['invite'] as $email) {
            $invitation = $project->invitations()->create([
                'email' => $email, 'role' => $role, 'token' => User::newToken(), 'invited_by' => $by->id,
                'expires_at' => now()->addDays(self::EMAIL_DAYS),
            ]);
            $result['invited'][] = $invitation;
            try {
                Mail::to($email)->queue(new ProjectInvitationMail($invitation)); // rà soát P4: worker gửi, lỗi SMTP vào failed_jobs
            } catch (Throwable) {
                $result['failed'][] = $invitation->id; // UC03.03 2b: không vào được hàng đợi; lời mời vẫn dùng được, gửi link trực tiếp
            }
        }

        return $result;
    }

    /**
     * Phân loại email trước khi mời (dùng chung cho invite và bản xem trước của MCP): invalid (sai), unknown (chưa có tài
     * khoản khi tắt đăng ký), skipped (đã là thành viên hoặc có lời mời chờ), add (email => User, thêm thẳng), invite (gửi thư).
     */
    public function sort(Project $project, array $emails): array
    {
        $result = ['invalid' => [], 'unknown' => [], 'skipped' => [], 'add' => [], 'invite' => []];
        $members = $project->users()->pluck('email')->map(fn ($e) => strtolower($e))->all();
        $emails = array_unique(array_map(fn ($e) => strtolower(trim($e)), $emails));
        $accounts = User::whereIn('email', $emails)->get()->keyBy(fn (User $u) => strtolower($u->email));
        foreach ($emails as $email) {
            match (true) {
                ! filter_var($email, FILTER_VALIDATE_EMAIL) => $result['invalid'][] = $email,
                ! config('app.registration') && ! $accounts->has($email) => $result['unknown'][] = $email,
                in_array($email, $members) || $this->pendingFor($project, $email) => $result['skipped'][] = $email,
                $accounts->has($email) => $result['add'][$email] = $accounts[$email],
                default => $result['invite'][] = $email,
            };
        }

        return $result;
    }

    /** Thêm thẳng người đã có tài khoản (2026-11-21): dòng "added" ở Inbox và email báo; false nếu request khác vừa thêm họ. */
    private function add(Project $project, User $by, User $user, string $role): bool
    {
        try {
            $project->members()->create(['user_id' => $user->id, 'role' => $role]);
        } catch (UniqueConstraintViolationException) {
            return false;
        }
        InboxNotification::send($user->id, 'added', null, $by->id, ['project_id' => $project->id, 'project' => $project->name, 'role' => $role]);
        if ($user->is_locked) { // BR16.03: tài khoản bị khóa không nhận email; mở khóa thì đã ở trong dự án
            return true;
        }
        try {
            Mail::to($user->email)->queue(new NotificationMail('added', "{$by->name} added you to {$project->name} on Kairo", [
                'name' => $user->name, 'by' => $by->name, 'project' => $project->name,
                'as' => ProjectMember::as($role), 'url' => route('projects.show', $project),
            ]));
        } catch (Throwable) {
            // như lời mời (UC03.03 2b): đã vào dự án và có dòng Inbox; thư không vào được hàng đợi thì thôi
        }

        return true;
    }

    private function pendingFor(Project $project, string $email): bool
    {
        return $project->invitations()->where('email', $email)->whereNull('accepted_at')->where('expires_at', '>', now())->exists();
    }

    public function revoke(ProjectInvitation $invitation): void
    {
        $this->audit->batch(fn () => $invitation->delete());
    }

    /** Invite link theo vai trò: bật (giữ link đang có), tạo lại (link cũ ngừng), tắt. */
    public function link(Project $project, User $by, string $role, string $action): ?ProjectInvitation
    {
        $current = $project->invitations()->whereNull('email')->where('role', $role)->get();
        if ($action === 'on' && $current->isNotEmpty()) {
            return $current->first();
        }

        return DB::transaction(function () use ($project, $by, $role, $action, $current) {
            if ($current->isNotEmpty()) {
                $this->audit->batch(fn () => $current->each->delete());
            }

            return $action === 'off' ? null
                : $project->invitations()->create(['role' => $role, 'token' => User::newToken(), 'invited_by' => $by->id]);
        });
    }

    /** UC03.03 1b; BR03.01: không hạ vai trò Chủ dự án. Hạ xuống Commenter, Viewer thì việc đang giao về chưa giao như khi gỡ (rà soát L4). */
    public function changeRole(ProjectMember $member, string $role): void
    {
        $this->audit->batch(function () use ($member, $role) {
            $member = $this->locked($member); // đọc lại trong giao dịch: người này có thể vừa thành Chủ dự án (transfer)
            if ($member->role === ProjectMember::OWNER) {
                throw ValidationException::withMessages(['role' => 'The owner cannot be demoted. A project always has one owner.']);
            }
            if (! in_array($role, ProjectMember::WORKERS)) {
                $this->unassign($member);
            }
            $member->update(['role' => $role]);
        });
    }

    /**
     * UC03.03 1c, BR03.01: gỡ thành viên. Việc (kể cả việc con) đang giao cho họ về chưa giao, khối giờ chưa bắt đầu
     * của họ cho các việc đó bị xóa, section/field riêng của họ trên các việc đó bị bỏ; bình luận, message giữ nguyên.
     */
    public function remove(ProjectMember $member): string
    {
        return $this->audit->batch(function () use ($member) {
            $member = $this->locked($member);
            if ($member->role === ProjectMember::OWNER) {
                throw ValidationException::withMessages(['member' => 'The owner cannot be removed. A project always has one owner.']);
            }
            $this->unassign($member);
            // 2026-12-01: hết là collaborator ở việc của dự án này
            // shortcut: Undo việc gỡ thành viên không trả lại collaborator (không ghi nhật ký từng dòng); họ tự Join task lại
            app(CollaboratorService::class)->leaveProject($member->project_id, $member->user_id);
            // Rà soát L4: bỏ họ khỏi Field access của field và của cột có sẵn
            $id = $member->user_id;
            Field::where('project_id', $member->project_id)->whereJsonContains('editor_ids', $id)->get()
                ->each(fn (Field $f) => $f->update(['editor_ids' => array_values(array_diff($f->editor_ids, [$id]))]));
            $project = $member->project;
            $access = $project->column_access ?? [];
            foreach ($access as $k => $rule) {
                $access[$k]['editors'] = array_values(array_diff($rule['editors'] ?? [], [$id]));
            }
            if ($access !== ($project->column_access ?? [])) {
                $project->update(['column_access' => $access]);
            }
            $member->delete();
        });
    }

    /**
     * 2026-11-21, như Asana: thành viên tự rời dự án, cùng hệ quả như bị gỡ (việc về chưa giao...); Chủ dự án không rời được.
     * Không Undo được (đã mất quyền, BR03.04): Chủ dự án thêm lại.
     */
    public function leave(Project $project, User $user): string
    {
        $member = $project->members()->where('user_id', $user->id)->firstOrFail();
        if ($member->role === ProjectMember::OWNER) {
            throw ValidationException::withMessages(['member' => 'The owner cannot leave. Make another Editor the owner first.']);
        }

        return $this->remove($member);
    }

    /**
     * BR03.01, UC03.06: chuyển Chủ dự án cho một Biên tập, chủ cũ thành Biên tập. Người chuyển là Chủ dự án; $byAdmin: quản trị
     * viên, chỉ khi tài khoản Chủ dự án đang bị khóa. Không Undo (chủ cũ đã hết quyền; AuditService::undo chặn).
     */
    public function transfer(Project $project, int $toId, User $by, bool $byAdmin = false): void
    {
        $this->audit->batch(function () use ($project, $toId, $by, $byAdmin) {
            $members = $project->members()->orderBy('id')->lockForUpdate()->get();
            $from = $members->firstWhere('role', ProjectMember::OWNER);
            abort_unless($from && ($byAdmin ? (bool) $from->user()->value('is_locked') : $from->user_id === $by->id), 403);
            $to = $members->firstWhere('user_id', $toId);
            if ($to?->role !== ProjectMember::EDITOR || $to->user()->value('is_locked')) {
                throw ValidationException::withMessages(['user_id' => 'Choose an Editor of this project whose account is active.']);
            }
            $from->update(['role' => ProjectMember::EDITOR]); // trước: khóa duy nhất của owner_flag không cho hai chủ
            $to->update(['role' => ProjectMember::OWNER]);
            InboxNotification::send($to->user_id, 'added', null, $by->id, ['project_id' => $project->id, 'project' => $project->name, 'role' => ProjectMember::OWNER]);
        });
    }

    private function locked(ProjectMember $member): ProjectMember
    {
        return ProjectMember::whereKey($member->id)->lockForUpdate()->firstOrFail();
    }

    /** Việc (kể cả việc con) đang giao cho thành viên về chưa giao; khối giờ chưa bắt đầu, section/field riêng của họ bị bỏ. */
    private function unassign(ProjectMember $member): void
    {
        $mine = Field::where('user_id', $member->user_id)->pluck('id')->all();
        foreach (Task::where('project_id', $member->project_id)->where('assignee_id', $member->user_id)->get() as $task) {
            $task->timeBlocks()->where('user_id', $member->user_id)->where('start_at', '>', now())->get()->each->delete();
            $task->update([
                'assignee_id' => null,
                'planned_on' => null, // kế hoạch ngày là của người phụ trách cũ
                'field_values' => array_diff_key($task->field_values ?? [], array_flip($mine)) ?: null,
            ]);
        }
    }

    /**
     * UC03.04 bước 2: trạng thái của một link với người đang mở. state: ok | guest | member | missing | expired | used |
     * wrong | archived.
     */
    public function check(string $token, ?User $user): array
    {
        $invitation = ProjectInvitation::where('token', $token)->first();
        $project = $invitation ? Project::withTrashed()->find($invitation->project_id) : null;
        $state = match (true) {
            ! $invitation => 'missing',
            ! $project || $project->trashed() || $project->archived_at => 'archived',
            (bool) $invitation->accepted_at => 'used',
            $invitation->expires_at && $invitation->expires_at->isPast() => 'expired',
            ! $user => 'guest',
            (bool) $project->roleOf($user) => 'member',
            $invitation->email && strtolower($user->email) !== $invitation->email => 'wrong',
            default => 'ok',
        };

        return compact('state', 'invitation', 'project');
    }

    /** UC03.04 bước 4: vào dự án với vai trò của lời mời; lời mời theo email chỉ dùng một lần. */
    public function accept(string $token, User $user): Project
    {
        ['state' => $state, 'invitation' => $invitation, 'project' => $project] = $this->check($token, $user);
        if ($state === 'member') {
            return $project; // UC03.04 2a: vai trò không đổi
        }
        abort_unless($state === 'ok', 403);

        try {
            DB::transaction(function () use ($project, $invitation, $user) {
                $project->members()->create(['user_id' => $user->id, 'role' => $invitation->role]);
                if ($invitation->email) {
                    $invitation->update(['accepted_at' => now()]);
                }
            });
        } catch (UniqueConstraintViolationException) {
            // Rà soát L4: request khác cùng lúc đã cho vào dự án, như UC03.04 2a
        }

        return $project;
    }
}
