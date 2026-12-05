<?php

// Module Tài khoản (UC01.01–UC01.03). Phụ trách: Phát.
// Đường dẫn của module (bảng 2.16, chương 2):
//   GET, PATCH   /profile                (hồ sơ, mật khẩu, múi giờ, giờ làm việc)
//   POST, DELETE /settings/emails        (email phụ; GET .../verify có chữ ký)
//   Đăng ký, đăng nhập, đăng xuất: routes/auth.php (Breeze)
//   Không có xóa tài khoản: tài khoản chỉ bị khóa (BR16.03)

use App\Http\Controllers\ConnectedAppController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\UserEmailController;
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
    // Email forwarding kiểu Asana (2026-11-28): email phụ để nhận ra người gửi thư tới địa chỉ chung
    // 10 thư xác minh mỗi giờ mỗi người: không dùng Kairo gửi thư hàng loạt tới địa chỉ lạ (ngoài giới hạn 3 thư/giờ mỗi địa chỉ)
    Route::post('/settings/emails', [UserEmailController::class, 'store'])->name('emails.store')->middleware('throttle:10,60,user-emails');
    Route::post('/settings/emails/{userEmail}/resend', [UserEmailController::class, 'resend'])->name('emails.resend')->middleware('throttle:10,60,user-emails');
    Route::delete('/settings/emails/{userEmail}', [UserEmailController::class, 'destroy'])->name('emails.destroy');
    // Link xác minh trong thư: có chữ ký 24 giờ, và phải đăng nhập đúng người đã thêm (máy quét link của hộp thư không bấm thay được,
    // người khác thêm cùng email rồi để chủ hộp thư bấm cũng không được); chưa đăng nhập thì đăng nhập xong quay lại link
    Route::get('/settings/emails/{userEmail}/verify', [UserEmailController::class, 'verify'])->name('emails.verify')->middleware('signed');
    // MCP (2026-11-25): ứng dụng đã kết nối qua OAuth
    Route::get('/settings/apps', [ConnectedAppController::class, 'index'])->name('settings.apps')->middleware('settings:integrations');
    Route::delete('/settings/apps/{client}', [ConnectedAppController::class, 'destroy'])->name('settings.apps.destroy');
});
