<?php

// Lịch sử và khôi phục (UC40–UC43). Bảng 2.16, chương 2.

use App\Http\Controllers\AuditController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->controller(AuditController::class)->group(function () {
    Route::post('/undo/{batch}', 'undo')->whereUuid('batch');
    Route::post('/audit-logs/{log}/restore', 'restore');
    // Mục trong Trash vẫn xem được History (BR38)
    Route::get('/tasks/{task}/history', 'taskHistory')->withTrashed();
    Route::get('/pages/{page}/history', 'pageHistory')->withTrashed();
    Route::get('/projects/{project}/activity', 'activity');
    Route::get('/trash', 'trash');
    Route::post('/trash/{type}/{id}/restore', 'restoreFromTrash')->whereNumber('id');
});
