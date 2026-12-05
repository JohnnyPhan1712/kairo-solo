<?php

namespace Tests\Feature\Notifications;

use App\Mail\NotificationMail;
use App\Models\Task;
use App\Models\User;
use App\Support\TaskDates;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\MailManager;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Testing\Fakes\MailFake;
use Tests\TestCase;

/**
 * Nền chung cho test thông báo (UC12.01, UC12.02). Giờ test cố định: thứ Năm 2026-11-05, múi giờ Asia/Ho_Chi_Minh (UTC+7), giờ
 * làm mặc định thứ Hai–thứ Sáu 08:00–17:00; Đợt 26: Do not disturb 17:00 → 08:00, nghỉ thứ Bảy, Chủ nhật (gửi đúng như giờ
 * làm cũ). Email buổi sáng và email quá hạn hằng tuần tắt sẵn để các test khác không bị lẫn; test của chúng bật lại.
 */
abstract class NotificationTestCase extends TestCase
{
    use RefreshDatabase;

    protected User $me;

    protected function setUp(): void
    {
        parent::setUp();
        $this->at('2026-11-05 06:00'); // dữ liệu dựng trong setUp có created_at bằng giờ test
        Mail::fake();
        $this->me = $this->person();
    }

    /** Đặt giờ hiện tại theo giờ địa phương của người dùng mặc định. */
    protected function at(string $local, string $tz = 'Asia/Ho_Chi_Minh'): void
    {
        Carbon::setTestNow(Carbon::parse($local, $tz)->utc());
    }

    protected function person(array $attrs = []): User
    {
        return User::factory()->create($attrs + ['daily_digest' => false, 'weekly_overdue' => false,
            'quiet_on' => true, 'quiet_from' => '17:00', 'quiet_to' => '08:00', 'quiet_days' => [0, 6]])->fresh(); // fresh: nạp các giá trị mặc định của CSDL
    }

    /** Hạn theo giờ địa phương của người dùng ('YYYY-MM-DD' hoặc 'YYYY-MM-DDTHH:MM'). */
    protected function task(string $title, ?string $due, array $attrs = [], ?User $for = null): Task
    {
        $for ??= $this->me;

        return Task::create($attrs + ['creator_id' => $for->id, 'assignee_id' => $for->id, 'title' => $title, 'status' => Task::TODO,
            'due_at' => $due ? TaskDates::parseDue($due, $for->timezone) : null]);
    }

    protected function runScheduler(): void
    {
        $this->artisan('notifications:send')->assertSuccessful();
    }

    /** Email đã gửi theo loại (reminders, your-day, mentions, test), tùy chọn lọc người nhận. */
    protected function sent(string $kind, ?User $to = null): Collection
    {
        return Mail::sent(NotificationMail::class, fn ($m) => $m->kind === $kind && (! $to || $m->hasTo($to->email)));
    }

    /** Thay Mail::fake bằng bản ném lỗi khi gửi cho $user (đặt ->failing = false để hết lỗi). */
    protected function mailFailsFor(User $user): MailFake
    {
        $fake = new class(new MailManager($this->app)) extends MailFake
        {
            public bool $failing = true;

            public string $badEmail = '';

            public function send($view, array $data = [], $callback = null)
            {
                if ($this->failing && $view instanceof Mailable && $view->hasTo($this->badEmail)) {
                    throw new \RuntimeException('SMTP down');
                }

                return parent::send($view, $data, $callback);
            }
        };
        $fake->badEmail = $user->email;
        Mail::swap($fake);

        return $fake;
    }
}
