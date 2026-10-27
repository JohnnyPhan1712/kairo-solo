<?php

// Module Tài liệu (UC20–UC21). Phụ trách: Thế Anh.
// Đường dẫn của module (bảng 2.5, chương 2):
//   POST, DELETE /tasks/{task}/attachments
//   GET, POST    /documents?project={project}
//   PATCH, DELETE  /attachments/{attachment}
//   POST         /pages
//   GET, PATCH, DELETE  /pages/{page}
//   POST         /pages/{page}/attachments

use Illuminate\Support\Facades\Route;

Route::middleware('auth')->group(function () {
    //
});
