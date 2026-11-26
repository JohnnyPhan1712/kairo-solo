<?php

namespace Tests\Feature\Meetings;

use App\Jobs\ProcessMeeting;
use App\Models\Meeting;
use App\Models\User;
use App\Services\MeetingAiService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Sleep;
use Tests\TestCase;

/** 2026-11-26, Meeting bước 8: chép lời bản ghi âm (một tệp một lần gọi), xóa tệp, tự kết thúc bản ghi bỏ dở. */
class MeetingTranscribeTest extends TestCase
{
    use RefreshDatabase;

    private User $me;

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.gemini.key' => 'k', 'services.gemini.model' => 'busy-model,good-model']);
        Http::preventStrayRequests();
        Sleep::fake();
        Storage::fake('local');
        $this->me = User::factory()->create(['timezone' => 'UTC']);
    }

    private function recording(array $parts = [['start' => 0, 'chunks' => 2], ['start' => 600, 'chunks' => 1]]): Meeting
    {
        $m = Meeting::create(['user_id' => $this->me->id, 'source' => 'recording', 'title' => 'Standup', 'status' => 'processing',
            'started_at' => now()->subMinutes(20), 'parts' => $parts]);
        foreach ($parts as $i => $p) {
            Storage::disk('local')->put("meetings/{$m->id}/part-$i.webm", "audio-$i");
        }

        return $m;
    }

    private function gemini(array $out): array
    {
        return ['candidates' => [['content' => ['parts' => [['text' => json_encode($out)]]]]]];
    }

    /** Files API + generateContent giả; model đầu luôn 503 để kiểm chuyển model. */
    private function fake(bool $transcribeFails = false): void
    {
        $uploads = 0;
        Http::fake(function (Request $r) use (&$uploads, $transcribeFails) {
            $url = $r->url();
            if (str_contains($url, 'upload/v1beta/files')) {
                return Http::response([], 200, ['X-Goog-Upload-URL' => 'https://generativelanguage.googleapis.com/resumable/'.(++$uploads)]);
            }
            if (str_contains($url, '/resumable/')) {
                return Http::response(['file' => ['name' => 'files/f'.substr($url, -1), 'uri' => 'https://g/files/f'.substr($url, -1), 'mimeType' => 'audio/webm', 'state' => 'ACTIVE']]);
            }
            if ($r->method() === 'DELETE') {
                return Http::response([]);
            }
            if (str_contains($url, 'busy-model')) {
                return Http::response(['error' => ['message' => 'high demand']], 503);
            }
            $text = $r['contents'][0]['parts'][0]['text'];
            if (str_starts_with($text, 'Transcribe')) {
                return $transcribeFails ? Http::response(['error' => ['message' => 'bad audio']], 400)
                    : Http::response($this->gemini(['transcript' => [['speaker' => 'Người 1', 't' => 4, 'text' => 'Xin chào'], ['speaker' => 'Người 2', 't' => 9, 'text' => '  ']]]));
            }

            return Http::response($this->gemini(['summary' => 'Tóm tắt.', 'decisions' => [], 'open_questions' => [], 'suggestions' => []]));
        });
    }

    public function test_each_part_is_transcribed_with_its_offset_then_audio_is_deleted(): void
    {
        $this->fake();
        $m = $this->recording();

        app(MeetingAiService::class)->write($m);

        $m->refresh();
        $this->assertSame('ready', $m->status);
        $this->assertSame([['s' => 'Người 1', 't' => 4, 'x' => 'Xin chào'], ['s' => 'Người 1', 't' => 604, 'x' => 'Xin chào']], $m->transcript);
        Storage::disk('local')->assertMissing("meetings/{$m->id}/part-0.webm");
        Storage::disk('local')->assertMissing("meetings/{$m->id}/part-1.webm");
        Http::assertSent(fn (Request $r) => $r->method() === 'DELETE' && str_ends_with($r->url(), 'files/f1'));
        Http::assertSent(fn (Request $r) => $r->method() === 'DELETE' && str_ends_with($r->url(), 'files/f2'));
        // mỗi lần gọi chỉ một tệp
        Http::assertNotSent(fn (Request $r) => str_contains($r->url(), 'generateContent') && count($r['contents'][0]['parts']) > 2);
    }

    public function test_failed_transcription_keeps_audio_for_try_again(): void
    {
        $this->fake(transcribeFails: true);
        $m = $this->recording([['start' => 0, 'chunks' => 1]]);

        app(MeetingAiService::class)->write($m);

        $this->assertSame('failed', $m->fresh()->status);
        $this->assertStringContainsString('bad audio', $m->fresh()->error);
        Storage::disk('local')->assertExists("meetings/{$m->id}/part-0.webm");
        Http::assertSent(fn (Request $r) => $r->method() === 'DELETE'); // tệp ở Gemini vẫn bị xóa
        $this->actingAs($this->me)->getJson("/meetings/{$m->id}")->assertJsonPath('meeting.canRetry', true);

        Queue::fake();
        $this->actingAs($this->me)->postJson("/meetings/{$m->id}/regenerate")->assertOk();
        Queue::assertPushed(ProcessMeeting::class);
    }

    public function test_stale_recordings_are_closed(): void
    {
        Queue::fake();
        $stale = Meeting::create(['user_id' => $this->me->id, 'source' => 'recording', 'title' => 'Left open', 'status' => 'recording',
            'started_at' => now()->subHour(), 'parts' => [['start' => 0, 'chunks' => 3]], 'last_chunk_at' => now()->subMinutes(31)]);
        $live = Meeting::create(['user_id' => $this->me->id, 'source' => 'recording', 'title' => 'Live', 'status' => 'recording',
            'started_at' => now()->subHour(), 'parts' => [['start' => 0, 'chunks' => 3]], 'last_chunk_at' => now()->subMinutes(20)]);
        $empty = Meeting::create(['user_id' => $this->me->id, 'source' => 'recording', 'title' => 'Never started', 'status' => 'recording',
            'started_at' => now()->subHours(2), 'parts' => [['start' => 0, 'chunks' => 0]]]);
        $empty->forceFill(['created_at' => now()->subHours(2)])->save();

        $this->artisan('meetings:close-stale')->assertSuccessful()->expectsOutput('Closed 2 stale recording(s).');

        $this->assertSame(['processing', 'recording'], [$stale->fresh()->status, $live->fresh()->status]);
        $this->assertModelMissing($empty);
        Queue::assertPushed(ProcessMeeting::class, 1);
    }

    public function test_try_again_skips_parts_already_transcribed(): void
    {
        $this->fake();
        $m = $this->recording([['start' => 0, 'chunks' => 1, 'lines' => [['s' => 'Người 1', 't' => 1, 'x' => 'Đã chép']]], ['start' => 300, 'chunks' => 1]]);

        app(MeetingAiService::class)->write($m);

        $this->assertSame(['Đã chép', 'Xin chào'], array_column($m->fresh()->transcript, 'x'));
        $this->assertCount(1, Http::recorded(fn (Request $r) => str_contains($r->url(), 'upload/v1beta/files'))); // phần 0 đã chép: chỉ tải phần 1
    }

    public function test_deleted_or_already_failed_meeting_is_skipped(): void
    {
        $this->fake();
        $m = $this->recording();
        $m->update(['status' => 'failed']);

        app(MeetingAiService::class)->write($m);

        $this->assertSame('failed', $m->fresh()->status);
        Http::assertNothingSent();
    }
}
