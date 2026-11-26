<?php

namespace Tests\Feature\Meetings;

use App\Services\Gemini;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Sleep;
use RuntimeException;
use Tests\TestCase;

/** 2026-11-26, Meeting: các nhánh lỗi và dự phòng của App\Services\Gemini (đổi model, mất mạng, tải tệp lên Files API). */
class GeminiTest extends TestCase
{
    private const SCHEMA = ['type' => 'OBJECT', 'properties' => ['ok' => ['type' => 'BOOLEAN']]];

    protected function setUp(): void
    {
        parent::setUp();
        config(['services.gemini.key' => 'test-key', 'services.gemini.model' => 'model-a, model-b']);
        Http::preventStrayRequests();
        Sleep::fake();
    }

    private function answer(): array
    {
        return ['candidates' => [['content' => ['parts' => [['thought' => true, 'text' => 'thinking…'], ['text' => '{"ok":true}']]], 'finishReason' => 'STOP']]];
    }

    private function fails(callable $call, string $message): void
    {
        try {
            $call();
            $this->fail('Expected a RuntimeException');
        } catch (RuntimeException $e) {
            $this->assertStringContainsString($message, $e->getMessage());
        }
    }

    public function test_a_busy_model_falls_back_to_the_next_one_and_thoughts_are_ignored(): void
    {
        Http::fake([
            '*model-a:generateContent' => Http::response(['error' => ['message' => 'high demand']], 503),
            '*model-b:generateContent' => Http::response($this->answer()),
        ]);

        $this->assertSame(['ok' => true], app(Gemini::class)->json([['text' => 'hi']], self::SCHEMA, 'Be brief.'));
        Http::assertSentCount(Gemini::TRIES + 1); // model-a thử đủ lượt rồi sang model-b
        Http::assertSent(fn (Request $r) => str_contains($r->url(), 'model-b') && $r['systemInstruction']['parts'][0]['text'] === 'Be brief.');
    }

    public function test_the_last_busy_model_and_a_lost_connection_become_readable_errors(): void
    {
        config(['services.gemini.model' => 'model-a']);
        Http::fake(['*' => Http::response(['error' => ['message' => 'quota exceeded.']], 429)]);
        $this->fails(fn () => app(Gemini::class)->json([['text' => 'hi']], self::SCHEMA), 'Gemini returned an error (429): quota exceeded.');

        Http::fake(['*' => Http::failedConnection()]);
        $this->fails(fn () => app(Gemini::class)->json([['text' => 'hi']], self::SCHEMA), 'Could not reach Gemini');
    }

    public function test_no_model_set_is_an_error(): void
    {
        config(['services.gemini.model' => ' , ']);
        $this->fails(fn () => app(Gemini::class)->json([['text' => 'hi']], self::SCHEMA), 'No Gemini model is set');
    }

    public function test_upload_waits_until_the_file_is_active(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'rec');
        file_put_contents($path, 'audio');
        Http::fake([
            '*upload/v1beta/files' => Http::response([], 200, ['X-Goog-Upload-URL' => 'https://generativelanguage.googleapis.com/resumable/1']),
            '*resumable/1' => Http::response(['file' => ['name' => 'files/f1', 'uri' => 'https://g/files/f1', 'mimeType' => 'audio/webm', 'state' => 'PROCESSING']]),
            '*v1beta/files/f1' => Http::sequence()->push(['name' => 'files/f1', 'state' => 'PROCESSING'])->push(['name' => 'files/f1', 'uri' => 'https://g/files/f1', 'state' => 'ACTIVE']),
        ]);

        $this->assertSame('ACTIVE', app(Gemini::class)->upload($path, 'audio/webm')['state']);
        Sleep::assertSleptTimes(2);
        unlink($path);
    }

    public function test_a_file_gemini_cannot_read_is_deleted_and_reported(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'rec');
        file_put_contents($path, 'audio');
        Http::fake([
            '*upload/v1beta/files' => Http::response([], 200, ['X-Goog-Upload-URL' => 'https://generativelanguage.googleapis.com/resumable/2']),
            '*resumable/2' => Http::response(['file' => ['name' => 'files/f2', 'state' => 'FAILED']]),
            '*v1beta/files/f2' => Http::response([]),
        ]);
        $this->fails(fn () => app(Gemini::class)->upload($path, 'audio/webm'), 'Gemini could not read the recording (FAILED)');
        Http::assertSent(fn (Request $r) => $r->method() === 'DELETE' && str_ends_with($r->url(), 'v1beta/files/f2'));
        unlink($path);
    }

    public function test_a_refused_upload_is_reported_with_its_status(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'rec');
        Http::fake(['*' => Http::response(['error' => ['message' => 'denied']], 403)]);
        $this->fails(fn () => app(Gemini::class)->upload($path, 'audio/webm'), 'Could not upload the recording to Gemini (403)');
        unlink($path);
    }

    public function test_a_lost_connection_during_upload_is_reported(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'rec');
        Http::fake(['*' => Http::failedConnection()]);
        $this->fails(fn () => app(Gemini::class)->upload($path, 'audio/webm'), 'Could not reach Gemini');
        unlink($path);
    }
}
