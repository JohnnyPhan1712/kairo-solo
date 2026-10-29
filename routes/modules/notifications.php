<?php

// Module Thông báo, Dashboard (UC31–UC33). Phụ trách: Thế Anh.
// Đường dẫn của module (bảng 2.5, chương 2):
//   GET, PATCH, POST  /settings/notifications, /settings/notifications/test
//   GET          /dashboard?project={project}   (Breeze đang dùng /dashboard, xem routes/modules/account.php)

use App\Http\Controllers\MyTasksController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', [MyTasksController::class, 'dashboard'])->name('dashboard');
});
