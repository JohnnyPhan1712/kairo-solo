<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\BudgetService;
use App\Services\DigestService;
use App\Services\ReminderService;
use App\Services\StatusUpdateService;
use App\Services\TimerService;
use App\Services\TimesheetService;
use Illuminate\Console\Command;

/**
 * Module Thông báo (UC11.02). Bộ lập lịch chạy mỗi phút (routes/console.php). Tài khoản bị khóa không nhận gì (BR13.03); mỗi
 * email gửi lỗi chỉ ghi lỗi rồi bỏ qua, các email khác vẫn đi và lần chạy sau thử lại.
 */
class SendNotifications extends Command
{
    protected $signature = 'notifications:send';

    protected $description = 'Gửi email nhắc hạn, email buổi sáng, email gom và email quá hạn hằng tuần (Scheduler chạy mỗi phút)';

    // ponytail: gửi tuần tự từng người trong lệnh, chưa qua hàng đợi; chuyển sang queue khi số người dùng lớn
    public function handle(ReminderService $reminders, DigestService $digests, BudgetService $budgets, TimesheetService $timesheets, TimerService $timers, StatusUpdateService $statuses): int
    {
        $timers->stopForgotten(); // BR07.02
        $budgets->alerts(); // Inbox, ngoài vòng lặp người dùng: Pause notifications không làm mất
        $sent = 0;
        foreach (User::where('is_locked', false)->with('workingHours', 'awayRanges')->lazyById() as $user) {
            if ($user->notificationsPaused()) {
                continue; // Đợt 25: Pause notifications, hoặc đang nghỉ (Out of office) và chọn dừng email
            }
            foreach ([$reminders->send(...), $digests->yourDay(...), $digests->mentions(...), $digests->weeklyOverdue(...), $timesheets->remind(...), $statuses->remind(...)] as $send) {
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
