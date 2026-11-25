<?php

use App\Models\CalendarSource;
use App\Models\Meeting;
use App\Services\AuditService;
use App\Services\IcsSyncService;
use App\Services\MeetingRecordingService;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

// BR41: xóa hẳn mục quá 30 ngày trong Trash, mỗi ngày một lần
Artisan::command('trash:purge', function (AuditService $audit) {
    $this->info('Purged '.$audit->purgeTrash().' items.');
})->purpose('Permanently delete items in Trash older than 30 days');

Schedule::command('trash:purge')->daily();

// UC29: mỗi 5 phút đồng bộ các nguồn còn hoạt động (chủ nguồn không bị khóa) đã tới lượt theo sync_minutes (rà soát N2)
// ponytail: chạy tuần tự trong lệnh, chưa qua hàng đợi; tách thành job khi nhiều người dùng
Artisan::command('calendars:sync', function (IcsSyncService $ics) {
    $sources = CalendarSource::whereHas('user', fn ($q) => $q->where('is_locked', false))->get()->filter->isDue();
    $this->info('Synced '.$sources->filter(fn ($s) => $ics->sync($s))->count().' of '.$sources->count().' calendars.');
})->purpose('Sync every calendar source from its .ics link');

Schedule::command('calendars:sync')->everyFiveMinutes()->withoutOverlapping();

// UC35: kiểm tra mỗi phút; chỉ gửi trong giờ làm việc từng người (BR37)
Schedule::command('notifications:send')->everyMinute()->withoutOverlapping();

// 2026-11-26, Meeting bước 5: bản chép lời Meet mới của người đã kết nối Google thành meeting + biên bản
Schedule::command('meet:import')->everyTenMinutes()->withoutOverlapping();

// Meeting bước 8 (Q14): bản ghi bỏ dở (10 phút không có đoạn mới, trình duyệt đã đóng) tự kết thúc và viết biên bản;
// chưa ghi được đoạn nào sau 1 giờ thì xóa
Artisan::command('meetings:close-stale', function (MeetingRecordingService $rec) {
    $stale = Meeting::where('status', 'recording')->where(fn ($q) => $q->where('last_chunk_at', '<', now()->subMinutes(10))
        ->orWhere(fn ($q) => $q->whereNull('last_chunk_at')->where('created_at', '<', now()->subHour())))->get();
    $stale->each(fn (Meeting $m) => $rec->finish($m));
    // job chết giữa chừng (worker khởi động lại, hết giờ): không để meeting kẹt ở processing, cho bấm Try again
    $stuck = Meeting::where('status', 'processing')->where('updated_at', '<', now()->subMinutes(30))
        ->update(['status' => 'failed', 'error' => 'Writing the minutes took too long. Try again.']);
    $this->info('Closed '.$stale->count().' stale recording(s).'.($stuck ? " Marked $stuck stuck meeting(s) as failed." : ''));
})->purpose('Finish browser recordings that stopped sending audio');

Schedule::command('meetings:close-stale')->everyFiveMinutes()->withoutOverlapping();
