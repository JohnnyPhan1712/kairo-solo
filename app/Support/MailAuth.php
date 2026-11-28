<?php

namespace App\Support;

/**
 * Email forwarding kiểu Asana (Q8): email người gửi đã được xác thực, để thư tới địa chỉ chung nhận ra người. Chỉ tin khi Mailgun
 * báo DKIM đạt và mọi chữ ký DKIM có tên miền ký (`d=`) trùng đúng tên miền của From, ký cả ô From, không có `l=` (phần thân
 * thêm sau chữ ký), và địa chỉ Kairo nằm ở To hoặc Cc đã ký (Q12). SPF thôi không đủ. Trùng đúng, không nhận tên miền cha: `d=com` hay `d=github.io` không ký thay ai được.
 * shortcut: dựa vào header Mailgun `X-Mailgun-Dkim-Check-Result` (chỉ Pass/Fail, phải có đúng một dòng) và `d=` của từng
 * `DKIM-Signature`, chưa thử với thư thật (bước 0 của kế hoạch). KHÔNG gộp main trước khi thư thật xác nhận Mailgun luôn tự
 * ghi header này (cả thư không ký) để thư không tự chèn được; thêm DMARC khi biết tên trường của Mailgun.
 */
class MailAuth
{
    /**
     * @param  list<array{0: string, 1: string}>  $headers  `message-headers` của Mailgun: các cặp [tên, giá trị] theo thứ tự trong thư
     */
    public static function sender(array $headers, string $recipient, string $from = ''): ?string
    {
        $values = fn (string $name) => array_values(array_map(fn ($h) => trim($h[1]), array_filter($headers, fn ($h) => strcasecmp($h[0], $name) === 0)));

        [$fromHeaders, $to, $cc] = [$values('From'), $values('To'), $values('Cc')];
        // hai dòng cùng tên: dòng chèn thêm có thể không nằm trong chữ ký, không biết bên nhận dùng dòng nào; Message-ID phải đúng
        // một dòng, không thì chèn Message-ID mới lên trên mỗi lần gửi lại là lách được chặn trùng (rà soát)
        if (count($fromHeaders) > 1 || count($to) > 1 || count($cc) > 1 || count($values('Message-ID')) !== 1) {
            return null;
        }
        $email = self::address($fromHeaders[0] ?? $from);
        // Q12: địa chỉ Kairo phải trùng đúng một địa chỉ ở To hoặc Cc (không nhận Bcc): thư người khác nhận được rồi gửi lại
        // tới Kairo (chữ ký vẫn đạt vì phong bì không được ký) không có địa chỉ Kairo ở đó
        $named = match (true) {
            in_array(strtolower($recipient), self::addresses($to[0] ?? ''), true) => 'to',
            in_array(strtolower($recipient), self::addresses($cc[0] ?? ''), true) => 'cc',
            default => null,
        };
        $results = $values('X-Mailgun-Dkim-Check-Result');
        $signatures = $values('DKIM-Signature');
        // Đúng một kết quả và là Pass: thư tự chèn sẵn header này thì có hai dòng (của nó và của Mailgun), bị từ chối
        if (! $email || ! $named || count($results) !== 1 || strcasecmp($results[0], 'pass') !== 0 || ! $signatures) {
            return null;
        }
        $domain = substr($email, strrpos($email, '@') + 1);
        foreach ($signatures as $sig) {
            $tag = fn (string $name) => preg_match('/(?:^|;)\s*'.$name.'\s*=\s*([^;]*)/i', $sig, $m) ? strtolower(preg_replace('/\s+/', '', $m[1])) : null;
            $signed = explode(':', (string) $tag('h'));
            // ký cả From, ô có địa chỉ Kairo, Message-ID (không ký thì đổi Message-ID là gửi lại được mãi, lách chặn trùng)
            if (rtrim((string) $tag('d'), '.') !== $domain || array_diff(['from', $named, 'message-id'], $signed) || $tag('l') !== null) {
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

    /**
     * Các địa chỉ trong ô To/Cc, theo thứ tự (Q6, Q12). Bỏ tên hiển thị trong ngoặc kép và chú thích (...), có <...> thì chỉ lấy
     * phần đó: `"x+p5@kairo" <evil@x>` là địa chỉ evil@x, không phải địa chỉ Kairo.
     *
     * @return list<string>
     */
    public static function addresses(string $value): array
    {
        $value = (string) preg_replace(['/"(?:[^"\\\\]|\\\\.)*"/', '/\([^()]*\)/'], ' ', $value);
        $list = [];
        foreach (preg_split('/[,;]/', $value) ?: [] as $part) {
            $email = strtolower(trim(preg_match('/<([^<>]*)>/', $part, $m) ? $m[1] : $part));
            filter_var($email, FILTER_VALIDATE_EMAIL) && $list[] = $email;
        }

        return array_values(array_unique($list));
    }
}
