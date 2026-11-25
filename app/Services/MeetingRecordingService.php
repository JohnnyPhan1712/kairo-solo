<?php

namespace App\Services;

use App\Jobs\ProcessMeeting;
use App\Models\CalendarEvent;
use App\Models\Meeting;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

/**
 * 2026-11-26, Meeting bước 7: tự ghi âm trong trình duyệt. Trình duyệt gửi từng đoạn 30 giây có số thứ tự; máy chủ nối vào
 * tệp WebM của phần ghi (mỗi lần "Ghi tiếp" một phần). Đoạn trùng bỏ qua, đoạn nhảy cóc trả số đang chờ để trình duyệt gửi lại.
 * Tệp ở disk local (không công khai), xóa khi chép lời xong (bước 8) hoặc khi xóa meeting.
 */
class MeetingRecordingService
{
    /** Độ dài một đoạn (MediaRecorder timeslice) và giới hạn mỗi bản ghi (Q13: 2 giờ). */
    const CHUNK_SECONDS = 30;

    const MAX_SECONDS = 7200;

    /** Một đoạn 30 giây Opus khoảng 120 KB; chặn đoạn lạ quá lớn. */
    const MAX_CHUNK_KB = 5120;

    /** Bắt đầu ghi: meeting cá nhân ở trạng thái recording, phần ghi 0. Gắn sự kiện lịch của chính mình thì lấy tên, người dự. */
    public function start(User $user, ?CalendarEvent $event): Meeting
    {
        $tz = $user->timezone ?: config('app.timezone');

        return Meeting::create([
            'user_id' => $user->id, 'calendar_event_id' => $event?->id, 'source' => 'recording', 'status' => 'recording',
            'title' => $event?->title ?: 'Recording · '.now($tz)->format('M j, H:i'),
            'attendees' => $event?->attendees ? array_values(array_filter(array_map('trim', explode(',', $event->attendees)))) : null,
            'started_at' => now(), 'parts' => [['start' => 0, 'chunks' => 0]],
        ]);
    }

    /** "Ghi tiếp" sau khi tải lại trang: phần ghi mới bắt đầu từ bây giờ. Trả số thứ tự phần. */
    public function newPart(Meeting $meeting): int
    {
        return DB::transaction(function () use ($meeting) {
            $m = $this->lockRecording($meeting);
            $this->checkTotal($m);
            $parts = $m->parts ?? [];
            $parts[] = ['start' => (int) $m->started_at->diffInSeconds(now()), 'chunks' => 0];
            $m->update(['parts' => $parts]);

            return count($parts) - 1;
        });
    }

    /** Nối một đoạn; trả số đoạn kế tiếp máy chủ chờ (trình duyệt gửi lại từ số đó nếu lệch). */
    public function chunk(Meeting $meeting, int $part, int $seq, UploadedFile $file): int
    {
        return DB::transaction(function () use ($meeting, $part, $seq, $file) {
            $m = $this->lockRecording($meeting);
            $parts = $m->parts ?? [];
            if (! isset($parts[$part])) {
                $this->fail('part', 'This recording part does not exist. Reload the page.');
            }
            $next = $parts[$part]['chunks'];
            if ($seq !== $next) { // trùng (gửi lại) hoặc thiếu đoạn trước: không ghi, báo số đang chờ
                return $next;
            }
            $this->checkTotal($m);
            $path = Storage::disk('local')->path($this->file($m, $part));
            Storage::disk('local')->makeDirectory($this->dir($m));
            if (file_put_contents($path, $file->get(), FILE_APPEND | LOCK_EX) === false) {
                $this->fail('chunk', 'Could not save the recording on the server.');
            }
            $parts[$part]['chunks'] = $next + 1;
            $m->update(['parts' => $parts, 'last_chunk_at' => now()]);

            return $next + 1;
        });
    }

    /** Kết thúc ghi: chưa có đoạn nào thì xóa meeting; có thì chuyển sang processing và đẩy job chép lời + biên bản. */
    public function finish(Meeting $meeting): ?Meeting
    {
        $m = DB::transaction(function () use ($meeting) {
            $m = $this->lockRecording($meeting);
            if (! collect($m->parts)->sum('chunks')) {
                $this->deleteFiles($m);
                $m->delete();

                return null;
            }
            $m->update(['status' => 'processing', 'ended_at' => now(), 'error' => null]);

            return $m;
        });
        $m && ProcessMeeting::dispatch($m);

        return $m;
    }

    /** Số giây đã ghi (theo số đoạn). */
    public static function seconds(Meeting $m): int
    {
        return (int) collect($m->parts ?? [])->sum('chunks') * self::CHUNK_SECONDS;
    }

    public function dir(Meeting $m): string
    {
        return "meetings/{$m->id}";
    }

    public function file(Meeting $m, int $part): string
    {
        return $this->dir($m)."/part-{$part}.webm";
    }

    public function deleteFiles(Meeting $m): void
    {
        Storage::disk('local')->deleteDirectory($this->dir($m));
    }

    private function lockRecording(Meeting $meeting): Meeting
    {
        $m = Meeting::lockForUpdate()->findOrFail($meeting->id);
        if ($m->status !== 'recording') {
            $this->fail('meeting', 'This meeting is no longer being recorded.');
        }

        return $m;
    }

    private function checkTotal(Meeting $m): void
    {
        if (self::seconds($m) >= self::MAX_SECONDS) {
            $this->fail('meeting', 'A recording can be at most 2 hours.');
        }
    }

    private function fail(string $key, string $message): never
    {
        throw ValidationException::withMessages([$key => $message]);
    }
}
