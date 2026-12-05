<?php

namespace App\Services;

use App\Models\GoogleConnection;
use App\Models\User;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Factory;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Pool;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * 2026-11-27, Google Calendar hai chiều, chiều vào: danh sách lịch và sự kiện qua Calendar API thay cho link iCal. `events()` trả
 * mảng cùng dạng IcsSyncService::parse() để dùng lại store() (lọc từ, tạo việc, Inbox, xóa sự kiện mất). Khóa sự kiện giữ như ICS
 * (`iCalUID` = UID, `originalStartTime` = RECURRENCE-ID theo UTC) nên nguồn iCal chuyển sang API không mất dòng nào.
 */
class GoogleCalendarService
{
    const API = 'https://www.googleapis.com/calendar/v3';

    /** extendedProperties.private: dấu của sự kiện chính Kairo ghi ra (Due); đọc vào thì bỏ để không trùng. */
    const MARK = 'kairo';

    const MAX_PAGES = 10;

    public function __construct(private GoogleService $google) {}

    /** Kết nối Google của $user có $scope, kèm client đã gắn token; không có thì báo cách cấp quyền. */
    public function client(User $user, string $scope): PendingRequest
    {
        return self::request(Http::getFacadeRoot(), $this->token($user, $scope));
    }

    /** Access token của kết nối Google có $scope (dùng chung cho client và các lệnh gửi song song). */
    public function token(User $user, string $scope): string
    {
        $c = GoogleConnection::where('user_id', $user->id)->first();
        if (! $c || $c->needs_reconnect || ! $c->allows($scope)) {
            throw new RuntimeException('Kairo has no access to your Google Calendar. Connect Google in Settings › Integrations and allow calendar access.');
        }

        return $this->google->accessToken($c);
    }

    /** Một request tới Calendar API từ $factory (Http hoặc Pool của Http::pool). */
    public static function request(Factory|Pool $factory, string $token): PendingRequest
    {
        return $factory->withToken($token)->baseUrl(self::API)->timeout(20)->acceptJson();
    }

    /** @return list<array{id: string, name: string, primary: bool}> lịch người dùng thấy, lịch chính đứng đầu */
    public function calendars(User $user): array
    {
        $res = $this->get($this->client($user, GoogleService::CALENDAR_LIST_SCOPE), '/users/me/calendarList', ['maxResults' => 250, 'minAccessRole' => 'reader']);

        return collect($res->json('items', []))
            ->map(fn ($c) => ['id' => (string) $c['id'], 'name' => (string) ($c['summaryOverride'] ?? $c['summary'] ?? $c['id']), 'primary' => (bool) ($c['primary'] ?? false)])
            ->sortBy(fn ($c) => [! $c['primary'], mb_strtolower($c['name'])])->values()->all();
    }

    /**
     * Sự kiện của lịch $calendarId từ 7 ngày trước tới 90 ngày sau (BR13.01), lặp đã mở thành từng lần (singleEvents). Bỏ sự kiện đã
     * hủy, sự kiện Kairo tự ghi (MARK) và lời mời chính mình đã từ chối (attendee `self`, chính xác hơn dò email như ICS).
     *
     * @return array<string, array<string, mixed>> [uid\nrecurrence_id => thuộc tính calendar_events]
     */
    public function events(User $user, string $calendarId): array
    {
        $http = $this->client($user, GoogleService::CALENDAR_READ_SCOPE);
        $today = now($user->timezone)->startOfDay();
        $query = ['singleEvents' => 'true', 'maxResults' => 2500,
            'timeMin' => $today->copy()->subDays(IcsSyncService::DAYS_BACK)->toRfc3339String(),
            'timeMax' => $today->copy()->addDays(IcsSyncService::DAYS_AHEAD + 1)->toRfc3339String()];
        $events = [];
        for ($page = 0, $token = null; $page < self::MAX_PAGES; $page++) {
            $res = $this->get($http, '/calendars/'.rawurlencode($calendarId).'/events', $query + ($token ? ['pageToken' => $token] : []));
            foreach ($res->json('items', []) as $ev) {
                if ($row = $this->row($ev, $user->timezone)) {
                    $events[$row['uid']."\n".$row['recurrence_id']] = $row;
                }
            }
            if (! $token = $res->json('nextPageToken')) {
                return $events;
            }
        }
        // thiếu trang thì store() sẽ xóa nhầm sự kiện ở trang sau: báo lỗi, giữ sự kiện cũ
        throw new RuntimeException('This Google calendar has too many events for Kairo to read.');
    }

    /** Một sự kiện API thành dòng calendar_events; null khi bỏ. */
    private function row(array $ev, string $tz): ?array
    {
        $self = collect($ev['attendees'] ?? [])->firstWhere('self', true);
        // workingLocation (Home/Office), birthday không phải sự kiện có trong file iCal: bỏ để giống nguồn link
        if (($ev['status'] ?? '') === 'cancelled' || isset($ev['extendedProperties']['private'][self::MARK])
            || in_array($ev['eventType'] ?? 'default', ['workingLocation', 'birthday'], true)
            || ($self['responseStatus'] ?? '') === 'declined' || empty($ev['iCalUID']) || empty($ev['start'])) {
            return null;
        }
        $allDay = isset($ev['start']['date']);
        // cả ngày: nửa đêm giờ địa phương như ICS đọc DTSTART kiểu DATE; DTEND (date) là ngày sau ngày cuối
        $at = fn ($t) => isset($t['date']) ? Carbon::parse($t['date'], $tz)->startOfDay()->utc() : Carbon::parse($t['dateTime'])->utc();
        $start = $at($ev['start']);
        $end = isset($ev['end']) ? $at($ev['end']) : null;
        $orig = $ev['originalStartTime'] ?? null;
        $rid = $orig ? (isset($orig['date']) ? Carbon::parse($orig['date'], 'UTC') : Carbon::parse($orig['dateTime'])->utc())->format('Ymd\THis\Z') : '';
        $guests = collect($ev['attendees'] ?? []);
        $organizer = mb_strtolower((string) ($ev['organizer']['email'] ?? ''));
        // Google trả mô tả dạng HTML nội dòng (<b>, <a>, <br>): về chữ thuần như DESCRIPTION của ICS; giao diện luôn escape khi in
        $description = trim(html_entity_decode(strip_tags(preg_replace('#<br\s*/?>|</(p|div|li)>#i', "\n", (string) ($ev['description'] ?? ''))), ENT_QUOTES | ENT_HTML5, 'UTF-8'));
        $links = collect($ev['conferenceData']['entryPoints'] ?? [])->where('entryPointType', 'video')->pluck('uri')->implode(' ');
        $conf = IcsSyncService::callLink(($ev['hangoutLink'] ?? '').' '.$links.' '.($ev['location'] ?? '').' '.$description);
        $name = fn ($p) => trim((string) ($p['displayName'] ?? '')) ?: IcsSyncService::noEmail((string) ($p['email'] ?? ''));

        return [
            'uid' => Str::limit((string) $ev['iCalUID'], 255, ''),
            'recurrence_id' => $rid,
            'title' => Str::limit(trim((string) ($ev['summary'] ?? '')), 255, '') ?: null,
            'start_at' => $start,
            'end_at' => $end,
            'all_day' => $allDay || ($end && $start->diffInHours($end) >= 24),
            'description' => $description !== '' ? mb_strcut($description, 0, 60000) : null,
            'location' => Str::limit(trim((string) ($ev['location'] ?? '')), 255, '') ?: null,
            'url' => null,
            'categories' => null,
            'organizer' => isset($ev['organizer']) ? (Str::limit($name($ev['organizer']), 255, '') ?: null) : null,
            'attendees' => Str::limit($guests->map($name)->filter()->unique()->implode(', '), 1000, '') ?: null,
            'attendee_emails' => IcsSyncService::emailList($guests->pluck('email')),
            'conference_url' => $conf,
            // cuộc họp: có link họp hoặc có khách ngoài người tổ chức (phòng họp, tài nguyên không tính), như ICS
            'is_meeting' => $conf !== null || $guests->reject(fn ($p) => ! empty($p['resource']) || mb_strtolower((string) ($p['email'] ?? '')) === $organizer)->isNotEmpty(),
        ];
    }

    /** GET kèm câu lỗi đọc được; lỗi mạng, 5xx, 429 cũng là RuntimeException (đồng bộ giữ sự kiện cũ, lần sau thử lại). */
    public function get(PendingRequest $http, string $path, array $query = []): Response
    {
        try {
            $res = $http->get($path, $query);
        } catch (ConnectionException) {
            throw new RuntimeException('Could not reach Google Calendar.');
        }
        if ($res->status() === 404) {
            throw new RuntimeException('This Google calendar no longer exists or is no longer shared with you.');
        }
        if ($res->failed()) {
            throw new RuntimeException('Google Calendar refused the request ('.$res->status().').');
        }

        return $res;
    }
}
