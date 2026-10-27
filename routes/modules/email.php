<?php

// Module Email-to-task, xuất lịch (UC28–UC30). Phụ trách: Phát.
// Đường dẫn của module (bảng 2.5, chương 2):
//   GET, POST    /settings/inbox-address
//   GET, POST    /settings/calendar-export
//   Ngoài nhóm auth (xem cuối file):
//   POST         /webhooks/inbound-email   (xác thực chữ ký, bỏ CSRF trong bootstrap/app.php)
//   GET          /calendar/{token}.ics     (xác thực bằng token)

use Illuminate\Support\Facades\Route;

Route::middleware('auth')->group(function () {
    //
});

// Webhook email và link .ics không dùng session: đặt route ở đây, ngoài nhóm auth.
