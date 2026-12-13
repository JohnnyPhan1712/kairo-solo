<?php

// Module Tổ chức việc (UC04.01–UC04.04). Phụ trách: Chiến.
// Đường dẫn của module (bảng 2.16, chương 2):
//   GET          /my-tasks?view={view}
//   POST /views; PATCH, DELETE /views/{key}; PUT /views/order  (rà soát L3: một tab mỗi request, kèm version, xem ViewController)
//   POST         /embeds/check           (Đợt 19: kiểm link của tab Embed, trả link nhúng)
//   POST, PATCH, DELETE  /fields, /fields/{field}; PUT /fields/{field}/access (Đợt 20, Chủ dự án)
//   POST         /field-templates; DELETE /field-templates/{template} (mẫu thuộc tính tự lưu, 2026-11-05)
//   POST         /tasks/export  project, rows=view|all, columns=shown|all, subtasks=0|1, ids, cols (UC13.11; POST để danh sách id dài không vượt giới hạn URL)

use App\Http\Controllers\FieldController;
use App\Http\Controllers\MyTasksController;
use App\Http\Controllers\SyncController;
use App\Http\Controllers\TemplateController;
use App\Http\Controllers\ViewController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->group(function () {
    Route::get('/sync/pulse', [SyncController::class, 'pulse'])->middleware('throttle:120,1');
    Route::get('/my-tasks', [MyTasksController::class, 'index'])->name('my-tasks');
    Route::post('/views', [ViewController::class, 'store']);
    Route::put('/views/order', [ViewController::class, 'order']);
    Route::patch('/views/{key}', [ViewController::class, 'update']);
    Route::delete('/views/{key}', [ViewController::class, 'destroy']);
    Route::post('/embeds/check', [ViewController::class, 'embed']);
    Route::post('/tasks/export', [MyTasksController::class, 'export']);
    Route::post('/fields', [FieldController::class, 'store']);
    Route::patch('/fields/{field}', [FieldController::class, 'update']);
    Route::put('/fields/{field}/access', [FieldController::class, 'access']); // Đợt 20: Field access
    Route::put('/projects/{project}/columns/{key}/access', [FieldController::class, 'columnAccess']); // Assignee, Due date
    Route::delete('/fields/{field}', [FieldController::class, 'destroy']);
    // Rà soát L3 (Đợt 17): một section/option mỗi request, kèm version; thêm đổi thứ tự (2026-12-13)
    Route::put('/fields/{field}/options/order', [FieldController::class, 'orderOptions']);
    Route::post('/fields/{field}/options', [FieldController::class, 'addOption']);
    Route::patch('/fields/{field}/options/{option}', [FieldController::class, 'editOption']);
    Route::delete('/fields/{field}/options/{option}', [FieldController::class, 'removeOption']);
    Route::post('/field-templates', [TemplateController::class, 'saveField']);
    Route::delete('/field-templates/{template}', [TemplateController::class, 'destroyField']);
});
