<?php

// Module Tổ chức việc (UC11–UC14). Phụ trách: Chiến.
// Đường dẫn của module (bảng 2.16, chương 2):
//   GET          /my-tasks?view={view}
//   PUT          /views                  (lưu cả danh sách tab của một nơi, xem ViewController)
//   POST, PATCH, DELETE  /fields, /fields/{field}

use App\Http\Controllers\FieldController;
use App\Http\Controllers\MyTasksController;
use App\Http\Controllers\ViewController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->group(function () {
    Route::get('/my-tasks', [MyTasksController::class, 'index'])->name('my-tasks');
    Route::put('/views', [ViewController::class, 'sync']);
    Route::post('/fields', [FieldController::class, 'store']);
    Route::patch('/fields/{field}', [FieldController::class, 'update']);
    Route::delete('/fields/{field}', [FieldController::class, 'destroy']);
});
