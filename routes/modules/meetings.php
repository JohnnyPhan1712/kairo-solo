<?php

// 2026-11-26, Meeting (docs/agent/nghiep-vu/11-cuoc-hop.md):
//   GET           /meetings             trang Meetings (Upcoming, Past meetings)
//   POST          /meetings/record      { calendar_event_id? }: bắt đầu tự ghi âm (bước 7)
//   POST          /meetings/{meeting}/parts    Ghi tiếp (phần ghi mới)
//   POST          /meetings/{meeting}/chunks   { part, seq, chunk }: một đoạn 30 giây
//   POST          /meetings/{meeting}/finish   kết thúc ghi, chép lời + viết biên bản
//   GET           /meetings/{meeting}   trang một meeting
//   PATCH         /meetings/{meeting}   { project_id }: gắn dự án hoặc về cá nhân
//   POST          /meetings/{meeting}/regenerate   viết lại biên bản từ bản chép lời
//   POST          /meetings/{meeting}/suggestions   { items: [{ id, title, assignee, due }] }: Add / Add all thành việc
//   DELETE        /meetings/{meeting}/suggestions/{id}   Dismiss
//   DELETE        /meetings/{meeting}
//   POST          /meetings/schedule    { project_id, title, date, start, end, guests[], meet, agenda }: lên lịch họp cho dự án (BR11.11)
//   POST          /meetings/upcoming    { calendar_event_id, project_id }: Add to project (Upcoming của My tasks)
//   PATCH         /meetings/upcoming/{projectMeeting}   Edit (người lên lịch): như /meetings/schedule, không project_id
//   POST          /meetings/upcoming/{projectMeeting}/cancel   Cancel meeting (người lên lịch): xóa sự kiện Google
//   DELETE        /meetings/upcoming/{projectMeeting}   bỏ khỏi Upcoming của dự án (sự kiện Google giữ nguyên)

use App\Http\Controllers\MeetingController;
use App\Http\Controllers\MeetingRecordingController;
use App\Http\Controllers\MeetingScheduleController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->group(function () {
    Route::get('/meetings', [MeetingController::class, 'index'])->name('meetings');
    Route::post('/meetings/schedule', [MeetingScheduleController::class, 'store'])->middleware('throttle:20,1');
    Route::post('/meetings/upcoming', [MeetingScheduleController::class, 'attach'])->middleware('throttle:60,1');
    Route::patch('/meetings/upcoming/{projectMeeting}', [MeetingScheduleController::class, 'update'])->middleware('throttle:20,1');
    Route::post('/meetings/upcoming/{projectMeeting}/cancel', [MeetingScheduleController::class, 'cancel'])->middleware('throttle:20,1');
    Route::delete('/meetings/upcoming/{projectMeeting}', [MeetingScheduleController::class, 'destroy'])->middleware('throttle:60,1');
    Route::post('/meetings/record', [MeetingRecordingController::class, 'store'])->middleware('throttle:20,1');
    Route::post('/meetings/{meeting}/parts', [MeetingRecordingController::class, 'part'])->middleware('throttle:20,1');
    Route::post('/meetings/{meeting}/chunks', [MeetingRecordingController::class, 'chunk'])->middleware('throttle:60,1');
    Route::post('/meetings/{meeting}/finish', [MeetingRecordingController::class, 'finish']);
    Route::get('/meetings/{meeting}', [MeetingController::class, 'show'])->name('meetings.show');
    Route::patch('/meetings/{meeting}', [MeetingController::class, 'update']);
    Route::post('/meetings/{meeting}/regenerate', [MeetingController::class, 'regenerate'])->middleware('throttle:10,1');
    Route::post('/meetings/{meeting}/suggestions', [MeetingController::class, 'addSuggestions']);
    Route::delete('/meetings/{meeting}/suggestions/{suggestion}', [MeetingController::class, 'dismissSuggestion']);
    Route::delete('/meetings/{meeting}', [MeetingController::class, 'destroy']);
});
