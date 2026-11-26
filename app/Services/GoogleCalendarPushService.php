<?php

namespace App\Services;

use App\Models\GoogleConnection;
use App\Models\Task;
use App\Models\TimeBlock;
use App\Models\User;
use App\Support\TaskDates;
use Carbon\CarbonInterface;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Carbon;
use RuntimeException;

/**
 * 2026-11-27, Google Calendar hai chiều, chiều ra (thay Calendar export .ics): ghi Due của việc `todo` mình phụ trách và Planned có
 * giờ (khối giờ) lên lịch chính Google. Mỗi lần đối soát so tập mong muốn với các sự kiện có dấu Kairo trên lịch rồi thêm, sửa,
 * xóa; không có bảng ánh xạ. Sự kiện Kairo bị xóa ở Google thì tạo lại; bị sửa ở Google thì chỉ ghi đè khi nội dung ở Kairo đổi (băm `h`). Chỉ đụng sự kiện có dấu (`kairo` = khóa, `kairoApp` = 1 để lọc), không bao giờ sự
 * kiện của người dùng. Planned chỉ có ngày không ghi (người dùng chốt: sự kiện cả ngày cho mỗi việc làm rối lịch).
 */
class GoogleCalendarPushService
{
    const DAYS_BACK = 7;

    const DAYS_AHEAD = 90;

    const DUE_MINUTES = 15; // hạn có giờ: sự kiện ngắn tại hạn, như link export cũ

    const EVENTS = '/calendars/primary/events';

    public function __construct(private GoogleCalendarService $google) {}

    /** Người dùng đã bật ghi lịch và còn quyền ghi. */
    public function enabled(?GoogleConnection $c): bool
    {
        return $c && $c->push_calendar && ! $c->needs_reconnect && $c->allows(GoogleService::CALENDAR_WRITE_SCOPE);
    }

    /** Đưa lịch chính về đúng tập mong muốn; trả [thêm, sửa, xóa]. Tắt ghi lịch thì tập mong muốn rỗng (xóa hết sự kiện Kairo). */
    public function reconcile(User $user): array
    {
        // đọc lại kết nối: quan hệ đã nạp trên $user có thể cũ (vừa bật, tắt trong cùng request)
        $want = $this->enabled(GoogleConnection::where('user_id', $user->id)->first()) ? $this->desired($user) : [];
        $http = $this->google->client($user, GoogleService::CALENDAR_WRITE_SCOPE);
        $have = $this->existing($http);
        $counts = [0, 0, 0];
        foreach ($want as $key => $body) {
            $old = isset($have[$key]) ? array_shift($have[$key]) : null;
            if (! $old) {
                $this->send($http, 'post', self::EVENTS, $body);
                $counts[0]++;
            } elseif (($old['extendedProperties']['private']['h'] ?? '') !== $body['extendedProperties']['private']['h']) {
                $this->send($http, 'put', self::EVENTS.'/'.rawurlencode($old['id']), $body);
                $counts[1]++;
            }
        }
        foreach ($have as $left) { // không còn mong muốn, hoặc bản trùng do hai lần đối soát chạy chồng
            foreach ($left as $old) {
                $this->send($http, 'delete', self::EVENTS.'/'.rawurlencode($old['id']));
                $counts[2]++;
            }
        }

        return $counts;
    }

    /** @return array<string, array> khóa (`due:{task}`, `block:{khối}`) => thân sự kiện Google */
    public function desired(User $user): array
    {
        $tz = $user->timezone;
        [$from, $to] = [now()->subDays(self::DAYS_BACK), now()->addDays(self::DAYS_AHEAD)];
        $out = [];

        $due = Task::where('assignee_id', $user->id)->where('status', Task::TODO)->whereBetween('due_at', [$from, $to])->get(['id', 'title', 'due_at', 'project_id']);
        foreach ($due as $t) {
            $at = $t->due_at;
            if (! $at) {
                continue;
            }
            $local = TaskDates::formatDue($at, $tz);
            $when = strlen($local) === 10
                ? ['start' => ['date' => $local], 'end' => ['date' => Carbon::parse($local)->addDay()->toDateString()]] // hạn cả ngày
                : ['start' => $this->time($at, $tz), 'end' => $this->time($at->copy()->addMinutes(self::DUE_MINUTES), $tz)];
            $out["due:$t->id"] = $this->body("due:$t->id", 'Due: '.$t->title, $when, $t, 'transparent'); // hạn là mốc, không chiếm giờ
        }

        // Planned có giờ: giữ cả khi việc đã xong (giờ đã làm); việc trong Trash thì bỏ (whereHas bỏ việc đã xóa mềm)
        $blocks = TimeBlock::where('user_id', $user->id)->where('end_at', '>=', $from)->where('start_at', '<=', $to)
            ->whereHas('task')->with('task:id,title,project_id')->get();
        foreach ($blocks as $b) {
            $out["block:$b->id"] = $this->body("block:$b->id", $b->task->title, ['start' => $this->time($b->start_at, $tz), 'end' => $this->time($b->end_at, $tz)], $b->task, 'opaque');
        }

        return $out;
    }

    private function body(string $key, string $title, array $when, Task $task, string $transparency): array
    {
        $body = $when + [
            'summary' => mb_substr($title, 0, 250),
            // APP_URL, không url(): request, job, lệnh cho cùng một link (khác thì băm đổi, sửa lại mọi sự kiện)
            'description' => 'Open in Kairo: '.rtrim((string) config('app.url'), '/').($task->project_id ? "/projects/$task->project_id" : '/my-tasks')."?task=$task->id",
            'transparency' => $transparency, // opaque: người khác thấy mình bận
            'reminders' => ['useDefault' => false], // Kairo đã tự nhắc (BR36, BR37)
        ];
        $body['extendedProperties'] = ['private' => [GoogleCalendarService::MARK => $key, 'kairoApp' => '1', 'h' => md5(json_encode($body))]];

        return $body;
    }

    private function time(CarbonInterface $at, string $tz): array
    {
        return ['dateTime' => $at->copy()->tz($tz)->toRfc3339String(), 'timeZone' => $tz];
    }

    /** @return array<string, list<array>> sự kiện có dấu Kairo trên lịch chính, theo khóa */
    private function existing(PendingRequest $http): array
    {
        $have = [];
        $query = ['privateExtendedProperty' => 'kairoApp=1', 'maxResults' => 2500, 'timeMin' => now()->subDays(self::DAYS_BACK + 1)->toRfc3339String()];
        for ($page = 0, $token = null; $page < GoogleCalendarService::MAX_PAGES; $page++) {
            $res = $this->google->get($http, self::EVENTS, $query + ($token ? ['pageToken' => $token] : []));
            foreach ($res->json('items', []) as $ev) {
                $key = $ev['extendedProperties']['private'][GoogleCalendarService::MARK] ?? null;
                if ($key && ($ev['status'] ?? '') !== 'cancelled') {
                    $have[$key][] = $ev;
                }
            }
            if (! $token = $res->json('nextPageToken')) {
                return $have;
            }
        }
        throw new RuntimeException('Too many Kairo events in your Google Calendar to check.'); // thiếu trang thì thêm trùng
    }

    private function send(PendingRequest $http, string $method, string $path, array $body = []): void
    {
        try {
            $res = $http->{$method}($path, $body);
        } catch (ConnectionException) {
            throw new RuntimeException('Could not reach Google Calendar.');
        }
        // xóa sự kiện đã bị xóa ở Google (404, 410) coi như xong
        if ($res->failed() && ! ($method === 'delete' && in_array($res->status(), [404, 410], true))) {
            throw new RuntimeException('Google Calendar refused the change ('.$res->status().').');
        }
    }
}
