<?php

// Module Dự án, bình luận, Messages (UC04.01–UC04.03, UC04.07–UC04.08). Phụ trách: Chiến.
// Đường dẫn của module (bảng 2.16, chương 2):
//   GET, POST    /projects; GET /projects/new (Template gallery, BR04.14)
//   GET, PATCH, DELETE  /projects/{project}?view={view}
//   PATCH        /projects/{project}/star
//   GET, POST    /tasks/{task}/comments; PATCH, DELETE /comments/{comment} (UC04.07)
//   GET, POST    /projects/{project}/messages; DELETE /messages/{message}; POST /messages/{message}/comments (UC04.08)
//   POST         /projects/{project}/import, /projects/{project}/import/confirm (UC04.09)
//   DELETE       /status-updates/{update}; PATCH /projects/{project}/description (BR04.07)
//   POST         /projects/{project}/status-drafts, /status-updates/{update}/draft; GET, PATCH, DELETE /status-drafts/{draft};
//                POST /status-drafts/{draft}/post; POST, PUT, DELETE /status-drafts/{draft}/highlights[/{key}]; PATCH /projects/{project}/status-reminder (BR04.08)
//   POST         /projects/{project}/template; DELETE /project-templates/{template} (mẫu dự án tự lưu, 2026-11-05)

use App\Http\Controllers\CommentController;
use App\Http\Controllers\InvitationController;
use App\Http\Controllers\MessageController;
use App\Http\Controllers\ProjectController;
use App\Http\Controllers\ProjectMemberController;
use App\Http\Controllers\StatusDraftController;
use App\Http\Controllers\StatusUpdateController;
use App\Http\Controllers\TemplateController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->group(function () {
    Route::get('/projects', [ProjectController::class, 'index'])->name('projects.index');
    Route::post('/projects', [ProjectController::class, 'store']);
    Route::get('/projects/new', [ProjectController::class, 'create'])->name('projects.create');
    Route::get('/projects/{project}', [ProjectController::class, 'show'])->name('projects.show');
    Route::patch('/projects/{project}', [ProjectController::class, 'update']);
    Route::delete('/projects/{project}', [ProjectController::class, 'destroy']);
    Route::patch('/projects/{project}/star', [ProjectController::class, 'star']);
    // BR04.07: cập nhật trạng thái, mô tả dự án (Overview)
    Route::delete('/status-updates/{update}', [StatusUpdateController::class, 'destroy'])->middleware('throttle:30,1,status-edit');
    // BR04.08: trang soạn bài, bản nháp
    Route::post('/projects/{project}/status-drafts', [StatusDraftController::class, 'store'])->middleware('throttle:20,1,status-drafts');
    Route::patch('/projects/{project}/status-reminder', [StatusDraftController::class, 'reminder'])->middleware('throttle:30,1,status-edit');
    Route::post('/status-updates/{update}/draft', [StatusDraftController::class, 'revise'])->middleware('throttle:30,1,status-edit');
    Route::get('/status-drafts/{draft}', [StatusDraftController::class, 'show'])->name('status-drafts.show');
    Route::middleware('throttle:120,1,status-draft')->group(function () { // tự lưu khi gõ
        Route::patch('/status-drafts/{draft}', [StatusDraftController::class, 'update']);
        Route::delete('/status-drafts/{draft}', [StatusDraftController::class, 'destroy']);
        Route::post('/status-drafts/{draft}/highlights', [StatusDraftController::class, 'addHighlight']);
        Route::put('/status-drafts/{draft}/highlights/{key}', [StatusDraftController::class, 'refreshHighlight']);
        Route::delete('/status-drafts/{draft}/highlights/{key}', [StatusDraftController::class, 'removeHighlight']);
    });
    Route::post('/status-drafts/{draft}/post', [StatusDraftController::class, 'publish'])->middleware('throttle:6,1,status-updates'); // mỗi bài báo Inbox mọi thành viên
    Route::patch('/projects/{project}/description', [StatusUpdateController::class, 'description'])->middleware('throttle:60,1,description');
    Route::get('/projects/{project}/workload', [ProjectController::class, 'workload'])->middleware('throttle:60,1,workload'); // BR04.11
    Route::get('/projects/{project}/baseline', [ProjectController::class, 'baseline'])->middleware('throttle:30,1,baseline'); // G4: Baseline của Gantt (rà soát: đọc nhật ký nặng)
    Route::get('/projects/{project}/contribution/export', [ProjectController::class, 'exportContribution'])->name('projects.contribution.export');
    Route::post('/projects/{project}/import', [ProjectController::class, 'import']);
    Route::post('/projects/{project}/import/confirm', [ProjectController::class, 'confirmImport']);
    Route::post('/projects/{project}/template', [TemplateController::class, 'saveProject']);
    Route::delete('/project-templates/{template}', [TemplateController::class, 'destroyProject']);

    // Hộp Share (UC04.03)
    Route::get('/projects/{project}/members', [ProjectMemberController::class, 'index']);
    Route::patch('/projects/{project}/members/{user}', [ProjectMemberController::class, 'update']);
    Route::delete('/projects/{project}/members/{user}', [ProjectMemberController::class, 'destroy']);
    Route::put('/projects/{project}/owner', [ProjectMemberController::class, 'transfer']); // UC04.06
    Route::delete('/projects/{project}/membership', [ProjectMemberController::class, 'leave']); // 2026-11-21: Leave project
    // Rà soát S2: mỗi người 10 lần mời qua email mỗi phút (tiền tố riêng để không đếm chung với throttle của route khác)
    Route::post('/projects/{project}/invitations', [ProjectMemberController::class, 'store'])->middleware('throttle:10,1,invitations');
    Route::delete('/projects/{project}/invitations/{invitation}', [ProjectMemberController::class, 'revoke']);
    Route::post('/projects/{project}/invite-link', [ProjectMemberController::class, 'link']);

    Route::post('/invitations/{token}', [InvitationController::class, 'join']);

    // Bình luận của việc (UC04.07)
    Route::get('/tasks/{task}/comments', [CommentController::class, 'index']);
    Route::post('/tasks/{task}/comments', [CommentController::class, 'store']);
    Route::patch('/comments/{comment}', [CommentController::class, 'update']);
    Route::delete('/comments/{comment}', [CommentController::class, 'destroy']);

    // Tab Messages (UC04.08)
    Route::get('/projects/{project}/messages', [MessageController::class, 'index']);
    Route::post('/projects/{project}/messages', [MessageController::class, 'store']);
    Route::delete('/messages/{message}', [MessageController::class, 'destroy']);
    Route::post('/messages/{message}/comments', [CommentController::class, 'reply']);
    // Đợt 24: bình luận gắn chữ của page dự án
    Route::get('/pages/{page}/comments', [CommentController::class, 'pageIndex']);
    Route::post('/pages/{page}/comments', [CommentController::class, 'pageStore']);
    Route::post('/pages/{page}/threads/{thread}/resolve', [CommentController::class, 'pageResolve']);
});

// UC04.04: khách mở được trang lời mời (Join thì cần đăng nhập)
Route::get('/invitations/{token}', [InvitationController::class, 'show'])->name('invitations.show');
