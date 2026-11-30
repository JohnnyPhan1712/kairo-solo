<?php

// Module Nguồn lịch .ics (UC09.01–UC09.03). Phụ trách: Khang.
// Đường dẫn của module (bảng 2.16, chương 2):
//   GET, POST    /calendar-sources
//   GET          /calendar-sources/google   (lịch Google để chọn, 2026-11-27)
//   PATCH, DELETE  /calendar-sources/{source}
//   POST         /calendar-sources/{source}/sync
//   POST         /calendar-sources/{source}/google   (link iCal Google sang Calendar API, 2026-11-27)
//   POST         /calendar-events/{event}/convert
//   PATCH        /calendar-events/{event}   (hidden: ẩn, bỏ ẩn)

use App\Http\Controllers\CalendarEventController;
use App\Http\Controllers\CalendarSourceController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->group(function () {
    Route::get('/calendar-sources', [CalendarSourceController::class, 'index'])->name('calendar-sources')->middleware('settings:integrations');
    Route::get('/calendar-sources/google', [CalendarSourceController::class, 'google'])->middleware('throttle:20,1');
    Route::post('/calendar-sources', [CalendarSourceController::class, 'store'])->middleware('throttle:20,1'); // gọi máy chủ ngoài
    Route::patch('/calendar-sources/{source}', [CalendarSourceController::class, 'update']);
    Route::delete('/calendar-sources/{source}', [CalendarSourceController::class, 'destroy']);
    Route::post('/calendar-sources/{source}/google', [CalendarSourceController::class, 'switchToGoogle'])->middleware('throttle:10,1');
    Route::post('/calendar-sources/{source}/sync', [CalendarSourceController::class, 'sync'])->middleware('throttle:10,1');
    Route::post('/calendar-events/{event}/convert', [CalendarEventController::class, 'convert']);
    Route::patch('/calendar-events/{event}', [CalendarEventController::class, 'update']);
});
