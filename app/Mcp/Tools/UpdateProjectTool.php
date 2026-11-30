<?php

namespace App\Mcp\Tools;

use App\Models\Field;
use App\Models\Project;
use App\Models\ProjectMember;
use App\Models\User;
use App\Services\AuditService;
use App\Services\FieldService;
use App\Services\MembershipService;
use App\Services\ProjectService;
use App\Services\StatusUpdateService;
use App\Services\TaskService;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\ResponseFactory;
use Laravel\Mcp\Server\Attributes\Description;
use Laravel\Mcp\Server\Attributes\Name;

#[Name('update_project')]
#[Description('Update a project: settings (name, color, due date, work days, dependency shifting, archive; owner only), post a status update (editors too), add sections, add members or change member roles (owner only). Adding members or changing roles needs the user\'s explicit OK: call first without confirm_token to get a preview and a confirm_token (nothing changes), show the preview to the user, and only if they agree call again with the same arguments plus confirm_token. People with a Kairo account are added at once and emailed; others get an email invitation valid 7 days. Members cannot be removed here. The batch_id can be passed to undo.')]
class UpdateProjectTool extends KairoTool
{
    const SETTINGS = ['name', 'color', 'due_date', 'work_days', 'dependency_shift', 'archived'];

    /** Người được thêm hoặc mời qua MCP mỗi người dùng mỗi ngày (rà soát bảo mật 2b: agent bị lừa gửi thư mời hàng loạt). */
    const INVITES_PER_DAY = 30;

    /** Mã xác nhận của bản xem trước còn dùng được (giây). */
    const CONFIRM_SECONDS = 600;

    public function handle(Request $request, ProjectService $projects, FieldService $fields, MembershipService $members, AuditService $audit): ResponseFactory
    {
        $user = $this->user($request);
        $in = $request->validate([
            'project_id' => 'required|integer',
            // luật chép từ ProjectController::update, status
            'name' => 'sometimes|required|string|max:100', 'color' => 'sometimes|integer|between:1,16',
            'due_date' => 'sometimes|nullable|date_format:Y-m-d', 'work_days' => 'sometimes|in:all,business',
            'dependency_shift' => 'sometimes|in:'.implode(',', TaskService::SHIFTS), 'archived' => 'sometimes|boolean',
            'status' => 'sometimes|required|in:'.implode(',', Project::STATUSES),
            'status_text' => 'sometimes|nullable|string|max:20000',
            'add_sections' => 'sometimes|array|max:20', 'add_sections.*' => ['required', 'string', 'max:100', 'regex:/\S/'],
            'add_members' => 'sometimes|array', 'add_members.emails' => 'required_with:add_members|array|min:1|max:50',
            'add_members.emails.*' => 'string|max:255', 'add_members.role' => 'required_with:add_members|in:editor,commenter,viewer',
            'member_roles' => 'sometimes|array|max:50', 'member_roles.*.user_id' => 'required|integer', 'member_roles.*.role' => 'required|in:editor,commenter,viewer',
            'confirm_token' => 'sometimes|string|max:64',
        ]);
        $project = $this->findProject($in['project_id'], $user);
        $settings = array_intersect_key($in, array_flip(self::SETTINGS));
        $access = isset($in['add_members']) || isset($in['member_roles']);
        $roles = [];
        if (($settings || $access) && $user->cannot('manage', $project)) {
            throw ValidationException::withMessages(['project_id' => 'Only the project owner can change these settings or members.']);
        }
        if (array_key_exists('archived', $in) && (array_key_exists('status', $in) || isset($in['add_sections']))) { // quyền xét theo trạng thái lưu trữ trước lần gọi
            throw ValidationException::withMessages(['archived' => 'Archive or unarchive in a call of its own.']);
        }
        if ((array_key_exists('status', $in) || isset($in['add_sections'])) && $user->cannot('edit', $project)) {
            throw ValidationException::withMessages(['project_id' => 'You cannot edit this project (not an editor, or archived).']);
        }
        if ($access) {
            if ($project->archived_at) {
                throw ValidationException::withMessages(['project_id' => 'Archived projects are read-only.']);
            }
            $roles = $this->roleChanges($project, $in['member_roles'] ?? []);
            // Như Asana: thêm người, đổi quyền cần người dùng đồng ý. Server cấp mã ở bản xem trước, gắn với đúng thay đổi đó,
            // nên agent không bỏ qua được bước xem trước (rà soát bảo mật 2b)
            $change = hash('sha256', json_encode([$user->id, $project->id, $in['add_members'] ?? null, $in['member_roles'] ?? null]));
            if (! isset($in['confirm_token'])) {
                $token = Str::random(40);
                Cache::put("mcp-confirm:$token", $change, self::CONFIRM_SECONDS);

                return Response::structured(['changed' => false, 'preview' => $this->preview($project, $in['add_members'] ?? null, $roles, $members),
                    'confirm_token' => $token,
                    'next' => 'Nothing was changed. Show this preview to the user; only after they agree, call again with the same arguments and this confirm_token (valid 10 minutes).']);
            }
            if (Cache::pull('mcp-confirm:'.$in['confirm_token']) !== $change) {
                throw ValidationException::withMessages(['confirm_token' => 'This confirm_token does not match these changes or has expired. Call without it to get a new preview.']);
            }
            $this->limitInvites($user, $project, $in['add_members'] ?? null, $members);
        }

        $result = [];
        $batch = $audit->batch(function () use ($project, $in, $settings, $roles, $projects, $fields, $members, $user, &$result) {
            $settings && $projects->update($project, $settings);
            if (array_key_exists('status', $in)) {
                app(StatusUpdateService::class)->send($project, $user, ['status' => $in['status'], 'body' => filled($in['status_text'] ?? null) ? '<p>'.nl2br(e($in['status_text'])).'</p>' : null]); // BR110
            }
            foreach ($in['add_sections'] ?? [] as $name) {
                $section = Field::sectionOf($project);
                $user->can('manage', $section) || throw ValidationException::withMessages(['add_sections' => 'You cannot edit the sections of this project.']);
                $fields->addOption($section, ['name' => trim($name)], null);
            }
            if (isset($in['add_members'])) {
                $done = $members->invite($project, $user, $in['add_members']['emails'], $in['add_members']['role']);
                $result['members'] = ['added' => array_map(fn (User $u) => $u->email, $done['added']), 'invited' => array_map(fn ($i) => $i->email, $done['invited']),
                    // thư mời không vào được hàng đợi: lời mời vẫn có, người dùng gửi link mời ở Share trên Kairo
                    'invitation_email_failed' => $done['invited'] ? array_values(array_map(fn ($i) => $i->email, array_filter($done['invited'], fn ($i) => in_array($i->id, $done['failed'])))) : []]
                    + array_intersect_key($done, array_flip(['skipped', 'invalid', 'unknown']));
            }
            foreach ($roles as $change) {
                $members->changeRole($change['member'], $change['to']);
            }
        });
        $project->refresh();

        return Response::structured(['changed' => true, 'project' => $project->only('id', 'name', 'status', 'color') + ['archived' => (bool) $project->archived_at],
            'sections' => array_column(Field::sectionOf($project)->options ?? [], 'name', 'id'), 'batch_id' => $batch] + $result);
    }

    /** Đổi vai trò: chỉ thành viên hiện có, không phải Chủ dự án (MembershipService::changeRole cũng chặn). */
    private function roleChanges(Project $project, array $rows): array
    {
        return array_map(function ($row) use ($project) {
            $member = $project->members()->with('user:id,name')->where('user_id', $row['user_id'])->first();
            if (! $member || $member->role === ProjectMember::OWNER) {
                throw ValidationException::withMessages(['member_roles' => "User {$row['user_id']} is not a member whose role can change."]);
            }

            return ['member' => $member, 'to' => $row['role']];
        }, $rows);
    }

    /**
     * Bản xem trước không cho biết email nào đã có tài khoản Kairo (rà soát bảo mật 2b: không thành nơi dò tài khoản);
     * web cũng chỉ lộ điều đó sau khi thêm thật.
     */
    private function preview(Project $project, ?array $add, array $roles, MembershipService $members): array
    {
        $sorted = $add ? $members->sort($project, $add['emails']) : null;
        $new = $sorted ? [...array_keys($sorted['add']), ...$sorted['invite'], ...$sorted['unknown']] : [];

        return array_filter([
            'add_or_invite' => array_map(fn ($e) => ['email' => $e, 'role' => $add['role']], $new),
            'how' => $new ? 'People with a Kairo account are added at once (email and Inbox notice); others get an invitation email valid 7 days, or are skipped if sign-up is closed.' : null,
            'skipped_already_member_or_invited' => $sorted['skipped'] ?? [],
            'invalid_email' => $sorted['invalid'] ?? [],
            'role_changes' => array_map(fn ($c) => ['user_id' => $c['member']->user_id, 'name' => $c['member']->user?->name, 'from' => $c['member']->role, 'to' => $c['to']], $roles),
        ]);
    }

    private function limitInvites(User $user, Project $project, ?array $add, MembershipService $members): void
    {
        if (! $add) {
            return;
        }
        $sorted = $members->sort($project, $add['emails']);
        $count = count($sorted['add']) + count($sorted['invite']);
        $key = "mcp-invites:$user->id";
        if ($count > RateLimiter::remaining($key, self::INVITES_PER_DAY)) {
            throw ValidationException::withMessages(['add_members' => 'Apps can add or invite up to '.self::INVITES_PER_DAY.' people a day. Add the rest in Kairo (Share).']);
        }
        for ($i = 0; $i < $count; $i++) {
            RateLimiter::hit($key, 86400);
        }
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'project_id' => $schema->integer()->required(),
            'name' => $schema->string(),
            'color' => $schema->integer()->description('1-16'),
            'due_date' => $schema->string()->description('"YYYY-MM-DD" or null'),
            'work_days' => $schema->string()->enum(['all', 'business']),
            'dependency_shift' => $schema->string()->enum(TaskService::SHIFTS)->description('How waiting tasks move when a blocker\'s due date moves'),
            'archived' => $schema->boolean()->description('Archived projects are read-only'),
            'status' => $schema->string()->enum(Project::STATUSES)->description('Posts a status update with this label; every other member gets an Inbox notice'),
            'status_text' => $schema->string()->description('Plain text of the status update (with status)'),
            'add_sections' => $schema->array()->items($schema->string())->description('Section names to add at the end'),
            'add_members' => $schema->object([
                'emails' => $schema->array()->items($schema->string())->required(),
                'role' => $schema->string()->enum(ProjectMember::GIVEN)->required(),
            ])->description('People to add or invite (needs confirm)'),
            'member_roles' => $schema->array()->items($schema->object([
                'user_id' => $schema->integer()->required(),
                'role' => $schema->string()->enum(ProjectMember::GIVEN)->required(),
            ]))->description('Change roles of current members (needs confirm); the owner cannot change'),
            'confirm_token' => $schema->string()->description('From the preview of member changes; send it only after the user agreed'),
        ];
    }
}
