<?php

namespace App\Services;

use App\Models\CalendarEvent;
use App\Models\CalendarSource;
use App\Models\InboxNotification;
use App\Models\ProjectMeeting;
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
 * Module Nguồn lịch .ics (UC09.01–UC09.03). Phụ trách: Khang. Tải link .ics an toàn (NFR04), phân tích bằng sabre/vobject,
 * đồng bộ sự kiện trong một giao dịch (BR09.01), nguồn course tạo việc cho sự kiện mới (BR09.03), chuyển sự kiện thành việc (UC09.03).
 * Lỗi chỉ nêu tên máy chủ, không bao giờ nêu hay ghi log link (NFR05).
 */
class IcsSyncService
{
    const TIMEOUT = 10;              // giây (NFR04)

    const MAX_BYTES = 5 * 1024 * 1024;

    const MAX_REDIRECTS = 3;

    const DAYS_BACK = 7;             // BR09.01

    const DAYS_AHEAD = 90;

    const BATCH_TITLES = 5;          // dòng gộp calendar_batch ở Inbox chỉ kể tên vài việc đầu

    /** Bước 15 Meeting: link phòng họp trực tuyến (Meet, Zoom, Teams) trong URL, LOCATION, DESCRIPTION. */
    const CALL_LINK = '#https://(?:[a-z0-9-]+\.)*(?:meet\.google\.com|zoom\.us|teams\.microsoft\.com|teams\.live\.com)/[^\s<>"\'\\\\]+#i';

    public function __construct(private TaskService $tasks, private GoogleCalendarService $google) {}

    // ---------- Thêm nguồn, đồng bộ (UC09.01, UC09.02) ----------

    /**
     * UC09.01: tải thử trước; lỗi thì ném RuntimeException (thông báo chỉ có tên máy chủ), không lưu gì. 2026-11-27: nguồn Google
     * (`google_calendar_id`, chọn từ danh sách lịch) đọc qua Calendar API; một lịch Google chỉ thêm một lần, dù bằng link iCal hay API.
     */
    public function add(User $user, array $data): CalendarSource
    {
        $google = $data['google_calendar_id'] ?? null;
        $id = $google !== null ? mb_strtolower($google) : self::googleId($data['url']);
        // link mã hóa (NFR05) nên so trong PHP; mỗi người ít nguồn
        $same = $user->calendarSources()->get()->first(fn (CalendarSource $s) => ($google === null && trim((string) $s->url) === trim($data['url']))
            || ($id !== null && self::calendarId($s) === $id));
        if ($same) {
            throw new RuntimeException("This calendar is already added as ‘{$same->name}’.");
        }
        $push = $user->googleConnection;
        if ($google === null && $id !== null && $push?->push_calendar && $id === mb_strtolower($push->email)) {
            throw new RuntimeException('Kairo writes your schedule to this calendar. Add it from My Google calendars instead, so Kairo does not read its own events back.');
        }
        if ($google !== null) {
            if (! collect($this->google->calendars($user))->contains('id', $google)) {
                throw new RuntimeException('This Google calendar is not in your calendar list.');
            }
            $data['url'] = null;
            $events = $this->google->events($user, $google);
        } else {
            $events = $this->parse($this->fetch($data['url']), $user->timezone, self::owners($data['url'], $user));
        }

        return DB::transaction(function () use ($user, $data, $events) {
            $source = $user->calendarSources()->create($data);
            $this->store($source, $events);

            return $source;
        });
    }

    /** UC09.02: lỗi thì giữ nguyên sự kiện cũ, chỉ ghi last_error (BR09.01, NFR08). */
    public function sync(CalendarSource $source): bool
    {
        try {
            $this->store($source, $source->google_calendar_id
                ? $this->google->events($source->user, $source->google_calendar_id)
                : $this->parse($this->fetch($source->url), $source->user->timezone, self::owners($source->url, $source->user)));

            return true;
        } catch (RuntimeException $e) {
            $source->update(['last_error' => $e->getMessage().' Your earlier events are kept.']); // UC09.02 2a–3a
        } catch (Throwable) {
            // Không report(): thông báo của thư viện có thể chứa link (NFR05)
            $source->update(['last_error' => 'Syncing '.$this->host($source).' failed. Your earlier events are kept.']);
        }

        return false;
    }

    /**
     * 2026-11-27: nguồn link iCal của Google chuyển sang đọc qua Calendar API tại chỗ. `iCalUID` của API trùng UID của file nên
     * sự kiện cũ khớp khóa, giữ nguyên dòng (đã ẩn, việc đã tạo, meeting đã ghép). Đọc thử trước: lỗi thì không đổi gì.
     */
    public function switchToGoogle(CalendarSource $source, ?array $calendars = null): void
    {
        $id = $source->google_calendar_id ? null : self::googleId($source->url);
        $calendar = $id === null ? null : collect($calendars ?? $this->google->calendars($source->user))->first(fn ($c) => mb_strtolower($c['id']) === $id);
        if (! $calendar) {
            throw new RuntimeException('This calendar is not in the calendar list of the Google account connected in Settings › Integrations.');
        }
        $events = $this->google->events($source->user, $calendar['id']);
        DB::transaction(function () use ($source, $calendar, $events) {
            $source->update(['google_calendar_id' => $calendar['id'], 'url' => null]);
            $this->store($source, $events);
        });
    }

    /** Tên hiện cho nguồn (NFR05: chỉ tên máy chủ, không bao giờ link). */
    public function host(CalendarSource $source): string
    {
        return $source->google_calendar_id ? 'Google Calendar' : (string) parse_url((string) $source->url, PHP_URL_HOST);
    }

    /** 2026-11-27: id lịch Google trong link iCal bí mật (`calendar.google.com/calendar/ical/<id>/private-…/basic.ics`); link khác: null. */
    public static function googleId(?string $url): ?string
    {
        $host = strtolower((string) parse_url((string) $url, PHP_URL_HOST));
        if ($host !== 'google.com' && ! str_ends_with($host, '.google.com')) {
            return null;
        }
        $parts = explode('/', (string) parse_url((string) $url, PHP_URL_PATH));
        $at = array_search('ical', $parts, true);

        return $at !== false && ($parts[$at + 1] ?? '') !== '' ? mb_strtolower(urldecode($parts[$at + 1])) : null;
    }

    /** Id lịch Google của một nguồn (đọc qua API hoặc link iCal của Google); nguồn khác: null. */
    public static function calendarId(CalendarSource $source): ?string
    {
        return $source->google_calendar_id ? mb_strtolower($source->google_calendar_id) : self::googleId($source->url);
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
                    'progress' => function ($total, $done) use (&$tooBig) {
                        return $tooBig = $done > self::MAX_BYTES;
                    },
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
     * Bước 16 Meeting: email "chính mình" trong một lịch, để bỏ lời mời mình đã từ chối. Link iCal bí mật của Google có id lịch
     * (`/calendar/ical/<email>/private-…`) là email chủ lịch, dùng nó; không có thì dùng email tài khoản Kairo. Không dùng email Google
     * đã kết nối Meet: đó có thể là tài khoản khác, chính người mời (thử thật 2026-11-26). @return list<string> chữ thường
     */
    public static function owners(string $url, User $user): array
    {
        $id = (string) self::googleId($url);

        return str_contains($id, '@') && ! str_ends_with($id, 'calendar.google.com') ? [$id] : [mb_strtolower($user->email)];
    }

    /**
     * BR09.01, NFR06: mở rộng sự kiện lặp trong 7 ngày trước đến 90 ngày sau, bỏ EXDATE, STATUS:CANCELLED; trùng
     * (UID, RECURRENCE-ID) thì giữ bản có mô tả. Trả về [khóa => thuộc tính calendar_events].
     *
     * @param  list<string>  $me  email chính mình (owners): sự kiện mình đã từ chối bị bỏ như sự kiện bị hủy
     */
    public function parse(string $ics, string $tz, array $me = []): array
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
            if (! isset($ev->DTSTART, $ev->UID) || strtoupper((string) $ev->STATUS) === 'CANCELLED' || self::declined($ev, $me)) {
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
                // BR09.03: DTSTART kiểu DATE hoặc dài từ 24 giờ trở lên là sự kiện cả ngày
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

    /** Bước 16 Meeting: mình (một email trong $me) trả lời No lời mời này; Google vẫn giữ sự kiện trong file với PARTSTAT=DECLINED. */
    private static function declined($ev, array $me): bool
    {
        return $me && collect($ev->select('ATTENDEE'))->contains(fn ($p) => strtoupper((string) ($p['PARTSTAT'] ?? '')) === 'DECLINED'
            && in_array(mb_strtolower(preg_replace('/^mailto:/i', '', trim((string) $p))), $me, true));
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

    /** Bước 14 Meeting: email người dự để khớp tài khoản Kairo. */
    private static function emails($ev): ?string
    {
        return self::emailList(collect($ev->select('ATTENDEE'))->map(fn ($p) => preg_replace('/^mailto:/i', '', trim((string) $p))));
    }

    /** Chữ thường, chỉ email hợp lệ, cắt theo từng email (không gãy giữa chừng), tối đa 2000 ký tự; dùng chung với GoogleCalendarService. */
    public static function emailList(iterable $emails): ?string
    {
        $out = '';
        foreach (collect($emails)->map(fn ($e) => mb_strtolower(trim((string) $e)))->filter(fn ($e) => filter_var($e, FILTER_VALIDATE_EMAIL))->unique() as $e) {
            if (strlen($out) + strlen($e) + 1 > 2000) {
                break;
            }
            $out .= ($out === '' ? '' : ',').$e;
        }

        return $out ?: null;
    }

    /**
     * LOCATION, URL (Moodle: link bài nộp), CATEGORIES (Moodle: tên môn), ORGANIZER, ATTENDEE (tên hoặc email; email riêng ở attendee_emails).
     * URL chỉ giữ http/https và không cắt (link cắt dở là link hỏng). VALARM không lưu: Kairo nhắc theo BR11.01, BR11.02.
     */
    private function details($ev): array
    {
        $person = function ($p) {
            $email = preg_replace('/^mailto:/i', '', trim((string) $p));

            return trim((string) ($p['CN'] ?? '')) ?: self::noEmail($email);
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
            'attendee_emails' => self::emails($ev),
        ] + self::meeting($ev);
    }

    /**
     * Bước 15 Meeting: sự kiện là cuộc họp (hiện ở Upcoming) khi có link họp (X-GOOGLE-CONFERENCE của Google, hoặc link Meet, Zoom,
     * Teams ở URL, LOCATION, DESCRIPTION) hoặc có khách mời ngoài người tổ chức (phòng họp đặt kèm không tính). Không đoán theo tên.
     * Link chỉ nhận máy chủ Meet/Zoom/Teams kể cả ở X-GOOGLE-CONFERENCE: ICS là dữ liệu ngoài, nút Join không dẫn sang trang lạ.
     */
    private static function meeting($ev): array
    {
        $conf = self::callLink($ev->{'X-GOOGLE-CONFERENCE'}.' '.$ev->URL.' '.$ev->LOCATION.' '.$ev->DESCRIPTION);
        $mail = fn ($p) => mb_strtolower(preg_replace('/^mailto:/i', '', trim((string) $p)));
        $organizer = isset($ev->ORGANIZER) ? $mail($ev->ORGANIZER) : null;
        $guests = collect($ev->select('ATTENDEE'))->reject(fn ($p) => in_array(strtoupper((string) ($p['CUTYPE'] ?? '')), ['ROOM', 'RESOURCE'], true))
            ->map($mail)->filter(fn ($e) => $e !== '' && $e !== $organizer)->isNotEmpty();

        return ['conference_url' => $conf, 'is_meeting' => $conf !== null || $guests];
    }

    /** 2026-11-27: tên hiện của người không có tên: phần trước @ (email chỉ lưu ở attendee_emails, không ra giao diện, Gemini). */
    public static function noEmail(string $email): string
    {
        return str_contains($email, '@') ? strstr($email, '@', true) : $email;
    }

    /** Link phòng họp đầu tiên (Meet, Zoom, Teams) trong chữ, đã giải mã thực thể HTML; dùng chung với GoogleCalendarService. */
    public static function callLink(string $text): ?string
    {
        $text = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return preg_match(self::CALL_LINK, $text, $m) && strlen($m[0]) <= 500 ? rtrim($m[0], '.,;:)]') : null;
    }

    /**
     * UC09.02 bước 5–7: cập nhật theo (nguồn, UID, recurrence_id), thêm mới, xóa sự kiện không còn trong file; việc đã tạo vẫn giữ.
     * 2026-11-19: việc mới của một lần đồng bộ thành một dòng gộp ở Inbox (calendar_batch).
     */
    private function store(CalendarSource $source, array $events): void
    {
        $user = $source->user;
        // Đợt 15: sự kiện bị lọc coi như không có trong file (đã có thì xóa, việc đã tạo vẫn giữ)
        // Đợt 26: only_words giữ lại sự kiện chứa cụm, rồi skip_words loại tiếp; cùng đường code
        $events = array_filter($events, fn ($row) => $source->keeps($row['title']) && ! $source->skips($row['title']));
        DB::transaction(function () use ($source, $events, $user) {
            $old = $source->events()->get()->keyBy(fn ($e) => $e->uid."\n".$e->recurrence_id);
            $today = now($user->timezone)->startOfDay();
            $made = [];
            foreach ($events as $key => $row) {
                if ($event = $old->pull($key)) {
                    $event->update($row);

                    continue;
                }
                $event = $source->events()->create($row);
                // BR09.03 (rà soát N1): nguồn Task đưa mọi sự kiện mới từ hôm nay trở đi vào thẳng My tasks, kể cả sự kiện có độ
                // dài; nguồn Event không tự tạo việc. Đợt 26: đã có việc đang mở trùng tên thì gắn vào đó, không tạo thêm
                if ($source->makesTasks() && $event->start_at->gte($today)) {
                    $task = $this->openTwin($event, $user) ?? ($made[] = $this->makeTask($event, $user));
                    $event->update(['task_id' => $task->id]);
                }
            }
            if ($made) {
                InboxNotification::send($user->id, 'calendar_batch', null, null, ['source' => $source->name, 'count' => count($made),
                    'titles' => array_map(fn ($t) => $t->title, array_slice($made, 0, self::BATCH_TITLES)), 'url' => '/my-tasks']);
            }
            // BR08.11: cuộc họp người này gắn vào dự án (Add to project) mà lịch không còn (hủy, từ chối) thì gỡ khỏi dự án
            CalendarEvent::whereKey($old->pluck('id'))->delete();
            // shortcut: sự kiện bị bộ lọc từ của nguồn bỏ qua cũng tính là mất; đủ dùng vì lọc cuộc họp đã gắn dự án là hiếm
            if ($old->isNotEmpty()) {
                $still = CalendarEvent::whereIn('source_id', $user->calendarSources()->select('id'))->whereIn('uid', $old->pluck('uid')->unique())->get()
                    ->map(fn ($e) => $e->uid."\n".$e->recurrence_id)->flip(); // còn ở lịch khác của người này thì giữ
                ProjectMeeting::whereNull('google_event_id')->where('user_id', $user->id)->where('end_at', '>', now())->whereIn('uid', $old->pluck('uid')->unique())->get()
                    ->filter(fn ($pm) => $old->has($key = $pm->uid."\n".$pm->recurrence_id) && ! $still->has($key))->each->delete();
            }
            $source->update(['last_synced_at' => now(), 'last_error' => null]);
        });
    }

    // ---------- Chuyển sự kiện thành việc (UC09.03) ----------

    /** Trả [việc, có tạo mới không]. Đã có việc: mở việc đó (3a); đã xóa thì tạo mới (3c). */
    public function convert(CalendarEvent $event, User $user): array
    {
        $task = $event->task; // việc trong Trash không được tính; rà soát N1: mọi sự kiện Convert được, kể cả sự kiện có độ dài
        // 2026-11-19: sự kiện của nguồn Event chỉ là giờ bận; việc đã chuyển từ trước vẫn mở được
        if (! $task && ! $event->source->makesTasks()) {
            throw ValidationException::withMessages(['event' => 'Events from an Event calendar are busy time only. Change the calendar to Task in Settings › Integrations to turn its events into tasks.']);
        }
        // Đợt 26: chưa có việc mà có việc đang mở trùng tên thì gắn vào đó
        if (! $task && $task = $this->openTwin($event, $user)) {
            $event->update(['task_id' => $task->id]);
        }
        if ($task) {
            return [$task, false];
        }

        return DB::transaction(fn () => [$this->makeTask($event, $user), true]);
    }

    /**
     * Việc vào thẳng My tasks (todo) từ sự kiện, gắn vào sự kiện. BR09.03: tiêu đề, mô tả; bản sao độc lập.
     * Sự kiện không độ dài: hạn là lúc đó (cả ngày: cả ngày đó theo múi giờ người dùng).
     * 2026-11-19, sự kiện có độ dài (buổi học) như Convert của SP: ước lượng = độ dài, khối giờ đúng giờ sự kiện (nằm dưới đồng hồ
     * ở Planner, thay khối bận của sự kiện), ngày bắt đầu = lúc bắt đầu (BR02.10 bỏ khi cùng ngày với hạn), hạn = lúc kết thúc để
     * khối không kết thúc sau hạn (BR06.04). Khối chỉ tạo khi chưa hết giờ, như mọi khối mới.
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
     * Rà soát L1: không nhận việc dự án, chỉ việc todo.
     */
    private function openTwin(CalendarEvent $event, User $user): ?Task
    {
        $title = mb_strtolower(trim($event->title ?? 'Untitled event'));

        // task_id của sự kiện là duy nhất: việc đã gắn với sự kiện khác (buổi lặp lại cùng tên) không nhận thêm
        return Task::where('assignee_id', $user->id)->whereNull('project_id')->whereDoesntHave('calendarEvent')
            ->where('status', Task::TODO)
            ->whereRaw('LOWER(TRIM(title)) = ?', [$title])->first();
    }
}
