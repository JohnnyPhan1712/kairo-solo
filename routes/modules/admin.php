<?php

// Module Quản trị (UC34–UC35). Phụ trách: Phát.
// Đường dẫn của module (bảng 2.5, chương 2):
//   GET, PATCH   /admin/users, /admin/users/{user}
//   GET          /admin/audit-logs
//   Thêm middleware EnsureUserIsAdmin vào nhóm khi Phát đã đăng ký nó trong bootstrap/app.php

use Illuminate\Support\Facades\Route;

Route::middleware('auth')->group(function () {
    //
});
