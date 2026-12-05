<?php

use App\Models\CalendarSource;
use App\Models\GoogleConnection;
use App\Models\Meeting;
use App\Services\AuditService;
use App\Services\GoogleCalendarPushService;
use App\Services\IcsSyncService;
use App\Services\MeetingRecordingService;
use App\Services\MeetingScheduleService;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

// BR15.07: xóa hẳn mục quá 30 ngày trong Trash, mỗi ngày một lần
Artisan::command('trash:purge', function (AuditService $audit) {
    $this->info('Purged '.$audit->purgeTrash().' items.');
})->purpose('Permanently delete items in Trash older than 30 days');

Schedule::command('trash:purge')->daily();

// UC13.02: mỗi 5 phút đồng bộ các nguồn còn hoạt động (chủ nguồn không bị khóa) đã tới lượt theo sync_minutes (rà soát N2)
// ponytail: chạy tuần tự trong lệnh, chưa qua hàng đợi; tách thành job khi nhiều người dùng
Artisan::command('calendars:sync', function (IcsSyncService $ics) {
    $sources = CalendarSource::whereHas('user', fn ($q) => $q->where('is_locked', false))->get()->filter->isDue();
    $this->info('Synced '.$sources->filter(fn ($s) => $ics->sync($s))->count().' of '.$sources->count().' calendars.');
})->purpose('Sync every calendar source from its .ics link');

Schedule::command('calendars:sync')->everyFiveMinutes()->withoutOverlapping();

// 2026-11-27, Google Calendar chiều ra: đối soát mỗi giờ phòng job lỡ (worker dừng, Google tạm lỗi, sự kiện bị xóa tay ở Google)
Artisan::command('calendar:push', function (GoogleCalendarPushService $push) {
    $done = 0;
    GoogleConnection::where('push_calendar', true)->where('needs_reconnect', false)->whereHas('user', fn ($q) => $q->where('is_locked', false))->with('user')->get()->filter(fn ($c) => $push->enabled($c))->each(function (GoogleConnection $c) use ($push, &$done) {
        try {
            $push->reconcile($c->user);
            $done++;
        } catch (Throwable $e) { // một người lỗi không chặn người khác
            report($e);
        }
    });
    $this->info("Reconciled $done Google calendars.");
})->purpose('Write due dates to Google Calendar for everyone who turned it on');

Schedule::command('calendar:push')->hourly()->withoutOverlapping();

// UC12.02: kiểm tra mỗi phút; chỉ gửi trong giờ làm việc từng người (BR12.02)
Schedule::command('notifications:send')->everyMinute()->withoutOverlapping();

// 2026-11-26, Meeting bước 5: bản chép lời Meet mới của người đã kết nối Google thành meeting + biên bản
Schedule::command('meet:import')->everyTenMinutes()->withoutOverlapping();

// 2026-12-02, BR11.11: cuộc họp Kairo lên lịch theo Google (hủy ở Google thì gỡ khỏi dự án, sửa thì dự án thấy bản mới)
Artisan::command('meetings:sync-planned', function (MeetingScheduleService $schedule) {
    $this->info('Updated '.$schedule->sync().' planned meeting(s).');
})->purpose('Follow Google Calendar changes to meetings scheduled from Kairo');

Schedule::command('meetings:sync-planned')->everyFifteenMinutes()->withoutOverlapping();

// Meeting bước 8 (Q14): bản ghi bỏ dở (30 phút không có đoạn mới: trình duyệt đã đóng, hoặc mất mạng quá lâu) tự kết thúc
// và viết biên bản; chưa ghi được đoạn nào sau 1 giờ thì xóa. Meeting kẹt ở processing quá 30 phút (worker chết) thành failed
// để bấm Try again. Âm thanh của bản ghi lỗi giữ 7 ngày cho Try again rồi xóa.
Artisan::command('meetings:close-stale', function (MeetingRecordingService $rec) {
    $stale = Meeting::where('status', 'recording')->where(fn ($q) => $q->where('last_chunk_at', '<', now()->subMinutes(30))
        ->orWhere(fn ($q) => $q->whereNull('last_chunk_at')->where('created_at', '<', now()->subHour())))->get();
    $stale->each(function (Meeting $m) use ($rec) {
        try {
            $rec->finish($m);
        } catch (Throwable $e) { // người dùng vừa tự kết thúc: bỏ qua, làm tiếp meeting khác
            report($e);
        }
    });
    $stuck = Meeting::where('status', 'processing')->where('updated_at', '<', now()->subMinutes(30))
        ->update(['status' => 'failed', 'error' => 'Writing the minutes took too long. Try again.']);
    Meeting::where('status', 'failed')->where('source', 'recording')->where('updated_at', '<', now()->subDays(7))
        ->each(fn (Meeting $m) => $rec->deleteFiles($m));
    $this->info('Closed '.$stale->count().' stale recording(s).'.($stuck ? " Marked $stuck stuck meeting(s) as failed." : ''));
})->purpose('Finish browser recordings that stopped sending audio');

Schedule::command('meetings:close-stale')->everyFiveMinutes()->withoutOverlapping();
