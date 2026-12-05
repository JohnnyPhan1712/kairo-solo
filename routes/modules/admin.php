<?php

// Module Quản trị (UC16.01–UC16.02). Phụ trách: Phát.
// Đường dẫn của module (bảng 2.16, chương 2):
//   GET, POST    /admin/users
//   PATCH        /admin/users/{user}
//   PUT          /admin/users/{user}/reviewer (BR07.05)
//   PUT          /admin/projects/{project}/owner (UC03.06, chủ bị khóa)
//   GET          /admin/audit-logs

use App\Http\Controllers\Admin\AuditLogController;
use App\Http\Controllers\Admin\UserController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'admin'])->prefix('admin')->group(function () {
    Route::get('/users', [UserController::class, 'index'])->name('admin.users');
    Route::post('/users', [UserController::class, 'store']);
    Route::patch('/users/{user}', [UserController::class, 'update']);
    Route::put('/users/{user}/reviewer', [UserController::class, 'reviewer']);
    Route::put('/projects/{project}/owner', [UserController::class, 'transferProject']);
    Route::get('/audit-logs', [AuditLogController::class, 'index'])->name('admin.audit-logs');
});
