<?php

namespace App\Support;

/**
 * Email forwarding kiểu Asana (Q8): email người gửi đã được xác thực, để thư tới địa chỉ chung nhận ra người. Chỉ tin khi Mailgun
 * báo DKIM đạt và mọi chữ ký DKIM có tên miền ký (`d=`) trùng đúng tên miền của From, ký cả ô From, không có `l=` (phần thân
 * thêm sau chữ ký). SPF thôi không đủ. Trùng đúng, không nhận tên miền cha: `d=com` hay `d=github.io` không ký thay ai được.
 * shortcut: dựa vào header Mailgun `X-Mailgun-Dkim-Check-Result` (chỉ Pass/Fail, phải có đúng một dòng) và `d=` của từng
 * `DKIM-Signature`, chưa thử với thư thật (bước 0 của kế hoạch). KHÔNG gộp main trước khi thư thật xác nhận Mailgun luôn tự
 * ghi header này (cả thư không ký) để thư không tự chèn được; thêm DMARC khi biết tên trường của Mailgun.
 */
class MailAuth
{
    /**
     * @param  list<array{0: string, 1: string}>  $headers  `message-headers` của Mailgun: các cặp [tên, giá trị] theo thứ tự trong thư
     */
    public static function sender(array $headers, string $from = ''): ?string
    {
        $values = fn (string $name) => array_values(array_map(fn ($h) => trim($h[1]), array_filter($headers, fn ($h) => strcasecmp($h[0], $name) === 0)));

        $fromHeaders = $values('From');
        if (count($fromHeaders) > 1) {
            return null; // hai dòng From: không biết bên nhận hiện dòng nào
        }
        $email = self::address($fromHeaders[0] ?? $from);
        $results = $values('X-Mailgun-Dkim-Check-Result');
        $signatures = $values('DKIM-Signature');
        // Đúng một kết quả và là Pass: thư tự chèn sẵn header này thì có hai dòng (của nó và của Mailgun), bị từ chối
        if (! $email || count($results) !== 1 || strcasecmp($results[0], 'pass') !== 0 || ! $signatures) {
            return null;
        }
        $domain = substr($email, strrpos($email, '@') + 1);
        foreach ($signatures as $sig) {
            $tag = fn (string $name) => preg_match('/(?:^|;)\s*'.$name.'\s*=\s*([^;]*)/i', $sig, $m) ? strtolower(preg_replace('/\s+/', '', $m[1])) : null;
            $signed = explode(':', (string) $tag('h'));
            if (rtrim((string) $tag('d'), '.') !== $domain || ! in_array('from', $signed, true) || $tag('l') !== null) {
                return null;
            }
        }

        return $email;
    }

    /** Một địa chỉ duy nhất trong ô From ("Tên <a@b>" hoặc "a@b"), chữ thường; nhiều địa chỉ hay sai dạng thì null. */
    public static function address(string $value): ?string
    {
        preg_match_all('/[^\s<>,;"()]+@[^\s<>,;"()]+/', $value, $m);
        if (count($m[0]) !== 1) {
            return null;
        }
        $email = strtolower($m[0][0]);

        return filter_var($email, FILTER_VALIDATE_EMAIL) ? $email : null;
    }

    /** Các địa chỉ trong ô To, theo thứ tự (Q6). */
    public static function addresses(string $value): array
    {
        preg_match_all('/[^\s<>,;"()]+@[^\s<>,;"()]+/', $value, $m);

        return array_values(array_unique(array_filter(array_map('strtolower', $m[0]), fn ($e) => filter_var($e, FILTER_VALIDATE_EMAIL))));
    }
}
