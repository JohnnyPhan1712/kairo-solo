<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Mail\NotificationMail;
use App\Models\User;
use App\Services\AdminUserService;
use App\Services\UserEmailService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;
use Throwable;

/**
 * Module Quản trị (UC42). Phụ trách: Phát. Danh sách tài khoản, tạo, khóa, mở khóa; quyền do middleware `admin`.
 */
class UserController extends Controller
{
    const PER_PAGE = 25;

    public function index(Request $request)
    {
        $f = $request->validate(['q' => ['nullable', 'string', 'max:100'], 'role' => ['nullable', 'in:user,admin'], 'status' => ['nullable', 'in:active,locked']]);

        $users = User::withCount('memberships')
            ->when($f['q'] ?? null, function ($q, $term) {
                $like = '%'.addcslashes($term, '%_\\').'%';
                $q->where(fn ($q) => $q->where('name', 'like', $like)->orWhere('email', 'like', $like));
            })
            ->when($f['role'] ?? null, fn ($q, $role) => $q->where('role', $role))
            ->when($f['status'] ?? null, fn ($q, $status) => $q->where('is_locked', $status === 'locked'))
            ->orderBy('name')->orderBy('id')
            ->paginate(self::PER_PAGE)->withQueryString();

        return view('admin.users', ['users' => $users, 'filters' => $f]);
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
}
