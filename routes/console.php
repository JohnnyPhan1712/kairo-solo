<?php

use App\Models\CalendarSource;
use App\Services\AuditService;
use App\Services\IcsSyncService;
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
