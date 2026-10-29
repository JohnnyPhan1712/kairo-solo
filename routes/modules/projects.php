<?php

// Module Dự án, bình luận, Messages (UC15–UC19). Phụ trách: Chiến.
// Đường dẫn của module (bảng 2.16, chương 2):
//   GET, POST    /projects
//   GET, PATCH, DELETE  /projects/{project}?view={view}
//   PATCH        /projects/{project}/star
//   Còn làm: /projects/{project}/members, /invitations (UC16, UC39), bình luận (UC18), Messages (UC19)

use App\Http\Controllers\ProjectController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->group(function () {
    Route::get('/projects', [ProjectController::class, 'index'])->name('projects.index');
    Route::post('/projects', [ProjectController::class, 'store']);
    Route::get('/projects/{project}', [ProjectController::class, 'show'])->name('projects.show');
    Route::patch('/projects/{project}', [ProjectController::class, 'update']);
    Route::delete('/projects/{project}', [ProjectController::class, 'destroy']);
    Route::patch('/projects/{project}/star', [ProjectController::class, 'star']);
});
