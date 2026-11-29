<?php

// Ghi giờ và chi phí (docs/nghiep-vu/chi-phi.md):
//   GET, POST     /tasks/{task}/time
//   PATCH, DELETE /time/{entry}
//   GET           /projects/{project}/time?period=all|week|month, /time/daily (Dashboard)
//   GET, PUT      /projects/{project}/budget?period= (chỉ Chủ dự án)

use App\Http\Controllers\BudgetController;
use App\Http\Controllers\TimeEntryController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->group(function () {
    Route::get('/tasks/{task}/time', [TimeEntryController::class, 'index']);
    Route::post('/tasks/{task}/time', [TimeEntryController::class, 'store']);
    Route::get('/projects/{project}/time', [TimeEntryController::class, 'summary']);
    Route::get('/projects/{project}/budget', [BudgetController::class, 'show']);
    Route::put('/projects/{project}/budget', [BudgetController::class, 'update']);
    Route::get('/time/daily', [TimeEntryController::class, 'daily']);
    Route::patch('/time/{entry}', [TimeEntryController::class, 'update']);
    Route::delete('/time/{entry}', [TimeEntryController::class, 'destroy']);
});
