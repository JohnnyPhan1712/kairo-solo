<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

/**
 * Module Thông báo, Dashboard (UC31–UC33). Phụ trách: Thế Anh.
 */
class SendNotifications extends Command
{
    protected $signature = 'notifications:send';

    protected $description = 'Gửi email nhắc hạn và email tổng hợp (Scheduler chạy mỗi phút)';

    public function handle(): void
    {
        //
    }
}
