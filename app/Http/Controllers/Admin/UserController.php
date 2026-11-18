<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AdminUserService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rules\Password;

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

    /** Rà soát S3, Đợt 7: dùng nội bộ, quản trị viên cấp tài khoản với mật khẩu tạm; người dùng tự đổi ở Settings › Account. */
    public function store(Request $request)
    {
        $request->merge(['email' => mb_strtolower(trim((string) $request->input('email')))]);
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:'.User::class],
            'password' => ['required', 'string', Password::defaults()],
        ], ['email.unique' => 'This email already has an account.']);
        User::open($data);

        return back()->with('status', 'Created an account for '.$data['email']);
    }

    public function update(Request $request, User $user, AdminUserService $accounts)
    {
        $data = $request->validate(['is_locked' => ['required', 'boolean']]);
        $accounts->setLocked($user, $request->user(), $data['is_locked']);

        return back()->with('status', ($data['is_locked'] ? 'Locked ' : 'Unlocked ').$user->name);
    }
}
