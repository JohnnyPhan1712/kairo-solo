<?php

namespace App\Jobs;

use App\Models\Meeting;
use App\Services\MeetingAiService;
use Illuminate\Contracts\Queue\ShouldQueueAfterCommit;
use Illuminate\Foundation\Queue\Queueable;

/** 2026-11-26, Meeting: viết biên bản ngoài request (hàng đợi). Lỗi đã thành status failed trong MeetingAiService, nên chỉ chạy một lần. */
class ProcessMeeting implements ShouldQueueAfterCommit
{
    use Queueable;

    public int $tries = 1;

    public bool $deleteWhenMissingModels = true; // meeting đã bị xóa trước khi tới lượt

    public int $timeout = 900; // âm thanh dài (bước 8) chờ Gemini lâu

    public function __construct(public Meeting $meeting) {}

    public function handle(MeetingAiService $ai): void
    {
        set_time_limit(0); // hàng đợi sync (máy dev) chạy trong request: chép lời âm thanh lâu hơn 30 giây mặc định
        $ai->write($this->meeting);
    }
}
