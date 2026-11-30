<?php

// Module Thông báo, Dashboard (UC11.01–UC11.03). Phụ trách: Thế Anh.
// Đường dẫn của module (bảng 2.16, chương 2):
//   GET, PATCH, POST  /settings/notifications, /settings/notifications/test
//   GET          /dashboard?project={project}   (Breeze đang dùng /dashboard, xem routes/modules/account.php)

use App\Http\Controllers\MyTasksController;
use App\Http\Controllers\NotificationController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', [MyTasksController::class, 'dashboard'])->name('dashboard');

    Route::get('/settings/notifications', [NotificationController::class, 'show'])->name('notifications')->middleware('settings:notifications');
    Route::patch('/settings/notifications', [NotificationController::class, 'update']);
    // gửi email nên giới hạn: 5 lần mỗi phút
    Route::post('/settings/notifications/test', [NotificationController::class, 'test'])->middleware('throttle:5,1');
});
