<?php

namespace App\Services;

use App\Mail\ProjectInvitationMail;
use App\Models\Field;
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
 * Thành viên và lời mời (UC17, UC22; BR13, BR17). Thu hồi lời mời hay tắt link là xóa dòng (có ghi nhật ký),
 * nên token không còn thì không phân biệt được "đã thu hồi" với "không có": cùng một thông báo.
 */
class MembershipService
{
    const EMAIL_DAYS = 7; // BR17
    const MAX_PENDING = 100; // lời mời qua email đang chờ mỗi dự án (rà soát S2)

    public function __construct(private AuditService $audit) {}

    /**
     * UC17 bước 2: mỗi email một lời mời; email sai, đã là thành viên hoặc đang có lời mời chờ thì bỏ qua và báo.
     * Tắt đăng ký (dùng nội bộ, S3) thì email chưa có tài khoản cũng bỏ qua, báo nhờ quản trị viên tạo tài khoản.
     */
    public function invite(Project $project, User $by, array $emails, string $role): array
    {
        $result = ['invited' => [], 'invalid' => [], 'skipped' => [], 'unknown' => [], 'failed' => []];
        $members = $project->users()->pluck('email')->map(fn ($e) => strtolower($e))->all();
        $emails = array_unique(array_map(fn ($e) => strtolower(trim($e)), $emails));
        // Rà soát S2: kiểm trước khi gửi thư nào. Đếm cả địa chỉ sẽ bị bỏ qua (sai, đã là thành viên) nên có thể từ chối hơi sớm khi gần đầy.
        $left = self::MAX_PENDING - $project->invitations()->whereNotNull('email')->whereNull('accepted_at')->where('expires_at', '>', now())->count();
        if (count($emails) > $left) {
            throw ValidationException::withMessages(['emails' => 'A project can have '.self::MAX_PENDING.' pending invitations. '
                .($left > 0 ? "You can send $left more." : 'Revoke some before inviting more people.')]);
        }
        $accounts = config('app.registration') ? null : User::whereIn('email', $emails)->pluck('email')->map(fn ($e) => strtolower($e))->all();
        foreach ($emails as $email) {
            if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
                $result['invalid'][] = $email;
            } elseif ($accounts !== null && ! in_array($email, $accounts)) {
                $result['unknown'][] = $email;
            } elseif (in_array($email, $members) || $this->pendingFor($project, $email)) {
                $result['skipped'][] = $email;
            } else {
                $invitation = $project->invitations()->create([
                    'email' => $email, 'role' => $role, 'token' => User::newToken(), 'invited_by' => $by->id,
                    'expires_at' => now()->addDays(self::EMAIL_DAYS),
                ]);
                $result['invited'][] = $invitation;
                try {
                    Mail::to($email)->queue(new ProjectInvitationMail($invitation)); // rà soát P4: worker gửi, lỗi SMTP vào failed_jobs
                } catch (Throwable) {
                    $result['failed'][] = $invitation->id; // UC17 2b: không vào được hàng đợi; lời mời vẫn dùng được, gửi link trực tiếp
                }
            }
        }

        return $result;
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

    /** UC17 1b; BR13: không hạ vai trò Chủ dự án. Hạ xuống Viewer thì việc đang giao về chưa giao như khi gỡ (rà soát L4). */
    public function changeRole(ProjectMember $member, string $role): void
    {
        if ($member->role === ProjectMember::OWNER) {
            throw ValidationException::withMessages(['role' => 'The owner cannot be demoted. A project always has one owner.']);
        }
        $this->audit->batch(function () use ($member, $role) {
            if ($role === ProjectMember::VIEWER) {
                $this->unassign($member);
            }
            $member->update(['role' => $role]);
        });
    }

    /**
     * UC17 1c, BR13: gỡ thành viên. Việc (kể cả Pending, việc con) đang giao cho họ về chưa giao, khối giờ chưa bắt đầu
     * của họ cho các việc đó bị xóa, section/field riêng của họ trên các việc đó bị bỏ; bình luận, message giữ nguyên.
     */
    public function remove(ProjectMember $member): string
    {
        if ($member->role === ProjectMember::OWNER) {
            throw ValidationException::withMessages(['member' => 'The owner cannot be removed. A project always has one owner.']);
        }

        return $this->audit->batch(function () use ($member) {
            $this->unassign($member);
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

    /** Việc (kể cả Pending, việc con) đang giao cho thành viên về chưa giao; khối giờ chưa bắt đầu, section/field riêng của họ bị bỏ. */
    private function unassign(ProjectMember $member): void
    {
        $mine = Field::where('user_id', $member->user_id)->pluck('id')->all();
        foreach (Task::where('project_id', $member->project_id)->where('assignee_id', $member->user_id)->get() as $task) {
            $task->timeBlocks()->where('user_id', $member->user_id)->where('start_at', '>', now())->get()->each->delete();
            $task->update([
                'assignee_id' => null,
                'planned_on' => null, // kế hoạch ngày, ước lượng là của người phụ trách cũ
                'estimate_minutes' => null,
                'status' => $task->isPending() ? Task::TODO : $task->status,
                'field_values' => array_diff_key($task->field_values ?? [], array_flip($mine)) ?: null,
            ]);
        }
    }

    /**
     * UC22 bước 2: trạng thái của một link với người đang mở. state: ok | guest | member | missing | expired | used |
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

    /** UC22 bước 4: vào dự án với vai trò của lời mời; lời mời theo email chỉ dùng một lần. */
    public function accept(string $token, User $user): Project
    {
        ['state' => $state, 'invitation' => $invitation, 'project' => $project] = $this->check($token, $user);
        if ($state === 'member') {
            return $project; // UC22 2a: vai trò không đổi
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
            // Rà soát L4: request khác cùng lúc đã cho vào dự án, như UC22 2a
        }

        return $project;
    }
}
