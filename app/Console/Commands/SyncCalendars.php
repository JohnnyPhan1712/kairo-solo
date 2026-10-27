<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

/**
 * Module Nguồn lịch .ics (UC25–UC27). Phụ trách: Khang.
 */
class SyncCalendars extends Command
{
    protected $signature = 'calendars:sync';

    protected $description = 'Đồng bộ mọi nguồn lịch .ics (Scheduler chạy mỗi 15 phút)';

    public function handle(): void
    {
        //
    }
}
