<?php

namespace App\Support;

use App\Models\Task;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Validation\ValidationException;

/**
 * Ngày của việc (tách từ TaskService, rà soát H2). Giao diện dùng '' | 'YYYY-MM-DD' | 'YYYY-MM-DDTHH:MM' theo múi giờ người
 * dùng; lưu due_at theo UTC, hạn không có giờ lưu 23:59:59 giờ địa phương (giây 59 là dấu "không có giờ").
 */
class TaskDates
{
    /**
     * Đợt 9, kiểu lặp như mục Repeats của Asana: daily | weekly:<thứ,...> (0 = CN ... 6 = T7) | monthly (cùng ngày) |
     * yearly | periodic:<n> (n ngày sau khi xong).
     */
    const REPEAT_RULE = '/^(daily|monthly|yearly|weekly:[0-6](,[0-6]){0,6}|periodic:([1-9]\d{0,2}))$/';

    public static function parseDue(?string $due, string $tz): ?Carbon
    {
        if (! $due) {
            return null;
        }
        $local = strlen($due) === 10 ? Carbon::parse("$due 23:59:59", $tz) : Carbon::parse($due, $tz)->second(0);

        return $local->utc();
    }

    public static function formatDue(?Carbon $dueAt, string $tz): string
    {
        $local = $dueAt?->copy()->tz($tz);

        return ! $local ? '' : ($local->second === 59 ? $local->toDateString() : $local->format('Y-m-d\TH:i'));
    }

    /** "Nov 9, 00:00" (hạn cả ngày: "Nov 9"; khác năm thì thêm năm) theo múi giờ người dùng. */
    public static function dueLabel(Carbon $dueAt, string $tz): string
    {
        $due = self::formatDue($dueAt, $tz);
        $local = Carbon::parse(substr($due, 0, 10));

        return $local->format($local->year === now($tz)->year ? 'M j' : 'M j, Y').(strlen($due) > 10 ? ', '.substr($due, 11) : '');
    }

    /** Ngày bắt đầu kèm giờ (nếu có) dạng Y-m-d[THH:MM]; $date thay ngày của việc (dời theo việc phụ thuộc). */
    public static function formatStart(Task $t, ?string $date = null): ?string
    {
        $date ??= $t->start_date?->toDateString();

        return $date ? $date.($t->start_time ? 'T'.substr($t->start_time, 0, 5) : '') : null;
    }

    /**
     * BR06, BR07: ngày bắt đầu (kèm giờ bắt đầu tùy chọn, Đợt 9) chỉ khi có hạn, không sau ngày hạn; tự bỏ khi hạn đổi làm
     * nó vô nghĩa. Lặp lại (Đợt 9) cần hạn: bỏ hạn thì bỏ lặp.
     */
    public static function setDates(Task $task, User $user, array $data): void
    {
        if (array_key_exists('due', $data)) {
            $task->due_at = self::parseDue($data['due'], $user->timezone);
        }
        if (array_key_exists('repeat', $data)) {
            if ($data['repeat'] && ! $task->due_at) {
                self::fail('repeat', 'Set a due date before making the task repeat.');
            }
            $task->repeat = $data['repeat'] ?: null;
        }
        if (! $task->due_at) {
            $task->repeat = null;
        }
        $setStart = array_key_exists('start_date', $data) && $data['start_date'];
        if (array_key_exists('start_date', $data)) {
            [$day, $time] = array_pad(explode('T', (string) $data['start_date']), 2, null);
            $task->start_date = $day ?: null;
            $task->start_time = $day && $time ? $time : null;
        }
        if (! $task->start_date) {
            $task->start_time = null;

            return;
        }

        $dueDay = $task->due_at?->copy()->tz($user->timezone)->toDateString();
        $start = $task->start_date->toDateString();
        $problem = match (true) {
            $task->is_milestone => 'Milestones have no start date.',
            ! $dueDay => 'Set a due date before a start date.',
            $start > $dueDay => 'The start date must not be after the due date.',
            default => null,
        };
        if ($problem && $setStart) {
            self::fail('start_date', $problem);
        }
        if ($problem || $start === $dueDay) {
            $task->start_date = null; // hạn bị dời, bị xóa, thành mốc hoặc trùng ngày hạn
            $task->start_time = null;
        }
    }

    /**
     * Thời lượng ước tính (của việc: ai sửa được việc thì đặt được, cột khóa được bằng Field access ở TaskService, G4
     * 2026-11-29; mốc không có) và BR23 mở rộng (2026-11-07): chỉ việc todo, không phải mốc, mình phụ trách mới có ngày kế
     * hoạch; ngày đó (00:00 theo múi giờ người dùng) phải trước hạn, trừ việc đã quá hạn. Chỉ người phụ trách đặt hoặc bỏ.
     */
    public static function setPlanned(Task $task, User $user, array $data): void
    {
        if (array_key_exists('estimate', $data) && $data['estimate'] !== $task->estimate_minutes) {
            if ($task->is_milestone && $data['estimate']) {
                self::fail('estimate', 'Milestones have no estimate.');
            }
            $task->estimate_minutes = $data['estimate'];
        }
        $planned = ($data['planned'] ?? null) ?: null;
        if (! array_key_exists('planned', $data) || $planned === $task->planned_on?->toDateString()) {
            return; // không đổi thì không xét (gửi lại ngày cũ khi hạn đã dời sớm hơn vẫn qua)
        }
        // Kế hoạch ngày là của người phụ trách: người khác không đặt, không bỏ (hệ thống tự bỏ khi giao lại, thành mốc, tạo khối)
        if ((int) $task->assignee_id !== $user->id) {
            self::fail('planned', 'Only open tasks assigned to you can be planned.');
        }
        if ($planned) {
            if ($task->status !== Task::TODO || $task->is_milestone) {
                self::fail('planned', 'Only open tasks assigned to you can be planned.');
            }
            $due = $task->due_at;
            if ($due && $due->isFuture() && Carbon::parse($data['planned'], $user->timezone)->gte($due)) {
                self::fail('planned', 'Plan it before the due date ('.self::dueLabel($due, $user->timezone).').');
            }
        }
        $task->planned_on = $data['planned'];
    }

    private static function fail(string $key, string $message): never
    {
        throw ValidationException::withMessages([$key => $message]);
    }
}
