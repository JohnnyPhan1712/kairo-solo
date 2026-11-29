<?php

// Ghi giờ và chi phí (docs/nghiep-vu/chi-phi.md):
//   GET, POST     /tasks/{task}/time
//   PATCH, DELETE /time/{entry}
//   GET           /projects/{project}/time?period=all|week|month, /time/daily (Dashboard)
//   POST          /tasks/{task}/timer (bắt đầu); GET, DELETE /timer?task= (đồng hồ đang chạy của mình; dừng và lưu)
//   GET, PUT      /projects/{project}/budget?period= (chỉ Chủ dự án)
//   GET           /timesheets?week=&user= (trang); GET, POST, DELETE /timesheets/{week}?user= (xem, nộp, thu hồi; ?project=: tab Timesheets của dự án)
//   GET           /timesheets/{week}/review (Time review: thẻ từng người ở dự án mình làm chủ)

use App\Http\Controllers\BudgetController;
use App\Http\Controllers\TimeEntryController;
use App\Http\Controllers\TimerController;
use App\Http\Controllers\TimesheetController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->group(function () {
    Route::get('/tasks/{task}/time', [TimeEntryController::class, 'index']);
    Route::post('/tasks/{task}/time', [TimeEntryController::class, 'store']);
    Route::post('/tasks/{task}/timer', [TimerController::class, 'start']);
    Route::get('/timer', [TimerController::class, 'show']);
    Route::delete('/timer', [TimerController::class, 'stop']);
    Route::get('/projects/{project}/time', [TimeEntryController::class, 'summary']);
    Route::get('/projects/{project}/budget', [BudgetController::class, 'show']);
    Route::put('/projects/{project}/budget', [BudgetController::class, 'update']);
    Route::get('/time/daily', [TimeEntryController::class, 'daily']);
    Route::patch('/time/{entry}', [TimeEntryController::class, 'update']);
    Route::delete('/time/{entry}', [TimeEntryController::class, 'destroy']);
    Route::get('/timesheets', [TimesheetController::class, 'index'])->name('timesheets');
    Route::get('/timesheets/{week}', [TimesheetController::class, 'show']);
    Route::get('/timesheets/{week}/review', [TimesheetController::class, 'review']);
    Route::post('/timesheets/{week}', [TimesheetController::class, 'submit']);
    Route::delete('/timesheets/{week}', [TimesheetController::class, 'recall']);
});
