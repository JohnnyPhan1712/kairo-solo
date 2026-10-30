<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\DigestService;
use App\Services\ReminderService;
use Illuminate\Console\Command;

/**
 * Module Thông báo (UC32). Bộ lập lịch chạy mỗi phút (routes/console.php). Tài khoản bị khóa không nhận gì (BR31); mỗi
 * email gửi lỗi chỉ ghi lỗi rồi bỏ qua, các email khác vẫn đi và lần chạy sau thử lại.
 */
class SendNotifications extends Command
{
    protected $signature = 'notifications:send';

    protected $description = 'Gửi email nhắc hạn, email buổi sáng và email @mention (Scheduler chạy mỗi phút)';

    // ponytail: gửi tuần tự từng người trong lệnh, chưa qua hàng đợi; chuyển sang queue khi số người dùng lớn
    public function handle(ReminderService $reminders, DigestService $digests): int
    {
        $sent = 0;
        foreach (User::where('is_locked', false)->with('workingHours')->lazyById() as $user) {
            foreach ([$reminders->send(...), $digests->yourDay(...), $digests->mentions(...)] as $send) {
                try {
                    $sent += (int) $send($user);
                } catch (\Throwable $e) {
                    report($e);
                }
            }
        }
        $this->info("Sent $sent emails.");

        return self::SUCCESS;
    }
}
