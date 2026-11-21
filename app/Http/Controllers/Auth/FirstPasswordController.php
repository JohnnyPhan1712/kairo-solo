<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

/** 2026-11-21: lần đăng nhập đầu của tài khoản do quản trị viên cấp: đặt mật khẩu riêng, mật khẩu trong email hết tác dụng. */
class FirstPasswordController extends Controller
{
    public function create(Request $request)
    {
        return $request->user()->must_change_password ? view('auth.first-password') : redirect('/');
    }

    public function store(Request $request)
    {
        $user = $request->user();
        $request->validate([
            'password' => ['required', 'confirmed', Password::defaults(),
                fn ($attr, $value, $fail) => Hash::check($value, $user->password) && $fail('Choose a password different from the one in the email.')],
        ]);
        $user->forceFill(['password' => $request->password, 'must_change_password' => false])->save();

        return redirect('/')->with('status', 'Password saved. Use it next time you sign in.');
    }
}
