<?php

use App\Http\Controllers\Auth\AuthenticatedSessionController;
use App\Http\Controllers\Auth\FirstPasswordController;
use App\Http\Controllers\Auth\NewPasswordController;
use App\Http\Controllers\Auth\PasswordResetLinkController;
use App\Http\Controllers\Auth\RegisteredUserController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::get('register', [RegisteredUserController::class, 'create'])
        ->name('register');

    Route::post('register', [RegisteredUserController::class, 'store']);

    Route::get('login', [AuthenticatedSessionController::class, 'create'])
        ->name('login');

    Route::post('login', [AuthenticatedSessionController::class, 'store']);

    // Đợt 26: bước email của Log in / Sign up (như Atlassian); giới hạn số lần để khó dò hàng loạt email.
    // register và login/check trả 404 khi tắt đăng ký (config app.registration, S3)
    Route::post('login/check', [AuthenticatedSessionController::class, 'check'])
        ->middleware('throttle:20,1')->name('login.check');

    Route::get('forgot-password', [PasswordResetLinkController::class, 'create'])
        ->name('password.request');

    Route::post('forgot-password', [PasswordResetLinkController::class, 'store'])
        ->name('password.email');

    Route::get('reset-password/{token}', [NewPasswordController::class, 'create'])
        ->name('password.reset');

    Route::post('reset-password', [NewPasswordController::class, 'store'])
        ->name('password.store');
});

// Rà soát S3, Đợt 7: không xác minh email, không hỏi lại mật khẩu; route Breeze tương ứng đã xóa
Route::middleware('auth')->group(function () {
    Route::post('logout', [AuthenticatedSessionController::class, 'destroy'])
        ->name('logout');

    // 2026-11-21: tài khoản do quản trị viên cấp đặt mật khẩu riêng ở lần đăng nhập đầu (EnsurePasswordChanged)
    Route::get('first-password', [FirstPasswordController::class, 'create'])->name('password.first');
    Route::post('first-password', [FirstPasswordController::class, 'store'])->name('password.first.store');
});
