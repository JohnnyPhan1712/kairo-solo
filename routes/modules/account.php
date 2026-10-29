<?php

// Module Tài khoản (UC01–UC03). Phụ trách: Phát.
// Đường dẫn của module (bảng 2.16, chương 2):
//   GET, PATCH   /profile                (hồ sơ, mật khẩu, múi giờ, giờ làm việc)
//   Đăng ký, đăng nhập, đăng xuất: routes/auth.php (Breeze)
//   GET, POST    /onboarding             (hướng dẫn lần đầu, UC36)
//   Không có xóa tài khoản: tài khoản chỉ bị khóa (BR31)

use App\Http\Controllers\OnboardingController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::get('/onboarding', [OnboardingController::class, 'show'])->name('onboarding');
    Route::post('/onboarding', [OnboardingController::class, 'store']);
});
