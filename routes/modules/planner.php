<?php

// Module Lập kế hoạch (UC06.01–UC06.03). Phụ trách: Khang.
// Đường dẫn của module (bảng 2.16, chương 2):
//   GET          /planner
//   GET          /schedule?view=day|week|month&date=&embed=
//   GET          /time-blocks?from=&to=
//   POST, PATCH, DELETE  /time-blocks, /time-blocks/{block}
//   POST         /settings/plan-calendar   (tạo, đổi link iCal)
//   GET          /ical/{user}/{token}.ics  (ngoài nhóm web, xác thực bằng token)

use App\Http\Controllers\PlanFeedController;
use App\Http\Controllers\PlannerController;
use App\Http\Controllers\TimeBlockController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->group(function () {
    Route::get('/planner', [PlannerController::class, 'planner'])->name('planner');
    Route::get('/schedule', [PlannerController::class, 'show'])->name('schedule');
    Route::get('/time-blocks', [TimeBlockController::class, 'index']);
    Route::post('/time-blocks', [TimeBlockController::class, 'store']);
    Route::patch('/time-blocks/{block}', [TimeBlockController::class, 'update']);
    Route::delete('/time-blocks/{block}', [TimeBlockController::class, 'destroy']);
});

// 2026-11-29, link iCal của lịch kế hoạch (BR13.09): Settings › Schedule tạo, đổi link; ứng dụng lịch ngoài tải .ics không qua
// nhóm web (không session, cookie, CSRF), xác thực bằng token trong link (NFR12)
Route::post('/settings/plan-calendar', [PlanFeedController::class, 'regenerate'])->name('plan-feed.regenerate')->middleware(['auth', 'throttle:10,1']);
Route::get('/ical/{user}/{token}.ics', [PlanFeedController::class, 'feed'])->whereNumber('user')->where('token', '[0-9a-f]{40}')->name('plan-feed')
    ->middleware('throttle:60,1')->withoutMiddleware('web');
