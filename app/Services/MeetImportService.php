<?php

namespace App\Services;

use App\Jobs\ProcessMeeting;
use App\Models\CalendarEvent;
use App\Models\GoogleConnection;
use App\Models\InboxNotification;
use App\Models\Meeting;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * 2026-11-26, Meeting bước 5 (như Asana, biên bản tự có sau buổi họp): hỏi Meet REST API các cuộc họp vừa kết thúc của người đã
 * kết nối; cuộc nào có bản chép lời đã xong thì lưu chữ (API xóa sau 30 ngày), tạo meeting cá nhân và đẩy ProcessMeeting.
 */
class MeetImportService
{
    const API = 'https://meet.googleapis.com/v2/';

    /** Xem lại các cuộc họp kết thúc trong khoảng này (bản chép lời có khi vài phút sau mới xong). */
    const LOOKBACK_HOURS = 48;

    /** Trang tối đa khi đọc danh sách, để một lần chạy không treo. */
    const MAX_PAGES = 20;

    public function __construct(private GoogleService $google) {}

    /** Một người; trả số meeting mới. Lỗi của một cuộc họp không chặn các cuộc khác. */
    public function import(GoogleConnection $c): int
    {
        if ($c->needs_reconnect || ! $c->allows(GoogleService::MEET_SCOPE)) { // 2026-11-27: kết nối chỉ cho lịch thì bỏ qua
            return 0;
        }
        try {
            $http = Http::withToken($this->google->accessToken($c))->baseUrl(self::API)->timeout(30)->retry(2, 1000, throw: false);
        } catch (ReconnectNeeded) { // vừa mất quyền: báo một lần (lần sau needs_reconnect đã bật); lỗi tạm thì ném lên lệnh
            InboxNotification::send($c->user_id, 'meeting', data: ['title' => 'Google Meet', 'url' => '/my-tasks?view=meetings', 'reconnect' => true]);

            return 0;
        }

        $since = now()->subHours(self::LOOKBACK_HOURS)->utc()->format('Y-m-d\TH:i:s\Z');
        $made = 0;
        foreach ($this->all($http, 'conferenceRecords', 'conferenceRecords', ['filter' => "end_time>=\"$since\""]) as $record) {
            if (empty($record['endTime']) || Meeting::where('user_id', $c->user_id)->where('external_id', $record['name'])->exists()) {
                continue;
            }
            try {
                $made += (int) $this->importRecord($http, $c, $record);
            } catch (RequestException $e) {
                Log::warning('meet:import skipped a record', ['user' => $c->user_id, 'record' => $record['name'], 'status' => $e->response->status()]);
            }
        }
        $c->update(['imported_at' => now()]);

        return $made;
    }

    /** Có bản chép lời đã xong thì tạo meeting; chưa xong thì lần sau xem lại. */
    private function importRecord(PendingRequest $http, GoogleConnection $c, array $record): bool
    {
        $transcripts = collect($this->all($http, "{$record['name']}/transcripts", 'transcripts'));
        if ($transcripts->isEmpty() || $transcripts->contains(fn ($t) => ($t['state'] ?? '') !== 'FILE_GENERATED')) {
            return false;
        }
        $people = collect($this->all($http, "{$record['name']}/participants", 'participants'))->mapWithKeys(fn ($p) => [$p['name'] => $p['signedinUser']['displayName']
            ?? $p['anonymousUser']['displayName'] ?? $p['phoneUser']['displayName'] ?? 'Someone']);
        $start = Carbon::parse($record['startTime']);
        $lines = $transcripts->flatMap(fn ($t) => $this->all($http, "{$t['name']}/entries", 'transcriptEntries'))
            ->filter(fn ($e) => trim((string) ($e['text'] ?? '')) !== '')
            ->map(fn ($e) => ['s' => $people[$e['participant'] ?? ''] ?? 'Someone', 't' => max(0, (int) $start->diffInSeconds(Carbon::parse($e['startTime'] ?? $record['startTime']))), 'x' => trim($e['text'])])
            ->sortBy('t')->values()->all();
        if (! $lines) {
            return false;
        }

        $code = $http->get($record['space'] ?? '')->throw()->json('meetingCode');
        $event = $code ? $this->event($c, $code, $start) : null;
        // BR11.11: cuộc họp đã lên lịch cho dự án (khớp mã phòng) thì bản chép lời vào thẳng dự án
        $project = $code ? app(MeetingScheduleService::class)->projectFor($c->user, null, $code, $start, $record['name']) : null;
        $meeting = Meeting::create([
            'user_id' => $c->user_id, 'project_id' => $project?->id, 'calendar_event_id' => $event?->id, 'source' => 'meet', 'external_id' => $record['name'],
            'title' => $event?->title ?: 'Google Meet · '.$start->copy()->setTimezone($c->user->timezone)->format('M j, H:i'),
            'started_at' => $start, 'ended_at' => Carbon::parse($record['endTime']), 'status' => 'processing',
            'attendees' => $people->values()->unique()->values()->all(), 'transcript' => $lines,
        ]);
        ProcessMeeting::dispatch($meeting);

        return true;
    }

    /** Sự kiện lịch của người này quanh giờ họp có link chứa mã phòng Meet. */
    private function event(GoogleConnection $c, string $code, Carbon $start): ?CalendarEvent
    {
        return CalendarEvent::whereIn('source_id', $c->user->calendarSources()->select('id'))
            ->whereBetween('start_at', [$start->copy()->subHours(2), $start->copy()->addHours(2)])
            ->where(fn ($q) => $q->where('conference_url', 'like', "%$code%")->orWhere('url', 'like', "%$code%")->orWhere('description', 'like', "%$code%"))
            ->orderByRaw('ABS(TIMESTAMPDIFF(SECOND, start_at, ?))', [$start])->first();
    }

    /** Đọc hết các trang của một danh sách (tối đa MAX_PAGES). */
    private function all(PendingRequest $http, string $path, string $key, array $query = []): array
    {
        $out = [];
        $token = null;
        for ($i = 0; $i < self::MAX_PAGES; $i++) {
            $res = $http->get($path, $query + ['pageSize' => 100] + ($token ? ['pageToken' => $token] : []))->throw();
            array_push($out, ...($res->json($key) ?? []));
            if (! $token = $res->json('nextPageToken')) {
                break;
            }
        }

        return $out;
    }
}
