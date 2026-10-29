<?php

// Module Lập kế hoạch (UC22–UC24). Phụ trách: Khang.
// Đường dẫn của module (bảng 2.5, chương 2):
//   GET          /schedule?view=day|week|month&date=
//   GET          /time-blocks?from=&to=
//   POST, PATCH, DELETE  /time-blocks, /time-blocks/{block}

use Illuminate\Support\Facades\Route;

Route::middleware('auth')->group(function () {
    // ponytail: khung rỗng để đăng nhập có chỗ về (UC02); module planner thay bằng PlannerController
    Route::view('/schedule', 'planner.schedule')->name('schedule');
});
