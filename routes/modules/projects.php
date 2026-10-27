<?php

// Module Dự án, bình luận, Messages (UC15–UC19). Phụ trách: Chiến.
// Đường dẫn của module (bảng 2.5, chương 2):
//   GET, POST    /projects
//   GET, PATCH, DELETE  /projects/{project}?view={view}
//   POST, PATCH, DELETE  /projects/{project}/members
//   PATCH        /projects/{project}/star
//   GET, POST    /tasks/{task}/comments
//   PATCH, DELETE  /comments/{comment}
//   GET, POST    /projects/{project}/messages
//   POST         /messages/{message}/comments
//   PATCH, DELETE  /messages/{message}

use Illuminate\Support\Facades\Route;

Route::middleware('auth')->group(function () {
    //
});
