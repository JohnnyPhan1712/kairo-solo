<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * 2026-11-26, Meeting: gọi Gemini (generateContent) và nhận JSON đúng schema. Khóa, model ở config/services.php (gemini).
 * Lỗi tạm (429, 5xx, mất kết nối) thử lại vài lần; lỗi còn lại ném RuntimeException với câu tiếng Anh để hiện ở trang meeting.
 */
class Gemini
{
    const URL = 'https://generativelanguage.googleapis.com/v1beta/models/%s:generateContent';

    /** Số lần gọi khi gặp lỗi tạm, và ms chờ giữa các lần (nhân theo lần thử). */
    const TRIES = 3;

    const WAIT_MS = 3000;

    /**
     * @param  array<int, array<string, mixed>>  $parts  phần nội dung của lượt người dùng (text, file_data...)
     * @param  array<string, mixed>  $schema  responseSchema (OpenAPI subset của Gemini)
     * @return array<string, mixed>
     */
    public function json(array $parts, array $schema, ?string $system = null): array
    {
        $key = config('services.gemini.key');
        if (! $key) {
            throw new RuntimeException('The Gemini API key is not set (GEMINI_API_KEY).');
        }

        $body = [
            'contents' => [['role' => 'user', 'parts' => $parts]],
            'generationConfig' => ['responseMimeType' => 'application/json', 'responseSchema' => $schema],
        ] + ($system ? ['systemInstruction' => ['parts' => [['text' => $system]]]] : []);

        try {
            $res = Http::withHeaders(['x-goog-api-key' => $key])->timeout(180)
                ->retry(self::TRIES, fn (int $attempt) => $attempt * self::WAIT_MS, fn ($e) => $e instanceof ConnectionException
                    || ($e instanceof RequestException && ($e->response->status() === 429 || $e->response->serverError())))
                ->post(sprintf(self::URL, config('services.gemini.model')), $body)->throw();
        } catch (RequestException $e) {
            throw new RuntimeException('Gemini returned an error ('.$e->response->status().'): '
                .($e->response->json('error.message') ?? 'no details').'.', previous: $e);
        } catch (ConnectionException $e) {
            throw new RuntimeException('Could not reach Gemini. Try again later.', previous: $e);
        }

        $candidate = $res->json('candidates.0');
        $text = collect($candidate['content']['parts'] ?? [])->reject(fn ($p) => $p['thought'] ?? false)->pluck('text')->implode('');
        $data = json_decode($text, true);
        if (! is_array($data)) {
            throw new RuntimeException('Gemini gave no usable answer ('.($candidate['finishReason'] ?? 'empty').').');
        }

        return $data;
    }
}
