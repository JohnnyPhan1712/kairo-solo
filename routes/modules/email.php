<?php

// Module Email-to-task (UC09.08). Phụ trách: Phát. Xuất lịch .ics (UC09.09, UC09.07) bỏ 2026-11-27: Kairo ghi thẳng lên Google Calendar.
// Đường dẫn của module (bảng 2.16, chương 2):
//   GET, POST    /settings/inbox-address
//   Ngoài nhóm web (xem cuối file):
//   POST         /webhooks/inbound-email, /webhooks/inbound-email/mime   (xác thực chữ ký Mailgun)

use App\Http\Controllers\InboundEmailController;
use App\Http\Controllers\InboxAddressController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->group(function () {
    Route::get('/settings/inbox-address', [InboxAddressController::class, 'show'])->name('inbox-address')->middleware('settings:email');
    Route::post('/settings/inbox-address', [InboxAddressController::class, 'regenerate']);
});

// Webhook email không dùng session: gỡ cả nhóm web (session, cookie, CSRF, kiểm tra tài khoản khóa).
// UC09.08, NFR05: tự xác thực chữ ký, timestamp, token dùng một lần trong controller
Route::post('/webhooks/inbound-email', [InboundEmailController::class, 'receive'])->name('webhooks.inbound-email')
    ->withoutMiddleware('web');
// URL kết thúc bằng `mime`: Mailgun gửi thư gốc ở `body-mime` để Kairo tự kiểm DKIM (địa chỉ chung `x@`, BR09.11)
Route::post('/webhooks/inbound-email/mime', [InboundEmailController::class, 'receive'])->name('webhooks.inbound-email.mime')
    ->withoutMiddleware('web');
