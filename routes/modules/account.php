<?php

// Module Tài khoản (UC01–UC03). Phụ trách: Phát.
// Đường dẫn của module (bảng 2.5, chương 2):
//   GET, PATCH   /profile                (hồ sơ, múi giờ, giờ làm việc)
//   Đăng ký, đăng nhập, đăng xuất: routes/auth.php (Breeze, cũng của Phát)

use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

// Trang Breeze mở sau khi đăng nhập. /dashboard là của Thế Anh (routes/modules/notifications.php):
// Phát đổi trang sau đăng nhập sang /schedule (màn hình mặc định) rồi xóa route này và view dashboard.
Route::get('/dashboard', function () {
    return view('dashboard');
})->middleware(['auth', 'verified'])->name('dashboard');
