<?php

// Module Email-to-task, xuất lịch (UC31–UC33). Phụ trách: Phát.
// Đường dẫn của module (bảng 2.16, chương 2):
//   GET, POST    /settings/inbox-address
//   GET, POST    /settings/calendar-export
//   Ngoài nhóm web (xem cuối file):
//   POST         /webhooks/inbound-email   (xác thực chữ ký Mailgun)
//   GET          /calendar/{token}.ics     (xác thực bằng token)

use App\Http\Controllers\CalendarExportController;
use App\Http\Controllers\InboundEmailController;
use App\Http\Controllers\InboxAddressController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->group(function () {
    Route::get('/settings/inbox-address', [InboxAddressController::class, 'show'])->name('inbox-address')->middleware('settings:email');
    Route::post('/settings/inbox-address', [InboxAddressController::class, 'regenerate']);
    Route::get('/settings/calendar-export', [CalendarExportController::class, 'show'])->name('calendar-export')->middleware('settings:integrations');
    Route::post('/settings/calendar-export', [CalendarExportController::class, 'regenerate']);
});

// Webhook email và link .ics không dùng session: gỡ cả nhóm web (session, cookie, CSRF, kiểm tra tài khoản khóa).
// UC33, NFR12: ứng dụng lịch ngoài tải định kỳ; không mở session, không đặt cookie
Route::get('/calendar/{token}.ics', [CalendarExportController::class, 'feed'])->where('token', '[0-9a-f]{40}')->name('calendar.export')
    ->withoutMiddleware('web');
// UC31, NFR05: tự xác thực chữ ký, timestamp, token dùng một lần trong controller
Route::post('/webhooks/inbound-email', [InboundEmailController::class, 'receive'])->name('webhooks.inbound-email')
    ->withoutMiddleware('web');
