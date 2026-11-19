<?php

// Module Việc và Inbox (UC04–UC10). Phụ trách: Quân.
// Đường dẫn của module (bảng 2.16, chương 2):
//   GET          /inbox?source=&sort=
//   POST         /inbox/bulk (mục 21.5)
//   POST         /tasks
//   GET          /tasks/done?project=&before= (P1, 2026-11-19)
//   GET, PATCH, DELETE  /tasks/{task}
//   PATCH        /tasks/{task}/status
//   POST, DELETE /tasks/{task}/dependencies, /tasks/{task}/dependencies/{blocker}

use App\Http\Controllers\InboxController;
use App\Http\Controllers\TaskController;
use App\Http\Controllers\TaskDependencyController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->group(function () {
    Route::get('/inbox', [InboxController::class, 'index'])->name('inbox');
    Route::get('/inbox/peek', [InboxController::class, 'peek']); // Đợt 25: số Inbox và việc mới nhất cho thông báo trình duyệt
    Route::post('/inbox/bulk', [InboxController::class, 'bulk']);
    Route::post('/tasks', [TaskController::class, 'store']);
    Route::get('/tasks/done', [TaskController::class, 'done']); // P1: trang việc đã xong kế tiếp
    Route::get('/tasks/{task}', [TaskController::class, 'show'])->whereNumber('task');
    Route::patch('/tasks/dates', [TaskController::class, 'dates']); // Đợt 12: dời ngày cả nhóm đã chọn
    Route::patch('/tasks/{task}', [TaskController::class, 'update'])->whereNumber('task');
    Route::delete('/tasks/{task}', [TaskController::class, 'destroy'])->whereNumber('task');
    Route::post('/tasks/{task}/duplicate', [TaskController::class, 'duplicate'])->whereNumber('task');
    Route::patch('/tasks/{task}/status', [TaskController::class, 'status']);
    Route::post('/tasks/{task}/dependencies', [TaskDependencyController::class, 'store']);
    Route::delete('/tasks/{task}/dependencies/{blocker}', [TaskDependencyController::class, 'destroy']);
});
