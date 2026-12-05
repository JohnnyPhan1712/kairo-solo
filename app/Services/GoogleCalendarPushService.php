<?php

namespace App\Services;

use App\Models\GoogleConnection;
use App\Models\Task;
use App\Models\User;
use App\Support\TaskDates;
use Carbon\CarbonInterface;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Pool;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * 2026-11-27, Google Calendar hai chiều, chiều ra (thay Calendar export .ics): ghi **Due** của việc `todo` mình phụ trách lên lịch
 * chính Google. Planned (cả theo ngày lẫn khối giờ) không ghi: người dùng chốt chỉ hạn chót. Mỗi lần đối soát so tập mong muốn với
 * các sự kiện có dấu Kairo trên lịch rồi thêm, sửa, xóa; không có bảng ánh xạ. Sự kiện Kairo bị xóa ở Google thì tạo lại; bị sửa
 * ở Google (kéo, đổi tên) thì ghi đè lại theo Kairo: không đồng bộ ngược. Chỉ đụng sự kiện có dấu (`kairo` = khóa, `kairoApp` = 1 để lọc).
 */
class GoogleCalendarPushService
{
    const DAYS_BACK = 7;

    const DAYS_AHEAD = 90;

    const DUE_MINUTES = 15; // hạn có giờ: sự kiện ngắn kết thúc đúng giờ hạn (hạn là điểm cuối)

    const EVENTS = '/calendars/primary/events';

    const PARALLEL = 8; // lệnh gửi cùng lúc: 40 sự kiện hết khoảng 1–2 giây thay vì 40 lần nối nhau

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
        $token = $this->google->token($user, GoogleService::CALENDAR_WRITE_SCOPE);
        $have = $this->existing(GoogleCalendarService::request(Http::getFacadeRoot(), $token));
        $ops = [];
        foreach ($want as $key => $body) {
            $old = isset($have[$key]) ? array_shift($have[$key]) : null;
            if (! $old) {
                $ops[] = ['post', self::EVENTS, $body];
            } elseif (! $this->same($old, $body)) {
                $ops[] = ['put', self::EVENTS.'/'.rawurlencode($old['id']), $body];
            }
        }
        foreach ($have as $left) { // không còn mong muốn, hoặc bản trùng do hai lần đối soát chạy chồng
            foreach ($left as $old) {
                $ops[] = ['delete', self::EVENTS.'/'.rawurlencode($old['id']), []];
            }
        }
        $this->sendAll($token, $ops);

        return array_map(fn ($m) => count(array_filter($ops, fn ($op) => $op[0] === $m)), ['post', 'put', 'delete']);
    }

    /** @return array<string, array> khóa `due:{task}` => thân sự kiện Google */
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
            // chỉ có ngày: sự kiện cả ngày (hàng trên cùng của ngày đó, như hạn trong Google Tasks); có giờ: 15 phút kết thúc đúng giờ hạn
            $when = strlen($local) === 10
                ? ['start' => ['date' => $local], 'end' => ['date' => Carbon::parse($local)->addDay()->toDateString()]]
                : ['start' => $this->time($at->copy()->subMinutes(self::DUE_MINUTES), $tz), 'end' => $this->time($at, $tz)];
            $out["due:$t->id"] = $this->body("due:$t->id", 'Due: '.$t->title, $when, $t);
        }

        return $out;
    }

    private function body(string $key, string $title, array $when, Task $task): array
    {
        $body = $when + [
            'summary' => mb_substr($title, 0, 250),
            // APP_URL, không url(): request, job, lệnh cho cùng một link (khác thì băm đổi, sửa lại mọi sự kiện)
            'description' => 'Open in Kairo: '.rtrim((string) config('app.url'), '/').($task->project_id ? "/projects/$task->project_id" : '/my-tasks')."?task=$task->id",
            'transparency' => 'transparent', // hạn là mốc, không chiếm giờ: không chặn ai mời họp
            'reminders' => ['useDefault' => false], // Kairo đã tự nhắc (BR12.01, BR12.02)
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

    /**
     * Kairo luôn thắng (người dùng chốt 2026-11-27, không đồng bộ ngược): so cả nội dung đang có trên Google, không chỉ băm `h`, để
     * sự kiện bị kéo, đổi tên, sửa tay ở Google được trả về theo Kairo ở lần đối soát sau (chậm nhất mỗi giờ).
     */
    private function same(array $old, array $body): bool
    {
        // giờ so theo thời điểm (Google có thể trả múi giờ khác lúc ghi), ngày cả ngày so chuỗi
        $at = fn (array $t) => isset($t['date']) ? 'd'.$t['date'] : (isset($t['dateTime']) ? 't'.Carbon::parse($t['dateTime'])->getTimestamp() : '');

        return ($old['extendedProperties']['private']['h'] ?? '') === $body['extendedProperties']['private']['h']
            && ($old['summary'] ?? '') === $body['summary'] && ($old['description'] ?? '') === $body['description']
            && ($old['transparency'] ?? 'opaque') === $body['transparency']
            && $at($old['start'] ?? []) === $at($body['start']) && $at($old['end'] ?? []) === $at($body['end']);
    }

    /** Gửi các lệnh [method, path, body] song song (PARALLEL lệnh một lúc); lệnh nào lỗi thì báo sau khi cả nhóm xong. */
    private function sendAll(string $token, array $ops): void
    {
        foreach (array_chunk($ops, self::PARALLEL) as $chunk) {
            $results = Http::pool(fn (Pool $pool) => array_map(
                fn ($op) => GoogleCalendarService::request($pool, $token)->{$op[0]}($op[1], $op[2]), $chunk));
            foreach ($results as $i => $res) {
                if (! $res instanceof Response) {
                    throw new RuntimeException('Could not reach Google Calendar.');
                }
                // xóa sự kiện đã bị xóa ở Google (404, 410) coi như xong
                if ($res->failed() && ! ($chunk[$i][0] === 'delete' && in_array($res->status(), [404, 410], true))) {
                    throw new RuntimeException('Google Calendar refused the change ('.$res->status().').');
                }
            }
        }
    }
}
