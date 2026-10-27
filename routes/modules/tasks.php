<?php

// Module Việc và Inbox (UC04–UC10). Phụ trách: Quân.
// Đường dẫn của module (bảng 2.5, chương 2):
//   GET          /inbox?source=&sort=
//   GET, POST    /tasks
//   GET, PATCH, DELETE  /tasks/{task}
//   PATCH        /tasks/{task}/status
//   POST, DELETE /tasks/{task}/dependencies, /tasks/{task}/dependencies/{blocker}

use Illuminate\Support\Facades\Route;

Route::middleware('auth')->group(function () {
    //
});
