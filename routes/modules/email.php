<?php

// Module Email-to-task, xuất lịch (UC28–UC30). Phụ trách: Phát.
// Đường dẫn của module (bảng 2.5, chương 2):
//   GET, POST    /settings/inbox-address   (chưa làm: cùng UC28)
//   GET, POST    /settings/calendar-export
//   Ngoài nhóm auth (xem cuối file):
//   POST         /webhooks/inbound-email   (xác thực chữ ký, bỏ CSRF trong bootstrap/app.php)
//   GET          /calendar/{token}.ics     (xác thực bằng token)

use App\Http\Controllers\CalendarExportController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->group(function () {
    Route::get('/settings/calendar-export', [CalendarExportController::class, 'show'])->name('calendar-export');
    Route::post('/settings/calendar-export', [CalendarExportController::class, 'regenerate']);
});

// Webhook email và link .ics không dùng session: đặt route ở đây, ngoài nhóm auth.
// UC30, NFR12: ứng dụng lịch ngoài tải định kỳ; không mở session, không đặt cookie
Route::get('/calendar/{token}.ics', [CalendarExportController::class, 'feed'])->where('token', '[0-9a-f]{40}')->name('calendar.export')
    ->withoutMiddleware('web');
