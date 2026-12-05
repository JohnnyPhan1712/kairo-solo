<?php

// Module Việc và Inbox (UC02.01, UC02.03–UC02.06, UC02.08–UC12.03). Phụ trách: Quân.
// Đường dẫn của module (bảng 2.16, chương 2):
//   GET          /inbox
//   PATCH        /inbox/notifications/{id} (read, bookmarked, archived), POST /inbox/notifications/read|archive
//   POST         /tasks
//   GET          /tasks/done?project=&before= (P1, 2026-11-19)
//   GET, PATCH, DELETE  /tasks/{task}
//   PATCH        /tasks/{task}/status
//   PATCH        /tasks/{task}/parent (2026-11-19: Convert to › Subtask, Remove as subtask)
//   POST, DELETE /tasks/{task}/dependencies, /tasks/{task}/dependencies/{blocker}
//   POST, DELETE /tasks/{task}/collaborators, /tasks/{task}/collaborators/{user} (2026-12-01)

use App\Http\Controllers\InboxController;
use App\Http\Controllers\TaskCollaboratorController;
use App\Http\Controllers\TaskController;
use App\Http\Controllers\TaskDependencyController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->group(function () {
    Route::get('/inbox', [InboxController::class, 'index'])->name('inbox');
    Route::get('/inbox/peek', [InboxController::class, 'peek']); // Đợt 25: số Inbox và việc mới nhất cho thông báo trình duyệt
    Route::patch('/inbox/notifications/{notification}', [InboxController::class, 'update']); // 2026-11-19: đọc, Bookmark, Archive
    Route::post('/inbox/notifications/{what}', [InboxController::class, 'markAll'])->whereIn('what', ['read', 'archive']);
    Route::post('/tasks', [TaskController::class, 'store']);
    Route::get('/tasks/done', [TaskController::class, 'done']); // P1: trang việc đã xong kế tiếp
    Route::get('/tasks/{task}', [TaskController::class, 'show'])->whereNumber('task');
    Route::patch('/tasks/dates', [TaskController::class, 'dates']); // Đợt 12: dời ngày cả nhóm đã chọn
    Route::patch('/tasks/{task}', [TaskController::class, 'update'])->whereNumber('task');
    Route::delete('/tasks/{task}', [TaskController::class, 'destroy'])->whereNumber('task');
    Route::post('/tasks/{task}/duplicate', [TaskController::class, 'duplicate'])->whereNumber('task');
    Route::patch('/tasks/{task}/status', [TaskController::class, 'status']);
    Route::patch('/tasks/{task}/parent', [TaskController::class, 'parent'])->whereNumber('task');
    Route::post('/tasks/{task}/dependencies', [TaskDependencyController::class, 'store']);
    Route::delete('/tasks/{task}/dependencies/{blocker}', [TaskDependencyController::class, 'destroy']);
    Route::post('/tasks/{task}/collaborators', [TaskCollaboratorController::class, 'store'])->whereNumber('task'); // 2026-12-01
    Route::delete('/tasks/{task}/collaborators/{user}', [TaskCollaboratorController::class, 'destroy'])->whereNumber(['task', 'user']);
});
