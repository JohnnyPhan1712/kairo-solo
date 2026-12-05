<?php

// Lịch sử và khôi phục (UC15.01–UC15.04). Bảng 2.16, chương 2.

use App\Http\Controllers\AuditController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->controller(AuditController::class)->group(function () {
    Route::post('/undo/{batch}', 'undo')->whereUuid('batch');
    Route::post('/audit-logs/{log}/restore', 'restore');
    // Mục trong Trash vẫn xem được History / Version History (BR15.07)
    Route::get('/tasks/{task}/history', 'taskHistory')->withTrashed();
    Route::get('/pages/{page}/versions', 'pageVersions')->withTrashed();
    Route::get('/pages/{page}/versions/{version}', 'pageVersion')->withTrashed();
    Route::post('/pages/{page}/versions/{version}/restore', 'restorePageVersion');
    Route::get('/projects/{project}/activity', 'activity');
    Route::get('/trash', 'trash');
    Route::post('/trash/{type}/{id}/restore', 'restoreFromTrash')->whereNumber('id');
});
