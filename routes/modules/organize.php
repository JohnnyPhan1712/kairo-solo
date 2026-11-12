<?php

// Module Tổ chức việc (UC11–UC14). Phụ trách: Chiến.
// Đường dẫn của module (bảng 2.16, chương 2):
//   GET          /my-tasks?view={view}
//   PUT          /views                  (lưu cả danh sách tab của một nơi, xem ViewController)
//   POST, PATCH, DELETE  /fields, /fields/{field}
//   POST         /field-templates; DELETE /field-templates/{template} (mẫu thuộc tính tự lưu, 2026-11-05)
//   GET          /tasks/export?project=&rows=view|all&columns=shown|all&subtasks=0|1&ids=&cols=  (UC15)

use App\Http\Controllers\FieldController;
use App\Http\Controllers\MyTasksController;
use App\Http\Controllers\TemplateController;
use App\Http\Controllers\ViewController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->group(function () {
    Route::get('/my-tasks', [MyTasksController::class, 'index'])->name('my-tasks');
    Route::put('/views', [ViewController::class, 'sync']);
    Route::get('/tasks/export', [MyTasksController::class, 'export']);
    Route::post('/fields', [FieldController::class, 'store']);
    Route::patch('/fields/{field}', [FieldController::class, 'update']);
    Route::delete('/fields/{field}', [FieldController::class, 'destroy']);
    Route::post('/field-templates', [TemplateController::class, 'saveField']);
    Route::delete('/field-templates/{template}', [TemplateController::class, 'destroyField']);
});
