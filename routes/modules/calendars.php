<?php

// Module Nguồn lịch .ics (UC28–UC30). Phụ trách: Khang.
// Đường dẫn của module (bảng 2.16, chương 2):
//   GET, POST    /calendar-sources
//   PATCH, DELETE  /calendar-sources/{source}
//   POST         /calendar-sources/{source}/sync
//   POST         /calendar-events/{event}/convert
//   PATCH        /calendar-events/{event}   (hidden: ẩn, bỏ ẩn)

use App\Http\Controllers\CalendarEventController;
use App\Http\Controllers\CalendarSourceController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->group(function () {
    Route::get('/calendar-sources', [CalendarSourceController::class, 'index'])->name('calendar-sources')->middleware('settings:integrations');
    Route::post('/calendar-sources', [CalendarSourceController::class, 'store']);
    Route::patch('/calendar-sources/{source}', [CalendarSourceController::class, 'update']);
    Route::delete('/calendar-sources/{source}', [CalendarSourceController::class, 'destroy']);
    Route::post('/calendar-sources/{source}/sync', [CalendarSourceController::class, 'sync'])->middleware('throttle:10,1');
    Route::post('/calendar-events/{event}/convert', [CalendarEventController::class, 'convert']);
    Route::patch('/calendar-events/{event}', [CalendarEventController::class, 'update']);
});
