<?php

// Module Lập kế hoạch (UC25–UC27). Phụ trách: Khang.
// Đường dẫn của module (bảng 2.16, chương 2):
//   GET          /planner
//   GET          /schedule?view=day|week|month&date=&embed=
//   GET          /time-blocks?from=&to=
//   POST, PATCH, DELETE  /time-blocks, /time-blocks/{block}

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
