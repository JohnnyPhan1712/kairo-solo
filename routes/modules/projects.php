<?php

// Module Dự án, bình luận, Messages (UC16–UC20). Phụ trách: Chiến.
// Đường dẫn của module (bảng 2.16, chương 2):
//   GET, POST    /projects
//   GET, PATCH, DELETE  /projects/{project}?view={view}
//   PATCH        /projects/{project}/star
//   GET, POST    /tasks/{task}/comments; PATCH, DELETE /comments/{comment} (UC19)
//   GET, POST    /projects/{project}/messages; DELETE /messages/{message}; POST /messages/{message}/comments (UC20)
//   POST         /projects/{project}/import, /projects/{project}/import/confirm (UC21)
//   POST         /projects/{project}/status-updates; PATCH, DELETE /status-updates/{update}; PATCH /projects/{project}/description (BR110)
//   POST         /projects/{project}/template; DELETE /project-templates/{template} (mẫu dự án tự lưu, 2026-11-05)

use App\Http\Controllers\CommentController;
use App\Http\Controllers\InvitationController;
use App\Http\Controllers\MessageController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\ProjectMemberController;
use App\Http\Controllers\StatusUpdateController;
use App\Http\Controllers\TemplateController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->group(function () {
    Route::get('/projects', [ProjectController::class, 'index'])->name('projects.index');
    Route::post('/projects', [ProjectController::class, 'store']);
    Route::get('/projects/{project}', [ProjectController::class, 'show'])->name('projects.show');
    Route::patch('/projects/{project}', [ProjectController::class, 'update']);
    Route::delete('/projects/{project}', [ProjectController::class, 'destroy']);
    Route::patch('/projects/{project}/star', [ProjectController::class, 'star']);
    // BR110: cập nhật trạng thái, mô tả dự án (Overview)
    Route::post('/projects/{project}/status-updates', [StatusUpdateController::class, 'store'])->middleware('throttle:6,1,status-updates'); // mỗi bài báo Inbox mọi thành viên
    Route::patch('/status-updates/{update}', [StatusUpdateController::class, 'update'])->middleware('throttle:30,1,status-edit');
    Route::delete('/status-updates/{update}', [StatusUpdateController::class, 'destroy'])->middleware('throttle:30,1,status-edit');
    Route::patch('/projects/{project}/description', [StatusUpdateController::class, 'description'])->middleware('throttle:60,1,description');
    Route::get('/projects/{project}/workload', [ProjectController::class, 'workload'])->middleware('throttle:60,1,workload'); // BR113
    Route::get('/projects/{project}/baseline', [ProjectController::class, 'baseline'])->middleware('throttle:30,1,baseline'); // G4: Baseline của Gantt (rà soát: đọc nhật ký nặng)
    Route::get('/projects/{project}/contribution/export', [ProjectController::class, 'exportContribution'])->name('projects.contribution.export');
    Route::post('/projects/{project}/import', [ProjectController::class, 'import']);
    Route::post('/projects/{project}/import/confirm', [ProjectController::class, 'confirmImport']);
    Route::post('/projects/{project}/template', [TemplateController::class, 'saveProject']);
    Route::delete('/project-templates/{template}', [TemplateController::class, 'destroyProject']);

    // Hộp Share (UC17)
    Route::get('/projects/{project}/members', [ProjectMemberController::class, 'index']);
    Route::patch('/projects/{project}/members/{user}', [ProjectMemberController::class, 'update']);
    Route::delete('/projects/{project}/members/{user}', [ProjectMemberController::class, 'destroy']);
    Route::put('/projects/{project}/owner', [ProjectMemberController::class, 'transfer']); // UC72
    Route::delete('/projects/{project}/membership', [ProjectMemberController::class, 'leave']); // 2026-11-21: Leave project
    // Rà soát S2: mỗi người 10 lần mời qua email mỗi phút (tiền tố riêng để không đếm chung với throttle của route khác)
    Route::post('/projects/{project}/invitations', [ProjectMemberController::class, 'store'])->middleware('throttle:10,1,invitations');
    Route::delete('/projects/{project}/invitations/{invitation}', [ProjectMemberController::class, 'revoke']);
    Route::post('/projects/{project}/invite-link', [ProjectMemberController::class, 'link']);

    Route::post('/invitations/{token}', [InvitationController::class, 'join']);

    // Bình luận của việc (UC19)
    Route::get('/tasks/{task}/comments', [CommentController::class, 'index']);
    Route::post('/tasks/{task}/comments', [CommentController::class, 'store']);
    Route::patch('/comments/{comment}', [CommentController::class, 'update']);
    Route::delete('/comments/{comment}', [CommentController::class, 'destroy']);

    // Tab Messages (UC20)
    Route::get('/projects/{project}/messages', [MessageController::class, 'index']);
    Route::post('/projects/{project}/messages', [MessageController::class, 'store']);
    Route::delete('/messages/{message}', [MessageController::class, 'destroy']);
    Route::post('/messages/{message}/comments', [CommentController::class, 'reply']);
    // Đợt 24: bình luận gắn chữ của page dự án
    Route::get('/pages/{page}/comments', [CommentController::class, 'pageIndex']);
    Route::post('/pages/{page}/comments', [CommentController::class, 'pageStore']);
    Route::post('/pages/{page}/threads/{thread}/resolve', [CommentController::class, 'pageResolve']);
});

// UC22: khách mở được trang lời mời (Join thì cần đăng nhập)
Route::get('/invitations/{token}', [InvitationController::class, 'show'])->name('invitations.show');
