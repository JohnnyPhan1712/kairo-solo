<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\UserEmailService;
use App\Support\TimeZones;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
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
        abort_unless(config('app.registration'), 404); // S3: dùng nội bộ thì quản trị viên cấp tài khoản

        return view('auth.register');
    }

    /**
     * Handle an incoming registration request.
     *
     * @throws ValidationException
     */
    public function store(Request $request): RedirectResponse
    {
        abort_unless(config('app.registration'), 404);
        $request->merge(['timezone' => TimeZones::canonical($request->input('timezone'))]); // tên cũ của trình duyệt -> chuẩn trước khi kiểm
        $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', 'unique:'.User::class,
                fn ($attr, $value, $fail) => UserEmailService::takenBySomeoneElse((string) $value) && $fail('The email has already been taken.')],
            'password' => ['required', Rules\Password::defaults()], // Đợt 26: không nhập lại, có nút hiện mật khẩu
            'timezone' => ['nullable', 'timezone:all_with_bc'],
        ], ['email.unique' => 'This email is already registered. Sign in instead?']);

        $user = User::open(array_filter([
            'name' => $request->name,
            'email' => $request->email,
            'password' => Hash::make($request->password),
            'timezone' => $request->timezone, // rỗng thì giữ mặc định của model
        ]));

        event(new Registered($user));

        Auth::login($user);

        return redirect()->intended(route('my-tasks', absolute: false)); // UC01.01 4a: đến từ link mời thì quay lại trang lời mời
    }
}
