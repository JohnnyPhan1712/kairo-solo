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
 * Module Lập kế hoạch (UC25–UC27). Phụ trách: Khang. Dựng dữ liệu cho lưới planner/partials/grid (planner.js) và giữ luật
 * khối giờ: BR23 (chỉ việc todo không phải mốc, kết thúc sau bắt đầu), BR24 (cảnh báo), BR25 (chặn kết thúc sau hạn, 2026-11-07).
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
        $busy = CalendarEvent::whereIn('source_id', $sources->keys())->with('task:id,status,description')->get()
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

                    return ['title' => $e->title ?? 'Untitled event', 'start' => $local($e->start_at), 'end' => $deadline ? null : $local($e->end_at),
                        'all_day' => (bool) $e->all_day, 'deadline' => $deadline, 'source' => $e->source?->name, 'location' => $e->location];
                })->all(),
            'planned_tasks' => $mine()->whereBetween('planned_on', [$from->toDateString(), $to->copy()->subDay()->toDateString()])->get()->map($task)->all(),
            'due_tasks' => $mine()->where('due_at', '>=', $fromUtc)->where('due_at', '<', $toUtc)->orderBy('due_at')->get()->map($task)->all(),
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

    // ---------- Khối giờ (UC26, UC27) ----------

    public function create(User $user, Task $task, Carbon $start, Carbon $end): TimeBlock
    {
        // BR23: chỉ việc todo không phải mốc (không done)
        if ($task->status !== Task::TODO || $task->is_milestone) {
            throw ValidationException::withMessages(['task_id' => $task->is_milestone
                ? '“'.$task->title.'” is a milestone: a date to reach, it needs no time.'
                : 'Only open tasks in My tasks can get a time block.']);
        }
        // BR23: khối giờ thuộc người phụ trách việc (Biên tập sửa được việc người khác nhưng không xếp giờ thay họ)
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
        $block->update(['start_at' => $start, 'end_at' => $end]); // BR39: dời, đổi độ dài không ghi nhật ký

        return $block;
    }

    /** BR24: cảnh báo chồng giờ; BR25 'late' chỉ còn ở việc đã quá hạn, hoặc hạn bị dời sớm hơn sau khi đã có khối. */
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

    /** BR25 (chốt Q3 2026-11-07): khối phải kết thúc trước hạn; việc đã quá hạn thì cho xếp lại (kèm cảnh báo late). */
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
