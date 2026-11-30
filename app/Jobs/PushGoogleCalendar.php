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
 * lúc bắt đầu chạy, nên đổi hạn nhiều việc liền nhau chỉ gọi Google một lần; thay đổi trong lúc đang chạy tạo lần chạy mới.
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
     * Gọi khi Due của $userId đổi; không làm gì khi người đó chưa bật ghi lịch.
     * shortcut: mỗi lần lưu một truy vấn exists(), lưu hàng loạt thì nhiều truy vấn nhỏ; gom theo request khi thấy chậm.
     */
    public static function for(?int $userId): void
    {
        if ($userId && GoogleConnection::where('user_id', $userId)->where('push_calendar', true)->exists()) {
            static::send($userId, self::DELAY_SECONDS);
        }
    }

    /** Không đặt tên queue(): Laravel coi phương thức queue() của job là cách tự đưa vào hàng đợi. Hàng đợi sync (máy dev) bỏ qua delay và chạy ngay trong request: chạy sau khi đã trả lời để người dùng không phải chờ. */
    public static function send(int $userId, int $delay = 0): void
    {
        config('queue.default') === 'sync' ? static::dispatchAfterResponse($userId) : static::dispatch($userId)->delay(now()->addSeconds($delay));
    }

    public function handle(GoogleCalendarPushService $push): void
    {
        $user = User::find($this->userId);
        if (! $user || $user->is_locked || ! $push->enabled($user->googleConnection)) { // BR13.03: tài khoản bị khóa không ghi lên Google
            return;
        }
        try {
            $push->reconcile($user);
        } catch (ReconnectNeeded) {
            // mất quyền: Settings › Integrations đã báo kết nối lại; lần đối soát mỗi giờ thử lại sau khi kết nối
        } catch (Throwable $e) {
            report($e); // Google tạm lỗi: lần đối soát mỗi giờ làm lại; không để lỗi lan ra request lưu việc (hàng đợi sync)
        }
    }
}
