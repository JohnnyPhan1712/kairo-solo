<?php

namespace App\Services;

use App\Models\CalendarEvent;
use App\Models\CalendarSource;
use App\Models\Task;
use App\Models\TimeBlock;
use App\Models\User;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Module Lập kế hoạch (UC22–UC24). Phụ trách: Khang. Dựng dữ liệu cho lưới của mockup/_planner (planner.js) và giữ luật
 * khối giờ: BR17 (chỉ việc todo không phải mốc, kết thúc sau bắt đầu), BR18, BR19 (cảnh báo, không chặn).
 */
class PlannerService
{
    // ponytail: nạp sẵn một khoảng cố định thay vì theo trang lịch đang xem; nới ra khi người dùng xem xa hơn
    const DAYS_BACK = 30;
    const DAYS_AHEAD = 90;

    public function __construct(private TaskService $tasks) {}

    /** cfg của data-planner, cột Waiting và bộ lọc nguồn lịch, đúng dạng mockup/_planner đọc. */
    public function schedule(User $user, string $view, string $date): array
    {
        $from = now()->subDays(self::DAYS_BACK);
        $to = now()->addDays(self::DAYS_AHEAD);
        $hours = $user->workingHours()->get()->mapWithKeys(fn ($h) => [$h->weekday => [substr($h->start_time, 0, 5), substr($h->end_time, 0, 5)]]);
        $sources = $user->calendarSources()->orderBy('name')->get()->keyBy('id');

        $blocks = $user->timeBlocks()->with('task.project:id,name')->whereHas('task')
            ->where('end_at', '>', $from)->where('start_at', '<', $to)->get()
            ->map(fn ($b) => $this->event($b));
        // FR29: sự kiện .ics là khối bận chỉ đọc theo màu nguồn; cả ngày thì ở hàng Due
        $busy = CalendarEvent::whereIn('source_id', $sources->keys())->with('task:id')->get()
            ->map(fn ($e) => $this->busy($e, $sources[$e->source_id], $user));

        // FR24: việc todo của tôi trừ mốc, kể cả quá hạn (việc cấp trên: panel và bộ lọc đọc store "tasks")
        $waiting = Task::with('project:id,name')->where('assignee_id', $user->id)->where('status', Task::TODO)
            ->whereNull('parent_id')->where('is_milestone', false)->orderByRaw('due_at IS NULL')->orderBy('due_at')->get()
            ->map(fn ($t) => [
                'id' => $t->id,
                'title' => $t->title,
                'mins' => 60,
                'code' => $t->project_id ? (string) $t->project_id : '',
                'chip' => $t->project ? $this->short($t->project->name) : null,
                'route' => $this->color($t->project?->color, $t->project_id),
                'due' => $t->due_at ? $this->dueLabel($t, $user) : null,
                'hoursLeft' => $t->due_at ? now()->diffInHours($t->due_at, false) : null,
            ]);

        // Khung giờ của lưới: ít nhất 07:00–19:00, nới ra để thấy giờ làm việc, khối và sự kiện ngoài khung (hạn Moodle 23:55)
        $hour = fn ($t) => (int) substr($t, 0, 2) + (int) substr($t, 3, 2) / 60;
        $at = fn ($iso) => $hour(Carbon::parse($iso)->tz($user->timezone)->format('H:i'));
        $edges = $blocks->concat($busy)->reject(fn ($e) => $e['allDay'] ?? false)
            ->flatMap(fn ($e) => [$s = $at($e['start']), ($end = $at($e['end'])) > $s ? $end : 24]) // qua nửa đêm: tới hết ngày
            ->merge($hours->flatten()->map($hour));
        $first = min(7, ...$edges);
        $last = max(19, ...$edges);

        return [
            'cfg' => [
                'view' => $view,
                'date' => $date,
                'now' => now()->toIso8601String(),
                'hours' => collect(range(0, 6))->mapWithKeys(fn ($d) => [$d => $hours[$d] ?? null])->all(),
                'slots' => [sprintf('%02d:00:00', floor($first)), sprintf('%02d:00:00', min(24, ceil($last)))],
                'events' => $blocks->concat($busy)->values()->all(),
            ],
            'waiting' => $waiting->all(),
            'calendars' => $sources->map(fn ($s) => ['code' => (string) $s->id, 'name' => $s->name, 'route' => $this->color($s->color)])->values()->all(),
        ];
    }

    /** Một khối giờ ở dạng sự kiện FullCalendar của planner.js. */
    public function event(TimeBlock $b): array
    {
        $t = $b->task;

        return [
            'id' => (string) $b->id,
            'title' => $t->title,
            'start' => $b->start_at->toIso8601String(),
            'end' => $b->end_at->toIso8601String(),
            'extendedProps' => ['kind' => 'block', 'taskId' => $t->id, 'code' => $t->project ? $this->short($t->project->name) : '',
                'route' => $this->color($t->project?->color, $t->project_id)],
        ];
    }

    private function busy(CalendarEvent $e, CalendarSource $s, User $user): array
    {
        return [
            'id' => 'ev'.$e->id,
            'title' => $e->title ?? 'Untitled event',
            'start' => $e->all_day ? $e->start_at->copy()->tz($user->timezone)->toDateString() : $e->start_at->toIso8601String(),
            'end' => $e->all_day ? null : ($e->end_at ?? $e->start_at->copy()->addHour())->toIso8601String(),
            'allDay' => $e->all_day,
            'editable' => false,
            'extendedProps' => ['kind' => 'busy', 'eventId' => $e->id, 'converted' => (bool) $e->task,
                'code' => $this->short($s->name), 'route' => $this->color($s->color), 'source' => $s->name, 'sourceCode' => (string) $s->id],
        ];
    }

    // ---------- Khối giờ (UC23, UC24) ----------

    public function create(User $user, Task $task, Carbon $start, Carbon $end): TimeBlock
    {
        // BR17: chỉ việc todo không phải mốc (không inbox, Pending, done)
        if ($task->status !== Task::TODO || $task->is_milestone) {
            throw ValidationException::withMessages(['task_id' => $task->is_milestone
                ? '“'.$task->title.'” is a milestone: a date to reach, it needs no time.'
                : 'Only open tasks in My tasks can get a time block.']);
        }
        $this->checkTimes($start, $end);

        return $task->timeBlocks()->create(['user_id' => $user->id, 'start_at' => $start, 'end_at' => $end]);
    }

    public function move(TimeBlock $block, Carbon $start, Carbon $end): TimeBlock
    {
        $this->checkTimes($start, $end);
        $block->update(['start_at' => $start, 'end_at' => $end]); // BR36: dời, đổi độ dài không ghi nhật ký

        return $block;
    }

    /**
     * BR17: ô trống đầu tiên dài $minutes, từ bây giờ làm tròn lên 15 phút, nằm trọn trong giờ làm việc, không chồng khối
     * hay sự kiện bận nào, tìm tối đa 14 ngày tới; null nếu không có. Lưới Schedule tự tính trên dữ liệu đang hiện
     * (planner.js); hàm này cho nơi không có lưới (hướng dẫn lần đầu, UC36).
     */
    public function firstFree(User $user, int $minutes = 60): ?Carbon
    {
        $tz = $user->timezone;
        $from = now()->ceilMinutes(15);
        $until = now()->addDays(14);
        $hours = $user->workingHours()->get()->keyBy('weekday');
        $busy = $user->timeBlocks()->where('end_at', '>', $from)->where('start_at', '<', $until)->get(['start_at', 'end_at'])
            ->concat(CalendarEvent::whereIn('source_id', $user->calendarSources()->pluck('id'))->where('all_day', false)
                ->where('end_at', '>', $from)->where('start_at', '<', $until)->get(['start_at', 'end_at']));

        for ($day = $from->copy()->tz($tz)->startOfDay(); $day->lt($until); $day->addDay()) {
            if (! $h = $hours[$day->dayOfWeek] ?? null) {
                continue; // ngày nghỉ
            }
            $close = $day->copy()->setTimeFromTimeString($h->end_time);
            $t = $day->copy()->setTimeFromTimeString($h->start_time)->max($from);
            while ($t->copy()->addMinutes($minutes)->lte($close)) {
                $end = $t->copy()->addMinutes($minutes);
                $clash = $busy->first(fn ($b) => $b->start_at->lt($end) && $b->end_at->gt($t));
                if (! $clash) {
                    return $t->utc();
                }
                $t = $clash->end_at->copy()->tz($tz)->ceilMinutes(15);
            }
        }

        return null;
    }

    /** BR18, BR19: cảnh báo kèm theo khối, không chặn. */
    public function warnings(TimeBlock $block): array
    {
        $overlap = TimeBlock::where('user_id', $block->user_id)->whereKeyNot($block->id)
            ->where('start_at', '<', $block->end_at)->where('end_at', '>', $block->start_at)->exists()
            || CalendarEvent::whereHas('source', fn ($q) => $q->where('user_id', $block->user_id))->where('all_day', false)
                ->where('start_at', '<', $block->end_at)->where('end_at', '>', $block->start_at)->exists();
        $due = $block->task->due_at;

        return array_keys(array_filter(['overlap' => $overlap, 'late' => $due && $block->end_at->gt($due)]));
    }

    private function checkTimes(Carbon $start, Carbon $end): void
    {
        if (! $end->gt($start)) {
            throw ValidationException::withMessages(['end' => 'A time block has to end after it starts.']);
        }
    }

    // ---------- Hiển thị ----------

    /** Nhãn ngắn trên khối: chữ đầu của tên dự án hoặc nguồn lịch. */
    private function short(string $name): string
    {
        return Str::limit(strtok($name, ' ') ?: $name, 6, '');
    }

    /** Màu 1–6 của giao diện (giống MyTasksService). */
    private function color(?string $color, ?int $id = null): int
    {
        return (int) ($color ?: ($id ? $id % 6 + 1 : 4));
    }

    private function dueLabel(Task $t, User $user): string
    {
        $due = $this->tasks->formatDue($t->due_at, $user->timezone);
        $local = Carbon::parse(substr($due, 0, 10));

        return $local->format($local->year === now($user->timezone)->year ? 'M j' : 'M j, Y').(strlen($due) > 10 ? ', '.substr($due, 11) : '');
    }
}
