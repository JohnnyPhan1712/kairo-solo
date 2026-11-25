<?php

namespace App\Services;

use GuzzleHttp\Psr7\Utils;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Sleep;
use RuntimeException;

/**
 * 2026-11-26, Meeting: gọi Gemini (generateContent) và nhận JSON đúng schema; tải tệp âm thanh lên Files API (bước 8).
 * Khóa, model ở config/services.php (gemini). GEMINI_MODEL là danh sách cách nhau dấu phẩy: model đang quá tải (429, 5xx) sau vài
 * lần thử thì sang model sau (bước 6: gói miễn phí hay trả 503). Lỗi ném RuntimeException với câu tiếng Anh để hiện ở trang meeting.
 */
class Gemini
{
    const BASE = 'https://generativelanguage.googleapis.com/';

    /** Số lần gọi mỗi model khi gặp lỗi tạm, và ms chờ giữa các lần (nhân theo lần thử). */
    const TRIES = 3;

    const WAIT_MS = 3000;

    /** Chờ tệp vừa tải lên sẵn sàng (state ACTIVE): số lần hỏi, ms giữa các lần. */
    const FILE_POLLS = 30;

    const FILE_POLL_MS = 2000;

    /**
     * @param  array<int, array<string, mixed>>  $parts  phần nội dung của lượt người dùng (text, file_data...)
     * @param  array<string, mixed>  $schema  responseSchema (OpenAPI subset của Gemini)
     * @return array<string, mixed>
     */
    public function json(array $parts, array $schema, ?string $system = null): array
    {
        $body = [
            'contents' => [['role' => 'user', 'parts' => $parts]],
            'generationConfig' => ['responseMimeType' => 'application/json', 'responseSchema' => $schema],
        ] + ($system ? ['systemInstruction' => ['parts' => [['text' => $system]]]] : []);

        $models = array_values(array_filter(array_map('trim', explode(',', (string) config('services.gemini.model')))));
        foreach ($models as $i => $model) {
            try {
                $res = $this->http()->timeout(600)
                    ->retry(self::TRIES, fn (int $attempt) => $attempt * self::WAIT_MS, fn ($e) => $this->busy($e))
                    ->post("v1beta/models/$model:generateContent", $body)->throw();
                break;
            } catch (RequestException $e) {
                if ($this->busy($e) && $i < count($models) - 1) {
                    continue; // model này quá tải: thử model sau
                }
                throw new RuntimeException('Gemini returned an error ('.$e->response->status().'): '
                    .rtrim($e->response->json('error.message') ?? 'no details', '.').'.', previous: $e);
            } catch (ConnectionException $e) {
                throw new RuntimeException('Could not reach Gemini. Try again later.', previous: $e);
            }
        }
        if (! isset($res)) {
            throw new RuntimeException('No Gemini model is set (GEMINI_MODEL).');
        }

        $candidate = $res->json('candidates.0');
        $text = collect($candidate['content']['parts'] ?? [])->reject(fn ($p) => $p['thought'] ?? false)->pluck('text')->implode('');
        $data = json_decode($text, true);
        if (! is_array($data)) {
            throw new RuntimeException('Gemini gave no usable answer ('.($candidate['finishReason'] ?? 'empty').').');
        }

        return $data;
    }

    /** Tải một tệp lên Files API (resumable, một lần gửi) và chờ tới khi dùng được. @return array{name: string, uri: string, mimeType: string} */
    public function upload(string $path, string $mime): array
    {
        $file = null;
        try {
            $start = $this->http()->withHeaders([
                'X-Goog-Upload-Protocol' => 'resumable', 'X-Goog-Upload-Command' => 'start',
                'X-Goog-Upload-Header-Content-Length' => (string) filesize($path), 'X-Goog-Upload-Header-Content-Type' => $mime,
            ])->post('upload/v1beta/files', ['file' => ['display_name' => basename($path)]])->throw();
            $file = Http::timeout(600)->withHeaders(['X-Goog-Upload-Command' => 'upload, finalize', 'X-Goog-Upload-Offset' => '0'])
                ->withBody(Utils::streamFor(fopen($path, 'r')), $mime)->post($start->header('X-Goog-Upload-URL'))->throw()->json('file');
            for ($i = 0; ($file['state'] ?? 'ACTIVE') === 'PROCESSING' && $i < self::FILE_POLLS; $i++) {
                Sleep::usleep(self::FILE_POLL_MS * 1000);
                $file = $this->http()->get("v1beta/{$file['name']}")->throw()->json();
            }
        } catch (RequestException $e) {
            isset($file['name']) && $this->deleteFile($file['name']);
            throw new RuntimeException('Could not upload the recording to Gemini ('.$e->response->status().').', previous: $e);
        } catch (ConnectionException $e) {
            isset($file['name']) && $this->deleteFile($file['name']);
            throw new RuntimeException('Could not reach Gemini. Try again later.', previous: $e);
        }
        if (($file['state'] ?? 'ACTIVE') !== 'ACTIVE') {
            isset($file['name']) && $this->deleteFile($file['name']);
            throw new RuntimeException('Gemini could not read the recording ('.($file['state'] ?? 'unknown').').');
        }

        return $file;
    }

    /** Xóa tệp đã tải lên (Gemini tự xóa sau 48 giờ; xóa sớm vì là ghi âm cuộc họp). */
    public function deleteFile(string $name): void
    {
        try {
            $this->http()->delete("v1beta/$name");
        } catch (ConnectionException) {
            // Gemini tự xóa sau 48 giờ
        }
    }

    private function http(): PendingRequest
    {
        $key = config('services.gemini.key');
        if (! $key) {
            throw new RuntimeException('The Gemini API key is not set (GEMINI_API_KEY).');
        }

        return Http::withHeaders(['x-goog-api-key' => $key])->baseUrl(self::BASE);
    }

    /** Lỗi tạm đáng thử lại hoặc đổi model: mất kết nối, 429, 5xx. */
    private function busy(mixed $e): bool
    {
        return $e instanceof ConnectionException
            || ($e instanceof RequestException && ($e->response->status() === 429 || $e->response->serverError()));
    }
}
