<?php

// 2026-11-26, Meeting (docs/plans/2026-11-25-meeting.md):
//   GET           /meetings             trang Meetings (Upcoming, Past meetings)
//   GET           /meetings/{meeting}   trang một meeting
//   PATCH         /meetings/{meeting}   { project_id }: gắn dự án hoặc về cá nhân
//   POST          /meetings/{meeting}/regenerate   viết lại biên bản từ bản chép lời
//   POST          /meetings/{meeting}/suggestions   { items: [{ id, title, assignee, due }] }: Add / Add all thành việc
//   DELETE        /meetings/{meeting}/suggestions/{id}   Dismiss
//   DELETE        /meetings/{meeting}

use App\Http\Controllers\MeetingController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->group(function () {
    Route::get('/meetings', [MeetingController::class, 'index'])->name('meetings');
    Route::get('/meetings/{meeting}', [MeetingController::class, 'show'])->name('meetings.show');
    Route::patch('/meetings/{meeting}', [MeetingController::class, 'update']);
    Route::post('/meetings/{meeting}/regenerate', [MeetingController::class, 'regenerate'])->middleware('throttle:10,1');
    Route::post('/meetings/{meeting}/suggestions', [MeetingController::class, 'addSuggestions']);
    Route::delete('/meetings/{meeting}/suggestions/{suggestion}', [MeetingController::class, 'dismissSuggestion']);
    Route::delete('/meetings/{meeting}', [MeetingController::class, 'destroy']);
});
