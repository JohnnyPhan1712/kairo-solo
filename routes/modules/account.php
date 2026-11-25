<?php

// Module Tài khoản (UC01–UC03). Phụ trách: Phát.
// Đường dẫn của module (bảng 2.16, chương 2):
//   GET, PATCH   /profile                (hồ sơ, mật khẩu, múi giờ, giờ làm việc)
//   Đăng ký, đăng nhập, đăng xuất: routes/auth.php (Breeze)
//   Không có xóa tài khoản: tài khoản chỉ bị khóa (BR43)

use App\Http\Controllers\ConnectedAppController;
use App\Http\Controllers\ProfileController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit')->middleware('settings:profile');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    // Đợt 25, hộp Settings như Asana: Account (đổi mật khẩu, đăng xuất nơi khác), Display (tùy chọn hiển thị)
    Route::get('/settings/account', [ProfileController::class, 'account'])->name('settings.account')->middleware('settings:account');
    Route::put('/settings/password', [ProfileController::class, 'password'])->name('settings.password');
    Route::post('/settings/logout-others', [ProfileController::class, 'logoutOthers'])->name('settings.logout-others');
    Route::get('/settings/display', [ProfileController::class, 'display'])->name('settings.display')->middleware('settings:display');
    Route::patch('/settings/display', [ProfileController::class, 'saveDisplay']);
    Route::get('/settings/schedule', [ProfileController::class, 'schedule'])->name('settings.schedule')->middleware('settings:schedule'); // Đợt 26: giờ làm việc
    Route::patch('/settings/schedule', [ProfileController::class, 'saveSchedule']);
    Route::get('/settings/navigation', [ProfileController::class, 'navigation'])->name('settings.navigation')->middleware('settings:navigation'); // Đợt 26
    Route::patch('/settings/navigation', [ProfileController::class, 'saveNavigation']);
    Route::put('/settings/away', [ProfileController::class, 'away'])->name('settings.away');
    // MCP (2026-11-25): ứng dụng đã kết nối qua OAuth
    Route::get('/settings/apps', [ConnectedAppController::class, 'index'])->name('settings.apps')->middleware('settings:apps');
    Route::delete('/settings/apps/{client}', [ConnectedAppController::class, 'destroy'])->name('settings.apps.destroy');
});
