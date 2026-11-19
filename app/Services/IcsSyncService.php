<?php

namespace App\Services;

use App\Models\CalendarEvent;
use App\Models\CalendarSource;
use App\Models\Task;
use App\Models\User;
use DateTimeZone;
use GuzzleHttp\Exception\TransferException;
use GuzzleHttp\Psr7\Uri;
use GuzzleHttp\Psr7\UriResolver;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Sabre\VObject\Reader;
use Throwable;

/**
 * Module Nguồn lịch .ics (UC28–UC30). Phụ trách: Khang. Tải link .ics an toàn (NFR04), phân tích bằng sabre/vobject,
 * đồng bộ sự kiện trong một giao dịch (BR31), nguồn course tạo việc cho sự kiện mới (BR32), chuyển sự kiện thành việc (UC30).
 * Lỗi chỉ nêu tên máy chủ, không bao giờ nêu hay ghi log link (NFR05).
 */
class IcsSyncService
{
    const TIMEOUT = 10;              // giây (NFR04)
    const MAX_BYTES = 5 * 1024 * 1024;
    const MAX_REDIRECTS = 3;
    const DAYS_BACK = 7;             // BR31
    const DAYS_AHEAD = 90;

    public function __construct(private TaskService $tasks, private AuditService $audit) {}

    // ---------- Thêm nguồn, đồng bộ (UC28, UC29) ----------

    /** UC28: tải thử trước; lỗi thì ném RuntimeException (thông báo chỉ có tên máy chủ), không lưu gì. */
    public function add(User $user, array $data): CalendarSource
    {
        $events = $this->parse($this->fetch($data['url']), $user->timezone);

        return DB::transaction(function () use ($user, $data, $events) {
            $source = $user->calendarSources()->create($data);
            $this->store($source, $events);

            return $source;
        });
    }

    /** UC29: lỗi thì giữ nguyên sự kiện cũ, chỉ ghi last_error (BR31, NFR08). */
    public function sync(CalendarSource $source): bool
    {
        try {
            $this->store($source, $this->parse($this->fetch($source->url), $source->user->timezone));

            return true;
        } catch (RuntimeException $e) {
            $source->update(['last_error' => $e->getMessage().' Your earlier events are kept.']); // UC29 2a–3a
        } catch (Throwable) {
            // Không report(): thông báo của thư viện có thể chứa link (NFR05)
            $source->update(['last_error' => 'Syncing '.$this->host($source->url).' failed. Your earlier events are kept.']);
        }

        return false;
    }

    public function host(string $url): string
    {
        return (string) parse_url($url, PHP_URL_HOST);
    }

    /**
     * NFR04: chỉ http, https; chặn địa chỉ nội bộ, loopback kể cả sau chuyển hướng (tự theo từng bước và kiểm lại);
     * ghim IP đã kiểm tra để DNS không đổi giữa lúc kiểm và lúc tải.
     */
    public function fetch(string $url): string
    {
        for ($hop = 0; $hop <= self::MAX_REDIRECTS; $hop++) {
            $parts = parse_url($url);
            $host = trim($parts['host'] ?? '', '[]');
            if (! in_array(strtolower($parts['scheme'] ?? ''), ['http', 'https']) || $host === '') {
                throw new RuntimeException('Use an http or https link to an .ics file.');
            }
            // ponytail: chỉ IPv4 (gethostbynamel); máy chủ chỉ có IPv6 thì báo không tìm thấy
            $ips = filter_var($host, FILTER_VALIDATE_IP) ? [$host] : (gethostbynamel($host) ?: []);
            if (! $ips) {
                throw new RuntimeException("Kairo could not find $host. Check the link.");
            }
            foreach ($ips as $ip) {
                if (! filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
                    throw new RuntimeException("$host points to a private network address, so Kairo will not load it.");
                }
            }
            $port = $parts['port'] ?? (strtolower($parts['scheme']) === 'https' ? 443 : 80);

            $tooBig = false;
            try {
                // progress trả true thì Guzzle dừng tải: chặn file quá 5 MB kể cả khi máy chủ không báo Content-Length
                $res = Http::timeout(self::TIMEOUT)->connectTimeout(self::TIMEOUT)->withoutRedirecting()->withOptions([
                    'curl' => [CURLOPT_RESOLVE => ["$host:$port:{$ips[0]}"]],
                    'progress' => function ($total, $done) use (&$tooBig) { return $tooBig = $done > self::MAX_BYTES; },
                ])->get($url);
            } catch (ConnectionException|TransferException) {
                throw new RuntimeException($tooBig ? "The calendar from $host is larger than 5 MB." : "Kairo could not connect to $host. Check the link, or try again later.");
            }
            if ($res->redirect() && $res->header('Location')) {
                $url = (string) UriResolver::resolve(new Uri($url), new Uri($res->header('Location')));

                continue;
            }
            if (! $res->successful()) {
                throw new RuntimeException("$host answered with error {$res->status()}.");
            }

            $data = $res->body();
            if (strlen($data) > self::MAX_BYTES) {
                throw new RuntimeException("The calendar from $host is larger than 5 MB.");
            }
            if (! str_starts_with(ltrim($data, "\xEF\xBB\xBF \t\r\n"), 'BEGIN:VCALENDAR')) {
                throw new RuntimeException("The response from $host is not an iCalendar file.");
            }

            return $data;
        }

        throw new RuntimeException("$host redirects too many times.");
    }

    /**
     * BR31, NFR06: mở rộng sự kiện lặp trong 7 ngày trước đến 90 ngày sau, bỏ EXDATE, STATUS:CANCELLED; trùng
     * (UID, RECURRENCE-ID) thì giữ bản có mô tả. Trả về [khóa => thuộc tính calendar_events].
     */
    public function parse(string $ics, string $tz): array
    {
        $zone = new DateTimeZone($tz);
        $today = now($tz)->startOfDay();
        try {
            $cal = Reader::read($ics, Reader::OPTION_FORGIVING)
                ->expand($today->copy()->subDays(self::DAYS_BACK), $today->copy()->addDays(self::DAYS_AHEAD + 1), $zone);
        } catch (Throwable) {
            throw new RuntimeException('This iCalendar file could not be read.');
        }

        $events = [];
        foreach ($cal->VEVENT ?? [] as $ev) {
            if (! isset($ev->DTSTART, $ev->UID) || strtoupper((string) $ev->STATUS) === 'CANCELLED') {
                continue;
            }
            $start = Carbon::instance($ev->DTSTART->getDateTime($zone));
            $end = isset($ev->DTEND) ? Carbon::instance($ev->DTEND->getDateTime($zone))
                : (isset($ev->DURATION) ? $start->copy()->add($ev->DURATION->getDateInterval()) : null);
            $rid = isset($ev->{'RECURRENCE-ID'}) ? $ev->{'RECURRENCE-ID'}->getDateTime()->setTimezone(new DateTimeZone('UTC'))->format('Ymd\THis\Z') : '';
            $row = [
                'uid' => Str::limit((string) $ev->UID, 255, ''),
                'recurrence_id' => $rid,
                'title' => self::text($ev->SUMMARY, 255),
                'start_at' => $start->utc(),
                'end_at' => $end?->utc(),
                // BR32: DTSTART kiểu DATE hoặc dài từ 24 giờ trở lên là sự kiện cả ngày
                'all_day' => ! $ev->DTSTART->hasTime() || ($end && $start->diffInHours($end) >= 24),
                'description' => self::text($ev->DESCRIPTION),
            ] + $this->details($ev);
            $key = $row['uid']."\n".$rid;
            if (! isset($events[$key]) || (! $events[$key]['description'] && $row['description'])) {
                $events[$key] = $row;
            }
        }

        return $events;
    }

    /**
     * Chữ của một thuộc tính: Moodle để nguyên thực thể HTML trong link (`&amp;` ở mục "Links:") nên giải mã một lần; giao
     * diện luôn escape khi in. $max = null là cột text (chừa chỗ cho dòng Location, Link, Course khi Convert).
     */
    private static function text($prop, ?int $max = null): ?string
    {
        $s = trim(html_entity_decode((string) $prop, ENT_QUOTES | ENT_HTML5, 'UTF-8'));

        return ($max ? Str::limit($s, $max, '') : mb_strcut($s, 0, 60000)) ?: null;
    }

    /**
     * LOCATION, URL (Moodle: link bài nộp), CATEGORIES (Moodle: tên môn), ORGANIZER, ATTENDEE (chỉ tên hoặc email).
     * URL chỉ giữ http/https và không cắt (link cắt dở là link hỏng). VALARM không lưu: Kairo nhắc theo BR36, BR37.
     */
    private function details($ev): array
    {
        $person = function ($p) {
            $email = preg_replace('/^mailto:/i', '', trim((string) $p));

            return trim((string) ($p['CN'] ?? '')) ?: $email;
        };
        $url = trim((string) $ev->URL);
        $safe = preg_match('#^https?://[^\s]+$#i', $url) && strlen($url) <= 2048;
        $cats = collect($ev->select('CATEGORIES'))->flatMap(fn ($c) => $c->getParts())->map(fn ($c) => trim($c))->filter()->unique();

        return [
            'location' => self::text($ev->LOCATION, 255),
            'url' => $safe ? $url : null,
            'categories' => self::text($cats->implode(', '), 255),
            'organizer' => isset($ev->ORGANIZER) ? self::text($person($ev->ORGANIZER), 255) : null,
            'attendees' => self::text(collect($ev->select('ATTENDEE'))->map($person)->filter()->unique()->implode(', '), 1000),
        ];
    }

    /**
     * UC29 bước 5–7: cập nhật theo (nguồn, UID, recurrence_id), thêm mới, xóa sự kiện không còn kèm mục Inbox của nó
     * (hệ thống xóa: không vào Trash của ai, bị dọn sau 30 ngày); việc đã chuyển vẫn giữ.
     */
    private function store(CalendarSource $source, array $events): void
    {
        $user = $source->user;
        // Đợt 15: sự kiện bị lọc coi như không có trong file (đã có thì xóa cùng mục Inbox của nó, việc đã chuyển vẫn giữ)
        // Đợt 26: only_words giữ lại sự kiện chứa cụm, rồi skip_words loại tiếp; cùng đường code
        $events = array_filter($events, fn ($row) => $source->keeps($row['title']) && ! $source->skips($row['title']));
        DB::transaction(function () use ($source, $events, $user) {
            $old = $source->events()->get()->keyBy(fn ($e) => $e->uid."\n".$e->recurrence_id);
            $today = now($user->timezone)->startOfDay();
            foreach ($events as $key => $row) {
                if ($event = $old->pull($key)) {
                    $before = $event->only('title', 'description');
                    $event->update($row);
                    $this->follow($event, $before);

                    continue;
                }
                $event = $source->events()->create($row);
                // BR32 (rà soát N1): nguồn Task đưa mọi sự kiện mới từ hôm nay trở đi vào thẳng My tasks, kể cả sự kiện có độ
                // dài; nguồn Event không tự tạo việc. Đợt 26: đã có việc đang mở trùng tên thì gắn vào đó, không tạo thêm
                if ($source->makesTasks() && $event->start_at->gte($today)) {
                    $task = $this->openTwin($event, $user) ?? $this->makeTask($event, $user);
                    $event->update(['task_id' => $task->id]);
                }
            }
            // Sự kiện còn trong khoảng mà không có trong file là đã bị xóa ở nguồn; sự kiện trôi qua 7 ngày trước thì mục Inbox ở lại.
            // Rà soát N1: đồng bộ không còn tạo mục Inbox; phần này dọn mục Inbox do lịch tạo từ trước
            $from = $today->copy()->subDays(self::DAYS_BACK);
            $gone = Task::where('status', Task::INBOX)->where('source', 'ics') // L1: chỉ mục do lịch sinh ra
                ->whereIn('id', $old->filter(fn ($e) => $e->start_at->gte($from))->pluck('task_id')->filter())->get();
            $this->audit->as(null, fn () => $this->audit->batch(fn () => $gone->each->delete()));
            CalendarEvent::whereKey($old->pluck('id'))->delete();
            $source->update(['last_synced_at' => now(), 'last_error' => null]);
        });
    }

    /**
     * 2026-11-05: dọn dữ liệu cũ trước khi có giải mã thực thể HTML. Mục còn ở Inbox mà tiêu đề/mô tả vẫn y như bản cũ của sự
     * kiện, và bản mới chỉ khác ở chỗ giải mã (`&amp;` thành `&`), thì nhận bản đã giải mã. Mọi thay đổi khác của nguồn không
     * chép sang: mục Inbox là bản sao độc lập (BR32).
     */
    private function follow(CalendarEvent $event, array $before): void
    {
        $task = $event->task;
        if (! $task || $task->status !== Task::INBOX) {
            return;
        }
        foreach (['title', 'description'] as $k) {
            $was = $before[$k];
            if ($was !== null && $task->$k === $was && $event->$k !== $was && self::text($was) === $event->$k) {
                $task->$k = $event->$k;
            }
        }
        if ($task->isDirty()) {
            $this->audit->as(null, fn () => $task->save());
        }
    }

    // ---------- Chuyển sự kiện thành việc (UC30) ----------

    /** Trả [việc, có tạo mới không]. Đã có việc: mở việc đó (3a), còn ở Inbox thì chuyển sang todo (3b); đã xóa thì tạo mới (3c). */
    public function convert(CalendarEvent $event, User $user): array
    {
        $task = $event->task; // việc trong Trash không được tính; rà soát N1: mọi sự kiện Convert được, kể cả sự kiện có độ dài
        // 2026-11-19: sự kiện của nguồn Event chỉ là giờ bận; việc đã chuyển từ trước vẫn mở được
        if (! $task && ! $event->source->makesTasks()) {
            throw ValidationException::withMessages(['event' => 'Events from an Event calendar are busy time only. Change the calendar to Task in Settings › Integrations to turn its events into tasks.']);
        }
        // Đợt 26: chưa có việc mà có việc đang mở trùng tên thì gắn vào đó
        if (! $task && $task = $this->openTwin($event, $user, inbox: true)) {
            $event->update(['task_id' => $task->id]);
        }
        if ($task) {
            $task->status === Task::INBOX && $this->tasks->setStatus($task, $user, 'convert');

            return [$task, false];
        }

        return DB::transaction(fn () => [$this->makeTask($event, $user), true]);
    }

    /**
     * Việc vào thẳng My tasks (todo) từ sự kiện, gắn vào sự kiện. BR32: tiêu đề, mô tả; bản sao độc lập.
     * Sự kiện không độ dài: hạn là lúc đó (cả ngày: cả ngày đó theo múi giờ người dùng).
     * 2026-11-19, sự kiện có độ dài (buổi học) như Convert của SP: ước lượng = độ dài, khối giờ đúng giờ sự kiện (nằm dưới đồng hồ
     * ở Planner, thay khối bận của sự kiện), ngày bắt đầu = lúc bắt đầu (BR07 bỏ khi cùng ngày với hạn), hạn = lúc kết thúc để
     * khối không kết thúc sau hạn (BR25). Khối chỉ tạo khi chưa hết giờ, như mọi khối mới.
     */
    private function makeTask(CalendarEvent $event, User $user): Task
    {
        $tz = $user->timezone;
        $local = $event->start_at->copy()->tz($tz);
        $mins = $event->isPoint() ? 0 : (int) $event->start_at->diffInMinutes($event->end_at);
        $data = ['title' => $event->title ?? 'Untitled event', 'description' => $this->tasks->withEventDetails($event->description, $event)];
        if ($mins > 0 && $mins <= 24 * 60) {
            $data += ['due' => $event->end_at->copy()->tz($tz)->format('Y-m-d\TH:i'), 'start_date' => $local->format('Y-m-d\TH:i'), 'estimate' => $mins];
        } else {
            $data['due'] = $event->all_day ? $local->toDateString() : $local->format('Y-m-d\TH:i');
        }
        $task = $this->tasks->create($user, $data);
        $task->forceFill(['source' => 'ics', 'source_ref' => "$event->source_id:$event->uid:$event->recurrence_id"])->save();
        if (isset($data['estimate']) && $event->end_at->isFuture()) {
            $task->timeBlocks()->create(['user_id' => $user->id, 'start_at' => $event->start_at, 'end_at' => $event->end_at]);
        }
        $event->update(['task_id' => $task->id]);

        return $task;
    }

    /**
     * Đợt 26: việc cá nhân đang mở của họ trùng tiêu đề sự kiện, so sau trim, không phân biệt hoa thường.
     * Rà soát L1: không nhận việc dự án (kể cả chờ Accept). Đồng bộ chỉ nhận việc đã ở todo; $inbox (Convert, người dùng
     * tự bấm) nhận cả mục Inbox cá nhân vì mục đó sang todo ngay sau đó.
     */
    private function openTwin(CalendarEvent $event, User $user, bool $inbox = false): ?Task
    {
        $title = mb_strtolower(trim($event->title ?? 'Untitled event'));

        // task_id của sự kiện là duy nhất: việc đã gắn với sự kiện khác (buổi lặp lại cùng tên) không nhận thêm
        return Task::where('assignee_id', $user->id)->whereNull('project_id')->whereDoesntHave('calendarEvent')
            ->whereIn('status', $inbox ? [Task::TODO, Task::INBOX] : [Task::TODO])
            ->whereRaw('LOWER(TRIM(title)) = ?', [$title])->first();
    }
}
