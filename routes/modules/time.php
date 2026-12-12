<?php

// Ghi giờ và chi phí (docs/agent/nghiep-vu/07-thoi-gian-chi-phi.md):
//   GET, POST     /tasks/{task}/time
//   PATCH, DELETE /time/{entry}
//   GET           /projects/{project}/time?period=all|week|month, /time/daily (Dashboard); POST /projects/{project}/time: General work on project
//   POST          /tasks/{task}/timer (bắt đầu); GET, DELETE /timer?task= (đồng hồ đang chạy của mình; dừng và lưu)
//   GET, PUT      /projects/{project}/budget?period= (chỉ Chủ dự án)
//   GET           /timesheets?week=&user= (trang); GET, POST, DELETE /timesheets/{week}?user= (xem, nộp, thu hồi; ?project=: tab Timesheets của dự án)
//   GET, POST     /timesheets/{week}/review (Time review: thẻ từng người ở dự án mình làm chủ; duyệt, từ chối, thu hồi, nộp hộ)
//   POST, DELETE  /timesheets/{week}/rows (Add project, Add task, Remove from timesheet); POST /timesheets/{week}/copy|clear
//   PUT           /timesheets/settings (Prepopulate); GET /timesheets/export?scope=mine|reviews&from=&to= (CSV)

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
    Route::post('/projects/{project}/time', [TimeEntryController::class, 'storeGeneral']);
    Route::get('/projects/{project}/budget', [BudgetController::class, 'show']);
    Route::put('/projects/{project}/budget', [BudgetController::class, 'update']);
    Route::get('/time/daily', [TimeEntryController::class, 'daily']);
    Route::patch('/time/{entry}', [TimeEntryController::class, 'update']);
    Route::delete('/time/{entry}', [TimeEntryController::class, 'destroy']);
    Route::get('/timesheets', [TimesheetController::class, 'index'])->name('timesheets');
    Route::get('/timesheets/export', [TimesheetController::class, 'export']);
    Route::put('/timesheets/settings', [TimesheetController::class, 'settings']);
    Route::get('/timesheets/{week}', [TimesheetController::class, 'show']);
    Route::post('/timesheets/{week}/review', [TimesheetController::class, 'decide']);
    Route::match(['post', 'delete'], '/timesheets/{week}/rows', [TimesheetController::class, 'rows']);
    Route::post('/timesheets/{week}/{action}', [TimesheetController::class, 'bulk'])->whereIn('action', ['copy', 'clear']);
    Route::get('/timesheets/{week}/review', [TimesheetController::class, 'review']);
    Route::post('/timesheets/{week}', [TimesheetController::class, 'submit']);
    Route::delete('/timesheets/{week}', [TimesheetController::class, 'recall']);
});
