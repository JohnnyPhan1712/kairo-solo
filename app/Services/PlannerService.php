<?php

namespace App\Services;

use App\Models\CalendarEvent;
use App\Models\CalendarSource;
use App\Models\Task;
use App\Models\TimeBlock;
use App\Models\User;
use App\Support\Html;
use App\Support\TaskDates;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Module Lập kế hoạch (UC06.01–UC06.03). Phụ trách: Khang. Dựng dữ liệu cho lưới planner/partials/grid (planner.js) và giữ luật
 * khối giờ: BR06.02 (chỉ việc todo không phải mốc, kết thúc sau bắt đầu), BR06.03 (cảnh báo), BR06.04 (chặn kết thúc sau hạn, 2026-11-07).
 */
class PlannerService
{
    // ponytail: nạp sẵn một khoảng cố định thay vì theo trang lịch đang xem; nới ra khi người dùng xem xa hơn
    const DAYS_BACK = 30;

    const DAYS_AHEAD = 90;

    /** cfg của data-planner, cột Waiting và bộ lọc nguồn lịch, đúng dạng planner/partials/grid đọc. */
    public function schedule(User $user, string $view, string $date): array
    {
        $from = now()->subDays(self::DAYS_BACK);
        $to = now()->addDays(self::DAYS_AHEAD);
        $hours = $user->workingHours()->get()->mapWithKeys(fn ($h) => [$h->weekday => [substr($h->start_time, 0, 5), substr($h->end_time, 0, 5)]]);
        $sources = $user->calendarSources()->orderBy('name')->get()->keyBy('id');

        $blocks = $user->timeBlocks()->with('task.project:id,name,color')->whereHas('task')
            ->where('end_at', '>', $from)->where('start_at', '<', $to)->get()
            ->map(fn ($b) => $this->event($b));
        // FR33: sự kiện .ics là khối bận chỉ đọc theo màu nguồn; cả ngày thì ở hàng Due
        // NFR07: cùng khung ngày với khối giờ (như agenda())
        $busy = CalendarEvent::whereIn('source_id', $sources->keys())->where('start_at', '<', $to)
            ->where(fn ($q) => $q->where('start_at', '>=', $from)->orWhere('end_at', '>', $from))
            ->with('task:id,status,description')->get()
            ->map(fn ($e) => $this->busy($e, $sources[$e->source_id], $user));

        // FR27: việc todo của tôi (kể cả việc con, Đợt 5) trừ mốc, kể cả quá hạn
        $waiting = Task::with('project:id,name,color')->where('assignee_id', $user->id)->where('status', Task::TODO)
            ->where('is_milestone', false)->orderByRaw('due_at IS NULL')->orderBy('due_at')->get()
            ->map(fn ($t) => [
                'id' => $t->id,
                'title' => $t->title,
                'mins' => $t->estimate_minutes ?? 60,
                'code' => $t->project_id ? (string) $t->project_id : '',
                'chip' => $t->project ? $this->short($t->project->name) : null,
                'route' => $t->project?->route_color ?? 4,
                'due' => $t->due_at ? TaskDates::dueLabel($t->due_at, $user->timezone) : null,
                'hoursLeft' => $t->due_at ? now()->diffInHours($t->due_at, false) : null,
            ]);

        // Khung giờ của lưới: ít nhất 07:00–19:00, nới ra để thấy giờ làm việc, khối và sự kiện ngoài khung (hạn Moodle 23:55)
        $hour = fn ($t) => (int) substr($t, 0, 2) + (int) substr($t, 3, 2) / 60;
        $at = fn ($iso) => $hour(Carbon::parse($iso)->tz($user->timezone)->format('H:i'));
        $edges = $blocks->concat($busy)->reject(fn ($e) => ($e['allDay'] ?? false) || ($e['extendedProps']['hidden'] ?? false)) // sự kiện ẩn không nới khung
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
            'calendars' => $sources->map(fn ($s) => ['code' => (string) $s->id, 'name' => $s->name, 'route' => $this->color($s->color, $s->id)])->values()->all(),
        ];
    }

    /**
     * Lịch [$from, $to) cho MCP get_schedule: khối giờ, giờ bận từ lịch ngoài (bỏ sự kiện ẩn), việc đặt vào ngày, việc tới hạn.
     * $from, $to là đầu ngày theo múi giờ người dùng; giờ trả về cũng theo múi giờ đó.
     */
    public function agenda(User $user, Carbon $from, Carbon $to): array
    {
        $tz = $user->timezone;
        $local = fn ($at) => $at?->copy()->tz($tz)->toIso8601String();
        [$fromUtc, $toUtc] = [$from->copy()->utc(), $to->copy()->utc()];
        $task = fn (Task $t) => ['id' => $t->id, 'title' => $t->title, 'project' => $t->project?->name, 'due' => TaskDates::formatDue($t->due_at, $tz)];
        // visibleTo: rời dự án hoặc dự án vào Trash thì khối giờ cũ, việc còn giao không lộ ra
        $mine = fn () => Task::visibleTo($user)->with('project:id,name')->where('assignee_id', $user->id)->where('status', Task::TODO);

        return [
            'time_blocks' => $user->timeBlocks()->with('task.project:id,name')->whereHas('task', fn ($t) => $t->visibleTo($user))
                ->where('start_at', '<', $toUtc)->where('end_at', '>', $fromUtc)->orderBy('start_at')->get()
                ->map(fn ($b) => ['id' => $b->id, 'start' => $local($b->start_at), 'end' => $local($b->end_at), 'task' => $task($b->task)])->all(),
            // Bắt đầu trong khoảng, hoặc bắt đầu trước mà kết thúc sau đầu khoảng (mốc hạn không có độ dài chỉ tính ngày bắt đầu)
            'busy' => CalendarEvent::whereIn('source_id', $user->calendarSources()->select('id'))->whereNull('hidden_at')->with('source:id,name')
                ->where('start_at', '<', $toUtc)->where(fn ($q) => $q->where('start_at', '>=', $fromUtc)->orWhere('end_at', '>', $fromUtc))
                ->orderBy('start_at')->get()
                ->map(function ($e) use ($local) {
                    $deadline = ! $e->end_at || $e->end_at->lte($e->start_at); // không có độ dài: mốc hạn (hạn nộp Moodle)

                    return ['event_id' => $e->id, 'title' => $e->title ?? 'Untitled event', 'start' => $local($e->start_at), 'end' => $deadline ? null : $local($e->end_at),
                        'all_day' => (bool) $e->all_day, 'deadline' => $deadline, 'source' => $e->source?->name, 'location' => $e->location];
                })->all(),
            'planned_tasks' => $mine()->whereBetween('planned_on', [$from->toDateString(), $to->copy()->subDay()->toDateString()])->get()->map($task)->all(),
            'due_tasks' => $mine()->where('due_at', '>=', $fromUtc)->where('due_at', '<', $toUtc)->orderBy('due_at')->get()->map($task)->all(),
        ];
    }

    // ---------- Giờ trống, khối lượng (MCP đợt 3) ----------

    /** Giờ làm việc mặc định khi người dùng chưa đặt (Settings › Schedule): T2–T6, 09:00–17:00. */
    const DEFAULT_HOURS = ['09:00', '17:00'];

    /**
     * Các ngày [$from, $to] (Y-m-d, theo múi giờ người dùng): khung giờ làm việc (UTC, timestamp) hoặc null (ngày nghỉ, Out of office).
     *
     * @return array<string, array{0: int, 1: int}|null>
     */
    private function windows(User $user, string $from, string $to): array
    {
        $hours = $user->workingHours()->get()->mapWithKeys(fn ($h) => [$h->weekday => [substr($h->start_time, 0, 5), substr($h->end_time, 0, 5)]]);
        $default = $hours->isEmpty();
        $out = [];
        for ($day = Carbon::parse($from, $user->timezone); $day->toDateString() <= $to; $day->addDay()) {
            $date = $day->toDateString();
            $h = $default ? ($day->isWeekday() ? self::DEFAULT_HOURS : null) : ($hours[$day->dayOfWeek] ?? null);
            $out[$date] = $h && ! $user->awayOn($date)
                ? [Carbon::parse("$date {$h[0]}", $user->timezone)->timestamp, Carbon::parse("$date {$h[1]}", $user->timezone)->timestamp]
                : null;
        }

        return $out;
    }

    /**
     * Khoảng bận (timestamp) trong [$from, $to): sự kiện lịch không ẩn, có độ dài, chưa thành việc (như warnings) và khối giờ.
     *
     * @return array{events: array<int, array{0: int, 1: int}>, blocks: array<int, array{0: int, 1: int}>}
     */
    private function busyTimes(User $user, Carbon $from, Carbon $to): array
    {
        $span = fn ($rows) => $rows->map(fn ($r) => [$r->start_at->timestamp, $r->end_at->timestamp])->all();
        [$from, $to] = [$from->copy()->utc(), $to->copy()->utc()]; // cột lưu UTC

        return [
            'events' => $span(CalendarEvent::whereIn('source_id', $user->calendarSources()->select('id'))->whereNull('hidden_at')->whereNull('task_id')
                ->where('all_day', false)->whereColumn('end_at', '>', 'start_at')->where('start_at', '<', $to)->where('end_at', '>', $from)->get(['start_at', 'end_at'])),
            'blocks' => $span($user->timeBlocks()->whereHas('task', fn ($t) => $t->visibleTo($user))
                ->where('start_at', '<', $to)->where('end_at', '>', $from)->get(['start_at', 'end_at'])),
        ];
    }

    /** [$a, $b) trừ các khoảng $busy: phần còn trống. */
    public static function minus(int $a, int $b, array $busy): array
    {
        usort($busy, fn ($x, $y) => $x[0] <=> $y[0]);
        $free = [];
        foreach ($busy as [$s, $e]) {
            if ($e <= $a || $s >= $b) {
                continue;
            }
            $s > $a && $free[] = [$a, $s];
            $a = max($a, $e);
        }
        $a < $b && $free[] = [$a, $b];

        return $free;
    }

    private static function minutes(array $spans): int
    {
        return (int) array_sum(array_map(fn ($s) => intdiv($s[1] - $s[0], 60), $spans));
    }

    /** find_free_time: khoảng trống trong giờ làm việc từ bây giờ, dài ít nhất $min phút. */
    public function freeTime(User $user, string $from, string $to, int $min): array
    {
        $windows = $this->windows($user, $from, $to);
        $busy = $this->busyTimes($user, Carbon::parse($from, $user->timezone), Carbon::parse($to, $user->timezone)->addDay());
        $local = fn (int $t) => Carbon::createFromTimestamp($t, $user->timezone)->format('Y-m-d\TH:i');
        $slots = [];
        foreach (array_filter($windows) as [$a, $b]) {
            foreach (self::minus(max($a, now()->timestamp), $b, [...$busy['events'], ...$busy['blocks']]) as [$s, $e]) {
                if ($e - $s >= $min * 60) {
                    $slots[] = ['start' => $local($s), 'end' => $local($e), 'minutes' => intdiv($e - $s, 60)];
                }
            }
        }

        return ['slots' => $slots, 'days_off' => array_keys(array_filter($windows, fn ($w) => ! $w))];
    }

    /** get_workload: mỗi ngày giờ làm, giờ bận, khối đã xếp, ước tính việc đặt vào ngày chưa có khối, việc tới hạn, quá tải. */
    public function workload(User $user, string $from, string $to): array
    {
        $tz = $user->timezone;
        $start = Carbon::parse($from, $tz);
        $end = Carbon::parse($to, $tz)->addDay();
        $busy = $this->busyTimes($user, $start, $end);
        $mine = Task::visibleTo($user)->where('assignee_id', $user->id)->where('status', Task::TODO);
        $planned = (clone $mine)->where('is_milestone', false)->whereBetween('planned_on', [$from, $to])->withCount('timeBlocks')->get()
            ->filter(fn ($t) => ! $t->time_blocks_count)->groupBy(fn ($t) => $t->planned_on->toDateString());
        $due = (clone $mine)->where('due_at', '>=', $start->copy()->utc())->where('due_at', '<', $end->copy()->utc())->get(['id', 'due_at'])
            ->groupBy(fn ($t) => $t->due_at->copy()->tz($tz)->toDateString());

        $days = [];
        foreach ($this->windows($user, $from, $to) as $date => $w) {
            $working = $w ? intdiv($w[1] - $w[0], 60) : 0;
            // phút bận trong giờ làm việc, gộp chỗ chồng nhau: làm việc − bận = trống
            $taken = fn (array $spans) => $w ? $working - self::minutes(self::minus($w[0], $w[1], $spans)) : 0;
            $free = $working - $taken([...$busy['events'], ...$busy['blocks']]);
            $plannedMin = (int) collect($planned[$date] ?? [])->sum(fn ($t) => $t->estimate_minutes ?? 60); // 60 như cột Waiting của Planner
            $days[] = [
                'date' => $date,
                'working_minutes' => $working,
                'day_off' => ! $w, // không có giờ làm việc hoặc Out of office
                'meeting_minutes' => $taken($busy['events']),
                'time_block_minutes' => $taken($busy['blocks']),
                'planned_unscheduled_minutes' => $plannedMin,
                'free_minutes' => $free,
                'tasks_due' => count($due[$date] ?? []),
                'overloaded' => $w && $plannedMin > $free,
            ];
        }

        return $days;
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
                'route' => $t->project?->route_color ?? 4],
        ];
    }

    /**
     * Phần F (2026-11-05): sự kiện không có độ dài (DTEND = DTSTART hoặc không có DTEND, như hạn nộp của Moodle) là một mốc
     * hạn chứ không phải giờ bận: nằm ở hàng Due kèm giờ (`at`), không chiếm khối 1 giờ trên lưới, không nới khung giờ.
     * Gửi kèm địa điểm, tên môn, link (chỉ http/https) để hiện ngay trên lịch.
     */
    private function busy(CalendarEvent $e, CalendarSource $s, User $user): array
    {
        $point = $e->isPoint();
        $instant = $point && ! $e->all_day; // mốc hạn có giờ: hàng Due kèm `at`
        $local = $e->start_at->copy()->tz($user->timezone);

        return [
            'id' => 'ev'.$e->id,
            'title' => $e->title ?? 'Untitled event',
            'start' => $point ? $local->toDateString() : $e->start_at->toIso8601String(),
            'end' => $point ? null : $e->end_at->toIso8601String(),
            'allDay' => $point,
            'editable' => false,
            // 2026-11-07: sự kiện ẩn vẫn gửi (client lọc, "Show hidden" trong panel lịch)
            'extendedProps' => ['kind' => 'busy', 'eventId' => $e->id, 'converted' => (bool) $e->task, 'task' => $e->task?->id, 'point' => $point, 'hidden' => (bool) $e->hidden_at,
                'convertible' => $s->makesTasks(), // 2026-11-19: nguồn Event không Convert
                'code' => $this->short($s->name), 'route' => $this->color($s->color, $s->id), 'source' => $s->name, 'sourceCode' => (string) $s->id,
                'at' => $instant ? $local->format('H:i') : null, 'location' => $e->location, 'course' => $e->categories,
                'url' => $e->link(),
                'description' => $e->description ?: Html::plain($e->task?->description), 'organizer' => $e->organizer, 'attendees' => $e->attendees],
        ];
    }

    // ---------- Khối giờ (UC06.02, UC06.03) ----------

    public function create(User $user, Task $task, Carbon $start, Carbon $end): TimeBlock
    {
        // BR06.02: chỉ việc todo không phải mốc (không done)
        if ($task->status !== Task::TODO || $task->is_milestone) {
            throw ValidationException::withMessages(['task_id' => $task->is_milestone
                ? '“'.$task->title.'” is a milestone: a date to reach, it needs no time.'
                : 'Only open tasks in My tasks can get a time block.']);
        }
        // BR06.02: khối giờ thuộc người phụ trách việc (Biên tập sửa được việc người khác nhưng không xếp giờ thay họ)
        if ((int) $task->assignee_id !== $user->id) {
            throw ValidationException::withMessages(['task_id' => 'Only tasks assigned to you can get a time block.']);
        }
        $this->checkTimes($task, $user, $start, $end);
        // Đợt 17: khối đã qua hoặc trùng giờ một khối có sẵn của việc chỉ làm Planner lặp dòng
        if (! $end->isFuture()) {
            throw ValidationException::withMessages(['start' => 'This time has already passed. Pick a later time.']);
        }
        if ($task->timeBlocks()->where('start_at', '<', $end)->where('end_at', '>', $start)->exists()) {
            throw ValidationException::withMessages(['start' => 'This task already has a time block then.']);
        }

        return DB::transaction(function () use ($task, $user, $start, $end) {
            $block = $task->timeBlocks()->create(['user_id' => $user->id, 'start_at' => $start, 'end_at' => $end]);
            $task->update(['planned_on' => null]); // kế hoạch có giờ thắng kế hoạch theo ngày

            return $block;
        });
    }

    public function move(TimeBlock $block, Carbon $start, Carbon $end): TimeBlock
    {
        $this->checkTimes($block->task, $block->user, $start, $end);
        $block->update(['start_at' => $start, 'end_at' => $end]); // BR12.01: dời, đổi độ dài không ghi nhật ký

        return $block;
    }

    /** BR06.03: cảnh báo chồng giờ; BR06.04 'late' chỉ còn ở việc đã quá hạn, hoặc hạn bị dời sớm hơn sau khi đã có khối. */
    public function warnings(TimeBlock $block): array
    {
        $overlap = TimeBlock::where('user_id', $block->user_id)->whereKeyNot($block->id)
            ->where('start_at', '<', $block->end_at)->where('end_at', '>', $block->start_at)->exists()
            || CalendarEvent::whereHas('source', fn ($q) => $q->where('user_id', $block->user_id))->where('all_day', false)->whereNull('hidden_at')->whereNull('task_id') // sự kiện ẩn, đã thành việc không tính bận
                ->whereColumn('end_at', '>', 'start_at') // mốc hạn (không có độ dài) không phải giờ bận
                ->where('start_at', '<', $block->end_at)->where('end_at', '>', $block->start_at)->exists();
        $due = $block->task->due_at;

        return array_keys(array_filter(['overlap' => $overlap, 'late' => $due && $block->end_at->gt($due)]));
    }

    /** BR06.04 (chốt Q3 2026-11-07): khối phải kết thúc trước hạn; việc đã quá hạn thì cho xếp lại (kèm cảnh báo late). */
    private function checkTimes(Task $task, User $user, Carbon $start, Carbon $end): void
    {
        if (! $end->gt($start)) {
            throw ValidationException::withMessages(['end' => 'A time block has to end after it starts.']);
        }
        $due = $task->due_at;
        if ($due && $due->isFuture() && $end->gt($due)) {
            throw ValidationException::withMessages(['end' => 'This block ends after the due date ('.TaskDates::dueLabel($due, $user->timezone)
                .'). Plan it earlier or change the due date.']);
        }
    }

    // ---------- Hiển thị ----------

    /** Nhãn ngắn trên khối: chữ đầu của tên dự án hoặc nguồn lịch. */
    private function short(string $name): string
    {
        return Str::limit(strtok($name, ' ') ?: $name, 6, '');
    }

    /** Màu 1–6 của nguồn lịch (Calendar sources vẫn 6 màu); màu dự án đi qua Project::route_color (1–16). */
    private function color(?string $color, ?int $id = null): int
    {
        return in_array($color, ['1', '2', '3', '4', '5', '6'], true) ? (int) $color : ($id ? $id % 6 + 1 : 4);
    }
}
