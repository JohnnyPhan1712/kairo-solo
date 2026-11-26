<?php

// Module Email-to-task (UC31). Phụ trách: Phát. Xuất lịch .ics (UC32, UC33) bỏ 2026-11-27: Kairo ghi thẳng lên Google Calendar.
// Đường dẫn của module (bảng 2.16, chương 2):
//   GET, POST    /settings/inbox-address
//   Ngoài nhóm web (xem cuối file):
//   POST         /webhooks/inbound-email   (xác thực chữ ký Mailgun)

use App\Http\Controllers\InboundEmailController;
use App\Http\Controllers\InboxAddressController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->group(function () {
    Route::get('/settings/inbox-address', [InboxAddressController::class, 'show'])->name('inbox-address')->middleware('settings:email');
    Route::post('/settings/inbox-address', [InboxAddressController::class, 'regenerate']);
});

// Webhook email không dùng session: gỡ cả nhóm web (session, cookie, CSRF, kiểm tra tài khoản khóa).
// UC31, NFR05: tự xác thực chữ ký, timestamp, token dùng một lần trong controller
Route::post('/webhooks/inbound-email', [InboundEmailController::class, 'receive'])->name('webhooks.inbound-email')
    ->withoutMiddleware('web');
