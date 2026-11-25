<?php

namespace App\Console\Commands;

use App\Models\GoogleConnection;
use App\Services\MeetImportService;
use Illuminate\Console\Command;
use Throwable;

/** 2026-11-26, Meeting bước 5: mỗi 10 phút lấy bản chép lời Meet mới của mọi người đã kết nối Google (routes/console.php). */
class ImportMeetTranscripts extends Command
{
    protected $signature = 'meet:import';

    protected $description = 'Import finished Google Meet transcripts as meetings and write their minutes';

    public function handle(MeetImportService $import): int
    {
        $made = 0;
        GoogleConnection::where('needs_reconnect', false)->with('user')->each(function (GoogleConnection $c) use ($import, &$made) {
            try {
                $made += $import->import($c);
            } catch (Throwable $e) { // một người lỗi (Meet API từ chối, mạng) không chặn người khác
                report($e);
            }
        });
        $this->info("$made new meeting(s)");

        return self::SUCCESS;
    }
}
