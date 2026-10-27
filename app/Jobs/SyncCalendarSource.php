<?php

namespace App\Jobs;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

/**
 * Module Nguồn lịch .ics (UC25–UC27). Phụ trách: Khang.
 * Đồng bộ một nguồn lịch (gọi IcsSyncService).
 */
class SyncCalendarSource implements ShouldQueue
{
    use Queueable;

    public function handle(): void
    {
        //
    }
}
