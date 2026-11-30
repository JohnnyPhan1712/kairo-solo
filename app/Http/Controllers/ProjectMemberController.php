<?php

namespace App\Http\Controllers;

use App\Models\Project;
use App\Models\ProjectInvitation;
use App\Models\ProjectMember;
use App\Models\User;
use App\Services\MembershipService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * Module Dự án (UC04.03): hộp Share. Ai trong dự án cũng xem được danh sách thành viên; mời, đổi vai trò, gỡ: Chủ dự án
 * của dự án chưa lưu trữ.
 */
class ProjectMemberController extends Controller
{
    public function __construct(private MembershipService $members) {}

    public function index(Request $request, Project $project)
    {
        $this->authorize('view', $project);
        $owner = $request->user()->can('manage', $project) && ! $project->archived_at;
        $invites = $owner ? $project->invitations()->latest('id')->get() : collect();

        return response()->json([
            'owner' => $owner,
            'transfer' => $request->user()->can('manage', $project), // cả dự án đã lưu trữ
            'members' => $project->members()->with('user:id,name,email')->get()->map(fn ($m) => [
                'id' => $m->user_id, 'name' => $m->user->name, 'email' => $m->user->email, 'role' => $m->role,
            ])->sortBy([fn ($a, $b) => ($b['role'] === 'owner') <=> ($a['role'] === 'owner'), fn ($a, $b) => $a['name'] <=> $b['name']])->values(),
            'pending' => $invites->whereNotNull('email')->whereNull('accepted_at')->filter(fn ($i) => $i->expires_at->isFuture())
                ->map(fn ($i) => $this->row($i))->values(),
            'links' => $invites->whereNull('email')->mapWithKeys(fn ($i) => [$i->role => route('invitations.show', $i->token)]),
        ]);
    }

    private function row(ProjectInvitation $i, bool $failed = false): array
    {
        return ['id' => $i->id, 'email' => $i->email, 'role' => $i->role, 'left' => (int) ceil(now()->diffInDays($i->expires_at)),
            'url' => route('invitations.show', $i->token), 'failed' => $failed];
    }

    public function store(Request $request, Project $project)
    {
        $this->manage($project);
        $data = $request->validate(['emails' => ['required', 'array', 'max:50'], 'emails.*' => ['string', 'max:255'], 'role' => ['required', Rule::in(ProjectMember::GIVEN)]]);
        $result = $this->members->invite($project, $request->user(), $data['emails'], $data['role']);

        return response()->json([
            'invited' => array_map(fn ($i) => $this->row($i, in_array($i->id, $result['failed'])), $result['invited']),
            'added' => array_map(fn ($u) => ['id' => $u->id, 'name' => $u->name, 'email' => $u->email, 'role' => $data['role']], $result['added']), // 2026-11-21: thêm thẳng
            'invalid' => $result['invalid'],
            'skipped' => $result['skipped'],
            'unknown' => $result['unknown'],
        ]);
    }

    public function revoke(Project $project, ProjectInvitation $invitation)
    {
        $this->manage($project);
        abort_unless($invitation->project_id === $project->id, 404);
        $this->members->revoke($invitation);

        return response()->noContent();
    }

    /** Invite link: action on | reset | off. */
    public function link(Request $request, Project $project)
    {
        $this->manage($project);
        $data = $request->validate(['role' => ['required', Rule::in(ProjectMember::GIVEN)], 'action' => ['required', 'in:on,reset,off']]);
        $link = $this->members->link($project, $request->user(), $data['role'], $data['action']);

        return response()->json(['url' => $link ? route('invitations.show', $link->token) : null]);
    }

    public function update(Request $request, Project $project, User $user)
    {
        $this->manage($project);
        $this->members->changeRole($project->members()->where('user_id', $user->id)->firstOrFail(), $request->validate(['role' => ['required', Rule::in(ProjectMember::GIVEN)]])['role']);

        return response()->noContent();
    }

    public function destroy(Project $project, User $user)
    {
        $this->manage($project);

        return response()->json(['batch_id' => $this->members->remove($project->members()->where('user_id', $user->id)->firstOrFail())]);
    }

    /** UC04.06: chuyển Chủ dự án (cả dự án đã lưu trữ). */
    public function transfer(Request $request, Project $project)
    {
        $this->authorize('manage', $project);
        $this->members->transfer($project, $request->validate(['user_id' => ['required', 'integer']])['user_id'], $request->user());

        return response()->noContent();
    }

    /** 2026-11-21: tự rời dự án (cả dự án đã lưu trữ). */
    public function leave(Request $request, Project $project)
    {
        $this->authorize('view', $project);

        return response()->json(['batch_id' => $this->members->leave($project, $request->user())]);
    }

    /** UC04.03 tiền điều kiện: Chủ dự án, dự án chưa lưu trữ. */
    private function manage(Project $project): void
    {
        $this->authorize('manage', $project);
        abort_if($project->archived_at, 403, 'Archived projects are read-only.');
    }
}
