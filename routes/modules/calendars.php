<?php

// Module Nguồn lịch .ics (UC25–UC27). Phụ trách: Khang.
// Đường dẫn của module (bảng 2.5, chương 2):
//   GET, POST    /calendar-sources
//   PATCH, DELETE  /calendar-sources/{source}
//   POST         /calendar-sources/{source}/sync
//   POST         /calendar-events/{event}/convert

use Illuminate\Support\Facades\Route;

Route::middleware('auth')->group(function () {
    //
});
