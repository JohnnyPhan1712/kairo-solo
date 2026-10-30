<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AdminUserService;
use Illuminate\Http\Request;

/**
 * Module Quản trị (UC34). Phụ trách: Phát. Danh sách tài khoản, khóa, mở khóa; quyền do middleware `admin`.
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

    public function update(Request $request, User $user, AdminUserService $accounts)
    {
        $data = $request->validate(['is_locked' => ['required', 'boolean']]);
        $accounts->setLocked($user, $request->user(), $data['is_locked']);

        return back()->with('status', ($data['is_locked'] ? 'Locked ' : 'Unlocked ').$user->name);
    }
}
