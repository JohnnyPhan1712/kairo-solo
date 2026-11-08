<?php

namespace App\Http\Controllers;

use App\Services\EmailToTaskService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Throwable;

/**
 * Module Email-to-task, xuất lịch (UC28). Phụ trách: Phát. Webhook Mailgun Inbound Routes (ký HMAC-SHA256 trên timestamp + token),
 * ngoài nhóm web: không session, không CSRF (xem routes/modules/email.php).
 */
class InboundEmailController extends Controller
{
    const MAX_AGE = 300;   // giây; Mailgun khuyên từ chối timestamp cũ hơn vài phút

    public function receive(Request $request, EmailToTaskService $service)
    {
        $token = $this->authenticate($request);   // 401 nếu sai chữ ký, quá cũ hoặc token đã dùng (NFR05)

        // Chỉ nhận chuỗi (trường dạng mảng coi như rỗng), byte UTF-8 hỏng thay bằng ? để không làm INSERT lỗi rồi bị gửi lại mãi
        $field = fn (string $name) => mb_scrub($this->text($request, $name));
        $subject = $field('subject');
        $plain = $field('body-plain') ?: trim(strip_tags(html_entity_decode($field('body-html'), ENT_QUOTES | ENT_HTML5, 'UTF-8')));

        try {
            $service->receive(
                strtolower(trim($field('recipient'))),
                EmailToTaskService::messageKey($field('Message-Id'), $field('sender'), $subject, $plain),
                $subject,
                $field('sender'),
                $field('stripped-text') ?: $plain,
                array_filter(array_map(fn ($i) => $request->file("attachment-$i"), range(1, EmailToTaskService::MAX_FILES))),
            );
        } catch (Throwable $e) {
            Cache::forget($this->usedKey($token)); // lần lỗi không đốt token: Mailgun gửi lại đúng yêu cầu này được
            throw $e;
        }

        // Luôn 200 kể cả khi bỏ qua (địa chỉ lạ, tài khoản khóa, trùng) để Mailgun không gửi lại và không lộ địa chỉ có thật hay không
        return response('OK');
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
