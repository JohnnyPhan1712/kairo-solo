<?php

namespace App\View\Composers;

use App\Services\DayReviewService;
use App\Services\MyTasksService;
use App\Services\ProjectService;
use App\Services\TimerService;
use App\Support\People;
use Illuminate\View\View;

/**
 * Rà soát H1: dữ liệu khung trang (components/app-shell và nút Create của thanh trên) tính ở đây, Blade chỉ in.
 * Hộp Settings tải phần thân bằng ?partial=1 (middleware SettingsPage): shell chỉ in slot nên không tính gì.
 */
class AppShellComposer
{
    public function __construct(private MyTasksService $myTasks, private DayReviewService $reviews, private ProjectService $projects, private TimerService $timers) {}

    public function compose(View $view): void
    {
        $u = auth()->user();
        if (! $u || request()->boolean('partial')) {
            $view->with(['nowState' => null, 'review' => null, 'choices' => null]);

            return;
        }
        $data = $view->getData(); // prop và slot của <x-app-shell>, chưa qua @props
        $view->with([
            // Now bar (FR30) on every view: a page without its own task panel gets the blocks still to come with their tasks
            // and a panel, so the bar opens the task right here. Trash has its own read-only panel.
            'nowState' => ($data['panel'] ?? null) === null && ($data['active'] ?? null) !== 'trash' ? $this->myTasks->nowState($u) : null,
            // Đợt 22: popup bắt đầu ngày, lần đầu mở Kairo trong ngày (gọi là đánh dấu đã hiện)
            'review' => $this->reviews->claim($u),
            // Đợt 25: tùy chọn của mình (Display, Notifications, Out of office) và người cùng dự án (hovercard, đang nghỉ)
            'prefs' => People::prefs($u) + ['paused' => $u->notificationsPaused()],
            'people' => People::of($u),
            'timer' => $this->timers->running($u), // BR07.02: thẻ đồng hồ ở góc dưới
            'choices' => $this->projects->createChoices($u), // Đợt 7: nút + Create (create/partials/top-bar)
        ]);
    }
}
