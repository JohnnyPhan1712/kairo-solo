<?php

namespace App\Http\Controllers;

use App\Models\CalendarSource;
use App\Models\User;
use App\Services\AuditService;
use App\Services\GoogleCalendarService;
use App\Services\IcsSyncService;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use RuntimeException;

/**
 * Module Nguồn lịch .ics (UC13.01, UC13.02). Phụ trách: Khang. Trang Settings → Calendar sources và dữ liệu của ngăn Lịch.
 */
class CalendarSourceController extends Controller
{
    public function __construct(private IcsSyncService $ics) {}

    public function index(Request $request)
    {
        $user = $request->user();
        $rows = $user->calendarSources()->orderBy('name')->get()->map(fn ($s) => $this->row($s, $user));

        return $request->wantsJson() ? response()->json($rows) : view('calendars.sources', ['rows' => $rows]);
    }

    public function store(Request $request)
    {
        $data = $request->validate($this->rules(true));
        $data['kind'] ??= 'event';
        $data['sync_minutes'] ??= $data['kind'] === 'task' ? 5 : 30; // rà soát N2: mặc định theo loại nguồn
        try {
            $source = $this->ics->add($request->user(), $data);
        } catch (RuntimeException $e) {
            // UC13.01 2a: không lưu gì
            throw ValidationException::withMessages([isset($data['google_calendar_id']) ? 'google_calendar_id' : 'url' => $e->getMessage()]);
        }

        return response()->json($this->row($source, $request->user()), 201);
    }

    /** UC13.01 1a: tên, màu, loại, tần suất, bộ lọc (không đổi link: muốn link khác thì thêm nguồn mới). Đổi loại chỉ áp dụng cho sự kiện mới. */
    public function update(Request $request, CalendarSource $source)
    {
        $this->authorize('manage', $source);
        $source->update($request->validate($this->rules(false)));
        if ($source->wasChanged(['skip_words', 'only_words'])) { // bộ lọc mới áp dụng ngay, không chờ lần tự đồng bộ sau
            $this->ics->sync($source);
        }

        return response()->json($this->row($source->fresh(), $request->user()));
    }

    /** UC13.01 1b: xóa mềm vào Trash, Undo được; việc đã tạo từ sự kiện vẫn giữ. */
    public function destroy(CalendarSource $source, AuditService $audit)
    {
        $this->authorize('manage', $source);

        return response()->json(['batch_id' => $audit->batch(fn () => $source->delete())]);
    }

    /** 2026-11-27: lịch Google để chọn ở Add a calendar; `added` = đã thêm (bằng API hoặc link iCal). Chưa cấp quyền: 422 kèm cách cấp. */
    public function google(Request $request, GoogleCalendarService $google)
    {
        $user = $request->user();
        try {
            $list = $google->calendars($user);
        } catch (RuntimeException $e) {
            throw ValidationException::withMessages(['google' => $e->getMessage()]);
        }
        $added = $user->calendarSources()->get()->map(fn ($s) => IcsSyncService::calendarId($s))->filter()->all();

        return response()->json(array_map(fn ($c) => $c + ['added' => in_array(mb_strtolower($c['id']), $added, true)], $list));
    }

    /** 2026-11-27: nguồn link iCal của Google chuyển sang đọc qua Calendar API (giữ sự kiện, việc, meeting đã gắn). */
    public function switchToGoogle(Request $request, CalendarSource $source)
    {
        $this->authorize('manage', $source);
        try {
            $this->ics->switchToGoogle($source);
        } catch (RuntimeException $e) {
            throw ValidationException::withMessages(['google' => $e->getMessage()]);
        }

        return response()->json($this->row($source->fresh(), $request->user()));
    }

    /** UC13.02: đồng bộ ngay; lỗi nằm trong error của dòng trả về. */
    public function sync(Request $request, CalendarSource $source)
    {
        $this->authorize('manage', $source);
        $this->ics->sync($source);

        return response()->json($this->row($source->fresh(), $request->user()));
    }

    private function rules(bool $creating): array
    {
        $req = $creating ? 'required' : 'sometimes';

        return [
            'name' => [$req, 'string', 'max:255'],
            'color' => ['sometimes', 'in:1,2,3,4,5,6'],
            'skip_words' => ['sometimes', 'nullable', 'string', 'max:1000'],
            'only_words' => ['sometimes', 'nullable', 'string', 'max:1000'], // Đợt 26
            'kind' => ['sometimes', 'in:event,task'], // rà soát N1; đổi tên 2026-11-19
            'sync_minutes' => ['sometimes', 'integer', 'in:5,15,30,60'], // rà soát N2
        ] + ($creating ? [
            'url' => ['required_without:google_calendar_id', 'prohibits:google_calendar_id', 'string', 'max:2048', 'url:http,https'],
            'google_calendar_id' => ['sometimes', 'string', 'max:255'], // 2026-11-27: lịch Google đọc qua Calendar API
        ] : []);
    }

    /** Một nguồn cho trang Settings và ngăn Lịch: chỉ tên máy chủ, không bao giờ link (NFR05); sự kiện từ hôm nay. */
    private function row(CalendarSource $s, User $user): array
    {
        $tz = $user->timezone;
        $upcoming = $s->events()->with('task:id')->where('start_at', '>=', now($tz)->startOfDay()->utc())->orderBy('start_at')->get();

        return [
            'id' => $s->id,
            'name' => $s->name,
            'host' => $this->ics->host($s),
            'google' => (bool) $s->google_calendar_id,
            'switchable' => ! $s->google_calendar_id && IcsSyncService::googleId($s->url) !== null, // link iCal của Google
            'color' => (int) ($s->color ?: 4),
            'skip_words' => $s->skip_words ?? '',
            'only_words' => $s->only_words ?? '',
            'kind' => $s->kind,
            'sync_minutes' => $s->sync_minutes,
            'synced_at' => $s->last_synced_at?->toIso8601String(),
            'error' => $s->last_error,
            'count' => $s->events()->count(),
            'events' => $upcoming->map(fn ($e) => [
                'id' => $e->id,
                'title' => $e->title ?? 'Untitled event',
                'date' => $e->start_at->copy()->tz($tz)->format('j/n/y'),
                'time' => $e->all_day ? 'All day' : $e->start_at->copy()->tz($tz)->format('H:i'),
                'task' => (bool) $e->task, // đã chuyển thành việc (việc trong Trash không tính, BR13.03)
                'hidden' => (bool) $e->hidden_at,
            ])->all(),
        ];
    }
}
