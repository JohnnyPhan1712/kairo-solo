<?php

namespace App\Http\Controllers;

use App\Services\EmailToTaskService;
use App\Support\MailAuth;
use GuzzleHttp\Psr7\StreamWrapper;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use RuntimeException;
use Throwable;
use ZBateson\MailMimeParser\IMessage;
use ZBateson\MailMimeParser\Message;

/**
 * Module Email-to-task (UC13.08). Phụ trách: Phát. Webhook Mailgun Inbound Routes (ký HMAC-SHA256 trên timestamp + token),
 * ngoài nhóm web: không session, không CSRF (xem routes/modules/email.php). Hai dạng: trường đã tách (`body-plain`, tệp
 * `attachment-N`) hoặc thư gốc `body-mime` (URL kết thúc bằng `mime`); chỉ dạng thư gốc nhận ra người gửi (tự kiểm DKIM, BR13.11).
 */
class InboundEmailController extends Controller
{
    const MAX_AGE = 300;   // giây; Mailgun khuyên từ chối timestamp cũ hơn vài phút

    public function receive(Request $request, EmailToTaskService $service, MailAuth $auth)
    {
        $token = $this->authenticate($request);   // 401 nếu sai chữ ký, quá cũ hoặc token đã dùng (NFR05)

        // Chỉ nhận chuỗi (trường dạng mảng coi như rỗng), byte UTF-8 hỏng thay bằng ? để không làm INSERT lỗi rồi bị gửi lại mãi
        $field = fn (string $name) => mb_scrub($this->text($request, $name));
        $recipient = strtolower(trim($field('recipient')));
        $raw = $this->text($request, 'body-mime');
        $temp = []; // tệp tạm của thư gốc, xóa cả khi lỗi giữa chừng

        try {
            $mail = $raw === '' ? $this->fromFields($request, $field) : $this->fromMime($raw, $recipient, $auth, $temp);
            $sender = $mail['from'] ?? $field('sender'); // đã xác thực thì ghi email người gửi thật, không ghi phong bì Mailgun
            $service->receive(
                $recipient,
                EmailToTaskService::messageKey($mail['id'], $sender, $mail['subject'], $mail['plain']),
                $mail['subject'],
                $sender,
                $field('stripped-text') ?: $mail['plain'],
                $mail['files'],
                $mail['from'],
                $mail['to'],
                $mail['cc'],
            );
        } catch (Throwable $e) {
            Cache::forget($this->usedKey($token)); // lần lỗi không đốt token: Mailgun gửi lại đúng yêu cầu này được
            throw $e;
        } finally {
            foreach ($temp as $path) {
                @unlink($path);
            }
        }

        // Luôn 200 kể cả khi bỏ qua (địa chỉ lạ, tài khoản khóa, trùng) để Mailgun không gửi lại và không lộ địa chỉ có thật hay không
        return response('OK');
    }

    /**
     * Thư Mailgun đã tách sẵn: không có thư gốc nên không kiểm được chữ ký, không nhận ra người gửi (địa chỉ có mã vẫn chạy).
     *
     * @param  callable(string): string  $field
     * @return array{id: string, subject: string, plain: string, files: list<UploadedFile>, from: null, to: list<string>, cc: list<string>}
     */
    private function fromFields(Request $request, callable $field): array
    {
        return [
            'id' => $field('Message-Id'), 'subject' => $field('subject'),
            'plain' => $field('body-plain') ?: $this->strip($field('body-html')),
            'files' => array_values(array_filter(array_map(fn ($i) => $request->file("attachment-$i"), range(1, EmailToTaskService::MAX_FILES)),
                fn ($f) => $f instanceof UploadedFile)),
            'from' => null, 'to' => [], 'cc' => [],
        ];
    }

    /**
     * Thư gốc: đọc tiêu đề, phần text/plain (không có thì HTML bỏ thẻ), tệp đính kèm (ghi ra tệp tạm); kiểm DKIM để biết người gửi.
     *
     * MailAuth bỏ thư có header Kairo dùng mà tên viết khác (`T_o`...) hay không được ký, nên To, Subject, Message-ID đọc ở đây
     * là các dòng đã ký khi người gửi được xác thực.
     *
     * @param  list<string>  $temp  đường dẫn tệp tạm đã tạo, để controller xóa
     * @return array{id: string, subject: string, plain: string, files: list<UploadedFile>, from: ?string, to: list<string>, cc: list<string>}
     */
    private function fromMime(string $raw, string $recipient, MailAuth $auth, array &$temp): array
    {
        $message = Message::from($raw, false);
        $header = fn (string $name) => mb_scrub(trim((string) $message->getHeader($name)?->getRawValue()));

        return [
            'id' => $header('Message-ID'), 'subject' => mb_scrub((string) $message->getSubject()),
            'plain' => mb_scrub(trim((string) ($message->getTextContent() ?: $this->strip((string) $message->getHtmlContent())))),
            'files' => $this->attachments($message, $temp),
            'from' => $auth->sender($raw, $recipient),
            'to' => MailAuth::addresses($header('To')),
            'cc' => MailAuth::addresses($header('Cc')), // 2026-12-01: người CC là thành viên thành collaborator
        ];
    }

    /**
     * Như Mailgun, chỉ đọc MAX_FILES tệp đầu; ghi ra tệp tạm bằng luồng (không giữ cả tệp trong bộ nhớ).
     *
     * @param  list<string>  $temp
     * @return list<UploadedFile>
     */
    private function attachments(IMessage $message, array &$temp): array
    {
        $files = [];
        foreach (array_slice($message->getAllAttachmentParts(), 0, EmailToTaskService::MAX_FILES) as $part) {
            $path = tempnam(sys_get_temp_dir(), 'kairo-mail-') ?: throw new RuntimeException('Cannot create a temp file for an attachment');
            $temp[] = $path;
            $stream = $part->getBinaryContentStream();
            if (file_put_contents($path, $stream ? StreamWrapper::getResource($stream) : '') === false) {
                throw new RuntimeException('Cannot write an attachment to a temp file'); // lỗi: Mailgun gửi lại, không làm việc thiếu tệp
            }
            // test = true: không phải tệp tải lên qua HTTP nên bỏ kiểm is_uploaded_file; kiểu tệp DocumentService tự đoán từ nội dung
            $files[] = new UploadedFile($path, mb_scrub(str_replace("\0", '', $part->getFilename() ?: 'attachment')), null, null, true);
        }

        return $files;
    }

    private function strip(string $html): string
    {
        return trim(strip_tags(html_entity_decode($html, ENT_QUOTES | ENT_HTML5, 'UTF-8')));
    }

    private function authenticate(Request $request): string
    {
        $timestamp = $this->text($request, 'timestamp');
        $token = $this->text($request, 'token');
        $key = (string) config('services.inbound_email.signing_key');

        $valid = $key !== '' && $token !== '' && ctype_digit($timestamp) && abs(now()->timestamp - (int) $timestamp) <= self::MAX_AGE
            && hash_equals(hash_hmac('sha256', $timestamp.$token, $key), $this->text($request, 'signature'));
        // add chỉ ghi khi chưa có: nguyên tử, nên hai lần gọi cùng token thì chỉ một lần qua. Giữ lâu hơn cửa sổ timestamp
        abort_unless($valid && Cache::add($this->usedKey($token), 1, self::MAX_AGE * 2), 401);

        return $token;
    }

    private function text(Request $request, string $name): string
    {
        return is_string($value = $request->input($name)) ? $value : '';
    }

    private function usedKey(string $token): string
    {
        return 'inbound-email.token.'.sha1($token);
    }
}
