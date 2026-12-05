<?php

use App\Http\Controllers\DocumentController;
use App\Http\Controllers\McpUploadController;
use Illuminate\Support\Facades\Route;

// Module Tài liệu và Page (UC10.01, UC10.02; BR10.01, BR10.02) — Phụ trách: Ân

Route::middleware('auth')->group(function () {
    Route::get('/documents', [DocumentController::class, 'index']);
    Route::post('/documents', [DocumentController::class, 'store']);

    Route::post('/tasks/{task}/attachments', [DocumentController::class, 'storeForTask']);
    Route::delete('/tasks/{task}/attachments/{attachment}', [DocumentController::class, 'destroyForTask']);
    Route::post('/pages/{page}/attachments', [DocumentController::class, 'storeForPage']);

    Route::get('/attachments/{attachment}', [DocumentController::class, 'showAttachment'])->name('attachments.show');
    Route::patch('/attachments/{attachment}', [DocumentController::class, 'updateAttachment']);
    Route::delete('/attachments/{attachment}', [DocumentController::class, 'destroyAttachment']);
    Route::post('/attachments/{attachment}/move', [DocumentController::class, 'moveAttachment']); // 2026-11-21: Move to…

    Route::post('/doc-categories', [DocumentController::class, 'addCategory']); // Đợt 19: thêm một option Category của My tasks hoặc dự án (rà soát L3)
    Route::put('/doc-categories', [DocumentController::class, 'saveCategories']); // 2026-11-19: Edit field của cột Category

    Route::post('/pages', [DocumentController::class, 'storePage']);
    Route::get('/pages/{page}', [DocumentController::class, 'showPage']);
    Route::get('/pages/{page}/view', [DocumentController::class, 'viewPage']); // Page đã gắn, chỉ đọc khi được chia sẻ (Đợt 14)
    Route::patch('/pages/{page}', [DocumentController::class, 'updatePage']);
    Route::delete('/pages/{page}', [DocumentController::class, 'destroyPage']);
    Route::post('/pages/{page}/duplicate', [DocumentController::class, 'duplicatePage']); // Đợt 23
    Route::post('/pages/{page}/move', [DocumentController::class, 'movePage']); // 2026-11-21: Move to…
    Route::post('/pages/{page}/editing', [DocumentController::class, 'editingPage']);
});

// 2026-12-01: link tải tệp của tool MCP `create_upload_link` (agent chạy curl, không phiên): gỡ nhóm web như webhook email;
// link ký + mã dùng một lần là chìa khóa (McpUploadController)
Route::post('/mcp-uploads/{token}', McpUploadController::class)->name('mcp.upload')
    ->where('token', '[A-Za-z0-9]{40}')->withoutMiddleware('web')->middleware('throttle:mcp-upload');
