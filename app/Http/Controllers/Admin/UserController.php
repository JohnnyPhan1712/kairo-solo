<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Mail\NotificationMail;
use App\Models\Project;
use App\Models\ProjectMember;
use App\Models\User;
use App\Services\AdminUserService;
use App\Services\MembershipService;
use App\Services\UserEmailService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Throwable;

/**
 * Module Quản trị (UC13.01). Phụ trách: Phát. Danh sách tài khoản, tạo, khóa, mở khóa; quyền do middleware `admin`.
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

        // UC04.06: tài khoản bị khóa mà còn là Chủ dự án thì quản trị viên chuyển dự án cho một Biên tập (chỉ tên dự án, tên người)
        $users->getCollection()->where('is_locked', true)->load(['memberships' => fn ($q) => $q->where('role', ProjectMember::OWNER)->whereHas('project')
            ->with(['project:id,name', 'project.members' => fn ($q) => $q->where('role', ProjectMember::EDITOR)->whereRelation('user', 'is_locked', false)->with('user:id,name')])]);

        return view('admin.users', ['users' => $users, 'filters' => $f, 'reviewers' => User::where('is_locked', false)->orderBy('name')->get(['id', 'name', 'email'])]);
    }

    /**
     * Rà soát S3, Đợt 7: dùng nội bộ, quản trị viên cấp tài khoản. 2026-11-21: chỉ nhập tên + email; hệ thống sinh mật khẩu,
     * luôn gửi email (email đăng nhập, mật khẩu, link đăng nhập); lần đăng nhập đầu phải đặt mật khẩu mới (EnsurePasswordChanged).
     */
    public function store(Request $request)
    {
        $request->merge(['email' => mb_strtolower(trim((string) $request->input('email')))]);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:'.User::class,
                fn ($attr, $value, $fail) => UserEmailService::takenBySomeoneElse((string) $value) && $fail('The email has already been taken.')],
        ], ['email.unique' => 'This email already has an account.']);
        $password = Str::password(12, symbols: false); // không ký tự đặc biệt: dễ gõ lại từ email
        $user = User::open($data + ['password' => $password, 'must_change_password' => true]);
        $user->markEmailAsVerified(); // Q13: quản trị viên cấp tài khoản cho đúng email, mật khẩu gửi vào chính email đó
        try {
            // send, không queue: mật khẩu không nằm dạng chữ rõ trong bảng jobs/failed_jobs, và lỗi gửi thật báo được cho quản trị viên
            Mail::to($user->email)->send(new NotificationMail('account', 'Your Kairo account is ready', [
                'name' => $user->name, 'email' => $user->email, 'password' => $password, 'url' => route('login'),
            ]));
        } catch (Throwable) {
            return back()->with('status', 'Created an account for '.$user->email.', but the email could not be sent. Once mail works, they can use “Can\'t log in?” on the sign-in page to set a password.');
        }

        return back()->with('status', 'Created an account for '.$user->email.' and emailed the login details');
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

    /** UC04.06: chỉ khi tài khoản Chủ dự án đang bị khóa. */
    public function transferProject(Request $request, Project $project, MembershipService $members)
    {
        $id = $request->validate(['user_id' => ['required', 'integer']])['user_id'];
        $members->transfer($project, $id, $request->user(), byAdmin: true);

        return back()->with('status', User::whereKey($id)->value('name').' now owns '.$project->name);
    }
}
