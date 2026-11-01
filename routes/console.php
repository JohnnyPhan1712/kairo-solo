<?php

use App\Models\CalendarSource;
use App\Models\Task;
use App\Models\User;
use App\Services\AuditService;
use App\Services\IcsSyncService;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// BR38: xóa hẳn mục quá 30 ngày trong Trash, mỗi ngày một lần
Artisan::command('trash:purge', function (AuditService $audit) {
    $this->info('Purged '.$audit->purgeTrash().' items.');
})->purpose('Permanently delete items in Trash older than 30 days');

Schedule::command('trash:purge')->daily();

// UC26: đồng bộ mọi nguồn lịch còn hoạt động (chủ nguồn không bị khóa) mỗi 15 phút
// ponytail: chạy tuần tự trong lệnh, chưa qua hàng đợi; tách thành job khi nhiều người dùng
Artisan::command('calendars:sync', function (IcsSyncService $ics) {
    $sources = CalendarSource::whereHas('user', fn ($q) => $q->where('is_locked', false))->get();
    $this->info('Synced '.$sources->filter(fn ($s) => $ics->sync($s))->count().' of '.$sources->count().' calendars.');
})->purpose('Sync every calendar source from its .ics link');

Schedule::command('calendars:sync')->everyFifteenMinutes()->withoutOverlapping();

// Chạy một lần sau bản sửa mục 19: việc Inbox .ics có nguồn lịch đã xóa vào Trash của chủ việc (mỗi người một lô, 30 ngày;
// nơi chứa là nguồn trong Trash nên khôi phục nguồn trước rồi mới khôi phục từng mục)
Artisan::command('calendars:clean-orphans', function (AuditService $audit) {
    $tasks = Task::where('status', Task::INBOX)->whereHas('calendarEvent.source', fn ($s) => $s->onlyTrashed())->get();
    $before = Auth::user();
    foreach ($tasks->groupBy('assignee_id') as $owner => $mine) {
        Auth::setUser(User::find($owner));
        $audit->batch(fn () => $mine->each->delete());
    }
    $before ? Auth::setUser($before) : Auth::forgetUser();
    $this->info("Moved {$tasks->count()} orphaned Inbox items to Trash.");
})->purpose('Move Inbox items whose calendar source was deleted to Trash');

// UC32: kiểm tra mỗi phút; chỉ gửi trong giờ làm việc từng người (BR29)
Schedule::command('notifications:send')->everyMinute()->withoutOverlapping();
