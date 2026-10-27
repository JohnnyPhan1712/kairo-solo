<?php

// Module Tổ chức việc (UC11–UC14). Phụ trách: Chiến.
// Đường dẫn của module (bảng 2.5, chương 2):
//   GET          /my-tasks?view={view}
//   POST, PATCH, DELETE  /views, /views/{view}
//   POST, PATCH, DELETE  /fields, /fields/{field}

use Illuminate\Support\Facades\Route;

Route::middleware('auth')->group(function () {
    //
});
