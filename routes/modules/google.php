<?php

// 2026-11-26, Meeting bước 4: kết nối Google Meet (OAuth). Redirect URI khai ở Google Cloud: APP_URL/google/callback.
//   GET     /google/connect    chuyển sang màn cho phép của Google
//   GET     /google/callback   Google trả về mã cấp quyền
//   DELETE  /google            ngắt kết nối (thu hồi token)

use App\Http\Controllers\GoogleController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->group(function () {
    Route::get('/google/connect', [GoogleController::class, 'connect'])->middleware('throttle:10,1');
    Route::get('/google/callback', [GoogleController::class, 'callback'])->middleware('throttle:10,1');
    Route::delete('/google', [GoogleController::class, 'disconnect'])->name('google.disconnect');
});
