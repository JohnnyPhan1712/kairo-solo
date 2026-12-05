<?php

namespace App\Services;

use App\Models\Task;
use App\Models\User;
use Sabre\VObject\Component\VCalendar;

/**
 * Link iCal của lịch kế hoạch (BR13.09, 2026-11-29): khối giờ và việc định làm trong ngày (planned_on) của chính chủ link, từ 30
 * ngày trước tới 90 ngày sau. Không có hạn (BR13.07 đã ghi thẳng lên Google), mô tả, bình luận, tệp của việc; không có việc trong
 * Trash hay của dự án mình đã rời (visibleTo). UID cố định để ứng dụng lịch cập nhật sự kiện thay vì nhân đôi.
 */
class PlanFeedService
{
    private const DAYS_BACK = 30;

    private const DAYS_AHEAD = 90;

    public function build(User $user): string
    {
        $base = rtrim((string) config('app.url'), '/');
        $host = parse_url($base, PHP_URL_HOST) ?: 'kairo';
        $open = fn (Task $t) => 'Open in Kairo: '.$base.($t->project_id ? "/projects/$t->project_id" : '/my-tasks')."?task=$t->id";
        $from = now()->subDays(self::DAYS_BACK);
        $to = now()->addDays(self::DAYS_AHEAD);
        $cal = new VCalendar(['PRODID' => '-//Kairo//Plan//EN', 'X-WR-CALNAME' => 'Kairo plan']);

        $blocks = $user->timeBlocks()->with('task:id,project_id,title,status')->whereHas('task', fn ($t) => $t->visibleTo($user))
            ->where('start_at', '<', $to)->where('end_at', '>', $from)->orderBy('start_at')->get();
        foreach ($blocks as $b) {
            $cal->add('VEVENT', [
                'UID' => "block-$b->id@$host",
                'SUMMARY' => ($b->task->status === Task::DONE ? '✓ ' : '').$b->task->title,
                'DTSTART' => $b->start_at,
                'DTEND' => $b->end_at,
                'DESCRIPTION' => $open($b->task),
            ]);
        }

        // planned_on là ngày theo múi giờ người dùng: sự kiện cả ngày
        $tz = $user->timezone;
        $planned = Task::visibleTo($user)->where('assignee_id', $user->id)->where('status', Task::TODO)
            ->whereBetween('planned_on', [$from->copy()->tz($tz)->toDateString(), $to->copy()->tz($tz)->toDateString()])
            ->orderBy('planned_on')->get(['id', 'project_id', 'title', 'planned_on']);
        foreach ($planned as $t) {
            $event = $cal->createComponent('VEVENT', ['UID' => "planned-$t->id@$host", 'SUMMARY' => $t->title, 'DESCRIPTION' => $open($t)]);
            $event->add('DTSTART', $t->planned_on, ['VALUE' => 'DATE']);
            $cal->add($event);
        }

        return $cal->serialize();
    }
}
