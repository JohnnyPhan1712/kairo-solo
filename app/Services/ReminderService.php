<?php

namespace App\Services;

use App\Mail\NotificationMail;
use App\Models\ReminderLog;
use App\Models\Task;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

/**
 * Module Thông báo (UC11.01, UC11.02). Nhắc theo hạn (BR11.01), chỉ gửi ngoài lịch Do not disturb của người nhận (BR11.02, NFR06; Đợt 26
 * như Asana: trước đây theo giờ làm việc). Mọi phép tính giờ theo múi giờ của người đó, dữ liệu lưu và so sánh với CSDL ở UTC.
 */
class ReminderService
{
    /** mốc → cột bật tắt */
    const STAGES = ['week_before' => 'remind_week_before', 'day_before' => 'remind_day_before', 'hour_before' => 'remind_hour_before', 'at_due' => 'remind_at_due'];

    const HEADINGS = ['week_before' => 'Due in 7 days', 'day_before' => 'Due in 1 day', 'hour_before' => 'Due in 1 hour', 'at_due' => 'Due'];

    // ponytail: chỉ xét việc có hạn trong ±16 ngày quanh giờ chạy (mốc 7 ngày trước, gửi sớm có thể lùi tới 7 ngày nghỉ); nhắc bị lỡ lâu hơn thì bỏ
    const WINDOW_DAYS = 16;

    // ---------- Lúc được gửi (Do not disturb) ----------

    /**
     * Các khung được gửi của ngày $day (giờ địa phương của $user), theo Settings › Notifications › Do not disturb: cả ngày,
     * trừ khung "Do not notify me from … To …" (qua đêm hay giữa ngày) và trừ ngày nghỉ. Không có khung nào nếu ngày nghỉ.
     */
    public function windows(User $user, CarbonInterface $day): array
    {
        if (in_array($day->dayOfWeek, array_map('intval', $user->quiet_days ?? []), true)) {
            return [];
        }
        $all = [$day->copy()->startOfDay(), $day->copy()->endOfDay()];
        if (! $user->quiet_on) {
            return [$all];
        }
        $from = $day->copy()->setTimeFromTimeString($user->quiet_from ?? '17:00');
        $to = $day->copy()->setTimeFromTimeString($user->quiet_to ?? '09:00');

        return match (true) {
            $from > $to => [[$to, $from]], // qua đêm: không làm phiền từ 17:00 tới 09:00 hôm sau
            $from < $to => [[$all[0], $from], [$to, $all[1]]], // giữa ngày
            default => [$all],
        };
    }

    public function allowedAt(User $user, CarbonInterface $at): bool
    {
        $local = $at->copy()->tz($user->timezone);

        return collect($this->windows($user, $local))->contains(fn ($w) => $local >= $w[0] && $local <= $w[1]);
    }

    /**
     * Đưa $at ra khỏi lúc không làm phiền: $earlier thì lùi về cuối khung được gửi gần nhất (mốc trước hạn, BR11.01), không thì
     * chờ tới đầu khung kế tiếp (BR11.02). Đang được gửi thì giữ nguyên. Null nếu cả tuần đều là ngày nghỉ.
     */
    public function snap(User $user, CarbonInterface $at, bool $earlier): ?CarbonInterface
    {
        $local = $at->copy()->tz($user->timezone);
        foreach (range(0, 7) as $i) {
            $ws = $this->windows($user, $local->copy()->addDays($earlier ? -$i : $i));
            foreach ($earlier ? array_reverse($ws) : $ws as $w) {
                if ($earlier ? $w[0] <= $local : $w[1] >= $local) {
                    return $earlier ? $local->min($w[1]) : $local->max($w[0]);
                }
            }
        }

        return null;
    }

    /** Đầu ngày làm của $day theo Settings › Schedule (ngày không làm: 09:00): mốc của hạn chỉ có ngày, email Your day. */
    public function dayStart(User $user, CarbonInterface $day): CarbonInterface
    {
        return $day->copy()->setTimeFromTimeString($user->workingHours->firstWhere('weekday', $day->dayOfWeek)?->start_time ?? '09:00');
    }

    // ---------- Mốc nhắc ----------

    /**
     * Giờ gửi từng mốc của hạn $dueAt: mốc → [giờ gửi, hết hạn gửi sau lúc nào]. Mốc trước hạn không gửi nữa khi đã tới hạn.
     * Hạn chỉ có ngày (giây 59) coi là đầu ngày làm hôm đó và bỏ mốc 1 giờ trước (BR11.01). Mốc 7 ngày trước chỉ gửi khi còn hơn 6
     * ngày: việc tạo lúc hạn đã gần không nhận thư "Due in 7 days" sai.
     */
    public function sendTimes(User $user, CarbonInterface $dueAt): array
    {
        $due = $dueAt->copy()->tz($user->timezone);
        $dateOnly = $due->second === 59;
        if ($dateOnly) {
            $due = $this->dayStart($user, $due);
        }
        $times = [
            'week_before' => [$this->snap($user, $due->copy()->subDays(7), true), $due->copy()->subDays(6)],
            'day_before' => [$this->snap($user, $due->copy()->subDay(), true), $due],
            'hour_before' => $dateOnly ? null : [$this->snap($user, $due->copy()->subHour(), true), $due],
            'at_due' => [$this->snap($user, $due, false), null],
        ];

        return array_filter($times, fn ($t) => $t && $t[0]);
    }

    /** Việc còn mở có hạn của người dùng: todo (BR02.03, BR11.01), dự án chưa lưu trữ hay xóa (đã xóa thì Task đã vào Trash). */
    public function open(User $user)
    {
        return Task::where('assignee_id', $user->id)->where('status', Task::TODO)->whereNotNull('due_at')
            ->where(fn ($q) => $q->whereNull('project_id')->orWhereHas('project', fn ($p) => $p->whereNull('archived_at')));
    }

    /** Mốc đã tới giờ gửi mà chưa gửi: danh sách [task, stage]. */
    public function pending(User $user, CarbonInterface $now): array
    {
        $tasks = $this->open($user)->with('project:id,name')
            ->whereBetween('due_at', [$now->copy()->subDays(self::WINDOW_DAYS)->utc(), $now->copy()->addDays(self::WINDOW_DAYS)->utc()])->get();
        $logged = ReminderLog::where('user_id', $user->id)->whereIn('task_id', $tasks->modelKeys())->get()
            ->map(fn ($l) => "$l->task_id|$l->stage|{$l->due_at->timestamp}")->flip();
        $items = [];
        foreach ($tasks as $task) {
            foreach ($this->sendTimes($user, $task->due_at) as $stage => [$at, $until]) {
                if ($user->{self::STAGES[$stage]} && $at <= $now && (! $until || $now < $until) && ! $logged->has("$task->id|$stage|{$task->due_at->timestamp}")) {
                    $items[] = ['task' => $task, 'stage' => $stage];
                }
            }
        }

        return $items;
    }

    /** Gửi một email gom mọi nhắc đang chờ của $user; trả số nhắc đã gửi (UC11.02 bước 2). */
    public function send(User $user): int
    {
        $now = now()->startOfMinute(); // tính theo phút: chạy trễ vài giây không lỡ mốc cuối khung
        if (! $this->allowedAt($user, $now)) {
            return 0;
        }

        // Ghi log trước, cùng giao dịch với việc gửi: hai lần chạy chồng nhau không gửi trùng (khóa duy nhất), gửi lỗi thì
        // log hoàn lại và lần chạy sau thử lại (UC11.02 4a)
        return DB::transaction(function () use ($user, $now) {
            $sent = array_filter($this->pending($user, $now), fn ($i) => ReminderLog::insertOrIgnore([
                'task_id' => $i['task']->id, 'user_id' => $user->id, 'stage' => $i['stage'],
                'due_at' => $i['task']->due_at->format('Y-m-d H:i:s'), 'sent_at' => $now->format('Y-m-d H:i:s'),
            ]) === 1);
            if (! $sent) {
                return 0;
            }
            $groups = [];
            foreach (self::HEADINGS as $stage => $heading) {
                foreach ($sent as $i) {
                    if ($i['stage'] === $stage) {
                        $groups[$heading][] = $this->line($i['task'], $user->timezone);
                    }
                }
            }
            $titles = array_unique(array_map(fn ($i) => $i['task']->title, $sent));
            Mail::to($user)->send(new NotificationMail('reminders', count($titles) === 1 ? 'Reminder: '.reset($titles) : 'Reminder: '.count($titles).' tasks', ['name' => $user->name, 'groups' => $groups]));

            return count($sent);
        });
    }

    /** "Essay (Team), Thu Nov 5, 18:00"; hạn chỉ có ngày thì không có giờ. */
    public function line(Task $task, string $tz): string
    {
        $due = $task->due_at->copy()->tz($tz);

        return $task->title.($task->project ? " ({$task->project->name})" : '').', '.$due->format($due->second === 59 ? 'D M j' : 'D M j, H:i');
    }
}
