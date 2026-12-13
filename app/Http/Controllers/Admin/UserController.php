<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Project;
use App\Models\ProjectMember;
use App\Models\User;
use App\Services\AdminUserService;
use App\Services\MembershipService;
use Illuminate\Http\Request;

/**
 * Module Quản trị (UC16.01). Phụ trách: Phát. Danh sách tài khoản, khóa, mở khóa, người duyệt timesheet, chuyển chủ dự án; quyền do middleware `admin`.
 */
class UserController extends Controller
{
    const PER_PAGE = 25;

    public function index(Request $request)
    {
        $f = $request->validate(['q' => ['nullable', 'string', 'max:100'], 'role' => ['nullable', 'in:user,admin'], 'status' => ['nullable', 'in:active,locked']]);

        $users = User::withCount('memberships')->with('timesheetReviewer:id,name')
            ->when($f['q'] ?? null, function ($q, $term) {
                $like = '%'.addcslashes($term, '%_\\').'%';
                $q->where(fn ($q) => $q->where('name', 'like', $like)->orWhere('email', 'like', $like));
            })
            ->when($f['role'] ?? null, fn ($q, $role) => $q->where('role', $role))
            ->when($f['status'] ?? null, fn ($q, $status) => $q->where('is_locked', $status === 'locked'))
            ->orderBy('name')->orderBy('id')
            ->paginate(self::PER_PAGE)->withQueryString();

        // UC03.06: tài khoản bị khóa mà còn là Chủ dự án thì quản trị viên chuyển dự án cho một Biên tập (chỉ tên dự án, tên người)
        $users->getCollection()->where('is_locked', true)->load(['memberships' => fn ($q) => $q->where('role', ProjectMember::OWNER)->whereHas('project')
            ->with(['project:id,name', 'project.members' => fn ($q) => $q->where('role', ProjectMember::EDITOR)->whereRelation('user', 'is_locked', false)->with('user:id,name')])]);

        return view('admin.users', ['users' => $users, 'filters' => $f, 'reviewers' => User::where('is_locked', false)->orderBy('name')->get(['id', 'name', 'email'])]);
    }

    public function update(Request $request, User $user, AdminUserService $accounts)
    {
        $data = $request->validate(['is_locked' => ['required', 'boolean']]);
        $accounts->setLocked($user, $request->user(), $data['is_locked']);

        return back()->with('status', ($data['is_locked'] ? 'Locked ' : 'Unlocked ').$user->name);
    }

    /** BR07.05: người duyệt timesheet, như Asana (Admin console › Timesheet management › Reviewer). */
    public function reviewer(Request $request, User $user, AdminUserService $accounts)
    {
        $id = $request->validate(['reviewer_id' => ['nullable', 'integer']])['reviewer_id'] ?? null;
        $accounts->setReviewer($user, $id === null ? null : (int) $id);

        return back()->with('status', $id ? User::whereKey($id)->value('name').' now reviews the timesheets of '.$user->name : 'Project owners review the timesheets of '.$user->name);
    }

    /** UC03.06: chỉ khi tài khoản Chủ dự án đang bị khóa. */
    public function transferProject(Request $request, Project $project, MembershipService $members)
    {
        $id = $request->validate(['user_id' => ['required', 'integer']])['user_id'];
        $members->transfer($project, $id, $request->user(), byAdmin: true);

        return back()->with('status', User::whereKey($id)->value('name').' now owns '.$project->name);
    }
}
