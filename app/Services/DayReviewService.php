<?php

namespace App\Services;

use App\Models\Task;
use App\Models\User;
use App\Support\TaskDates;
use Carbon\Carbon;
use Illuminate\Support\Collection;

/**
 * Đợt 22: popup bắt đầu ngày (tham khảo "Task Reminders" của SP). Hiện một lần mỗi ngày, lần đầu mở Kairo trong ngày theo
 * múi giờ Profile: Today, Missed (khối giờ lỡ), Due soon (3 ngày tới, chưa có kế hoạch), Inbox.
 */
class DayReviewService
{
    const SOON_DAYS = 3;

    public function __construct(private InboxService $inbox) {}

    /** Dữ liệu popup nếu hôm nay chưa hiện; gọi là coi như đã hiện (cả khi không có gì). null: không hiện. */
    public function claim(User $user): ?array
    {
        if (! $user->day_review) {
            return null;
        }
        $local = now()->tz($user->timezone);
        $today = $local->toDateString();
        if ($user->day_review_on?->toDateString() === $today) {
            return null;
        }
        // nhiều tab mở cùng lúc: chỉ một request giành được ngày hôm nay
        $claimed = User::whereKey($user->id)->where(fn ($q) => $q->whereNull('day_review_on')->orWhere('day_review_on', '<', $today))
            ->update(['day_review_on' => $today]);
        if (! $claimed) {
            return null;
        }
        $groups = $this->groups($user, $local);

        return array_filter($groups) ? ['today' => $today, 'tomorrow' => $local->copy()->addDay()->toDateString(), 'groups' => $groups] : null;
    }

    public function groups(User $user, Carbon $local): array
    {
        $tz = $user->timezone;
        $today = $local->toDateString();
        $now = now();
        $open = Task::where('assignee_id', $user->id)->where('status', Task::TODO)
            ->with(['project:id,name', 'timeBlocks' => fn ($q) => $q->where('user_id', $user->id)])->get();
        $dueDay = fn (Task $t) => $t->due_at?->copy()->tz($tz)->toDateString();

        $todayList = $open->filter(fn (Task $t) => $dueDay($t) === $today || $t->planned_on?->toDateString() === $today
            || $t->timeBlocks->contains(fn ($b) => $b->start_at->copy()->tz($tz)->toDateString() === $today));
        // BR27 như Dashboard: mọi khối đã qua; chưa có ngày kế hoạch từ hôm nay trở đi
        $missed = $open->diff($todayList)->filter(fn (Task $t) => $t->timeBlocks->isNotEmpty() && $t->timeBlocks->every(fn ($b) => $b->end_at->lte($now))
            && ! ($t->planned_on && $t->planned_on->toDateString() >= $today));
        $last = $local->copy()->addDays(self::SOON_DAYS)->toDateString();
        $soon = $open->filter(fn (Task $t) => ! $t->is_milestone && ($d = $dueDay($t)) && $d > $today && $d <= $last
            && ! $t->planned_on && ! $t->timeBlocks->contains(fn ($b) => $b->end_at->gt($now)))->sortBy('due_at');

        $row = fn (Task $t, string $when) => [
            'id' => $t->id,
            'title' => $t->title,
            'when' => $when,
            'place' => $t->project?->name ?? 'My tasks',
            'plan' => ! $t->is_milestone, // BR30: mốc không lên Planner
        ];
        $due = fn (Task $t) => $t->due_at ? 'Due '.TaskDates::dueLabel($t->due_at, $tz) : '';
        $block = fn (Task $t) => ($b = $t->timeBlocks->sortByDesc('end_at')->first())
            ? 'Missed '.$b->start_at->copy()->tz($tz)->format('D M j, H:i').'–'.$b->end_at->copy()->tz($tz)->format('H:i') : '';

        // dòng Today ghi lý do nó ở đây: hạn hôm nay, khối giờ hôm nay, hoặc kế hoạch ngày
        $why = function (Task $t) use ($dueDay, $today, $tz, $due) {
            $b = $t->timeBlocks->first(fn ($b) => $b->start_at->copy()->tz($tz)->toDateString() === $today);

            return match (true) {
                $dueDay($t) === $today => $due($t),
                (bool) $b => 'Today '.$b->start_at->copy()->tz($tz)->format('H:i').'–'.$b->end_at->copy()->tz($tz)->format('H:i'),
                default => 'Planned today',
            };
        };

        return [
            'today' => $todayList->map(fn ($t) => $row($t, $why($t)))->values()->all(),
            'missed' => $missed->map(fn ($t) => $row($t, $block($t)))->values()->all(),
            'soon' => $soon->map(fn ($t) => $row($t, $due($t)))->values()->all(),
            'inbox' => $this->inbox->list($user)->map(fn (Task $t) => [
                'id' => $t->id,
                'title' => $t->title,
                'when' => $t->due_at ? 'Due '.TaskDates::dueLabel($t->due_at, $tz) : '',
                'place' => $t->project?->name ?? ($t->calendarEvent?->source?->name ?? 'Inbox'),
                'action' => $t->project_id ? 'accept' : 'convert', // việc được giao: Accept; sự kiện lịch, email: Convert
            ])->values()->all(),
        ];
    }
}
