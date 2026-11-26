<?php

namespace App\Jobs;

use App\Models\GoogleConnection;
use App\Models\User;
use App\Services\GoogleCalendarPushService;
use App\Services\ReconnectNeeded;
use Illuminate\Contracts\Queue\ShouldBeUniqueUntilProcessing;
use Illuminate\Contracts\Queue\ShouldQueueAfterCommit;
use Illuminate\Foundation\Queue\Queueable;
use Throwable;

/**
 * 2026-11-27, Google Calendar chiều ra: đối soát lịch chính của một người ngoài request. Trễ 30 giây và duy nhất theo người tới
 * lúc bắt đầu chạy, nên kéo nhiều khối giờ liền nhau chỉ gọi Google một lần; thay đổi trong lúc đang chạy tạo lần chạy mới.
 */
class PushGoogleCalendar implements ShouldBeUniqueUntilProcessing, ShouldQueueAfterCommit
{
    use Queueable;

    const DELAY_SECONDS = 30;

    public int $tries = 2;

    public int $backoff = 60;

    public int $uniqueFor = 600;

    public function __construct(public int $userId) {}

    public function uniqueId(): string
    {
        return (string) $this->userId;
    }

    /**
     * Gọi khi Due hay Planned có giờ của $userId đổi; không làm gì khi người đó chưa bật ghi lịch.
     * shortcut: mỗi lần lưu một truy vấn exists(), lưu hàng loạt thì nhiều truy vấn nhỏ; gom theo request khi thấy chậm.
     */
    public static function for(?int $userId): void
    {
        if (! $userId || ! GoogleConnection::where('user_id', $userId)->where('push_calendar', true)->exists()) {
            return;
        }
        // hàng đợi sync (máy dev) bỏ qua delay và chạy ngay trong request: chạy sau khi đã trả lời
        config('queue.default') === 'sync' ? static::dispatchAfterResponse($userId) : static::dispatch($userId)->delay(now()->addSeconds(self::DELAY_SECONDS));
    }

    public function handle(GoogleCalendarPushService $push): void
    {
        $user = User::find($this->userId);
        if (! $user || ! $push->enabled($user->googleConnection)) {
            return;
        }
        try {
            $push->reconcile($user);
        } catch (ReconnectNeeded) {
            // mất quyền: Settings › Apps đã báo kết nối lại; lần đối soát mỗi giờ thử lại sau khi kết nối
        } catch (Throwable $e) {
            report($e); // Google tạm lỗi: lần đối soát mỗi giờ làm lại; không để lỗi lan ra request lưu việc (hàng đợi sync)
        }
    }
}
