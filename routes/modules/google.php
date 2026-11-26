<?php

// 2026-11-26, Meeting bước 4: kết nối Google Meet (OAuth). Redirect URI khai ở Google Cloud: APP_URL/google/callback.
//   GET     /google/connect    chuyển sang màn cho phép của Google
//   GET     /google/callback   Google trả về mã cấp quyền
//   POST    /google/calendar-push  bật, tắt ghi Due + Planned có giờ lên lịch chính (2026-11-27)
//   DELETE  /google            ngắt kết nối (thu hồi token)

use App\Http\Controllers\GoogleController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->group(function () {
    Route::get('/google/connect', [GoogleController::class, 'connect'])->middleware('throttle:10,1');
    Route::get('/google/callback', [GoogleController::class, 'callback'])->middleware('throttle:10,1');
    Route::post('/google/calendar-push', [GoogleController::class, 'push'])->name('google.push')->middleware('throttle:10,1');
    Route::delete('/google', [GoogleController::class, 'disconnect'])->name('google.disconnect')->middleware('throttle:10,1');
});
