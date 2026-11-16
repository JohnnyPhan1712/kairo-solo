<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class RegisteredUserController extends Controller
{
    /**
     * Display the registration view.
     */
    public function create(): View
    {
        return view('auth.register');
    }

    /**
     * Handle an incoming registration request.
     *
     * @throws ValidationException
     */
    public function store(Request $request): RedirectResponse
    {
        $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:'.User::class],
            'password' => ['required', Rules\Password::defaults()], // Đợt 26: không nhập lại, có nút hiện mật khẩu
            'timezone' => ['nullable', 'timezone:all_with_bc'], // Chrome có thể báo tên cũ như Asia/Saigon
        ], ['email.unique' => 'This email is already registered. Sign in instead?']);

        // Tài khoản và dữ liệu mặc định (User::created) cùng thành hoặc cùng hỏng
        $user = DB::transaction(fn () => User::create(array_filter([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'timezone' => $request->timezone, // rỗng thì giữ mặc định của model
        ])));

        event(new Registered($user));

        Auth::login($user);

        return redirect()->intended(route('schedule', absolute: false)); // UC01 4a: đến từ link mời thì quay lại trang lời mời
    }
}
