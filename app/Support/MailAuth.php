<?php

namespace App\Support;

use Closure;
use OpenSSLAsymmetricKey;

/**
 * Email forwarding kiểu Asana (Q8, Q12): email người gửi đã xác thực, để thư tới địa chỉ chung nhận ra người. Kairo tự kiểm chữ ký
 * DKIM trên thư gốc (RFC 6376), không tin header Mailgun (bước 0, 2026-11-29: thư gửi qua Mailgun SMTP chèn được
 * `Authentication-Results` giả). Cần một chữ ký `rsa-sha256` đạt, có `d=` trùng đúng tên miền From (không nhận tên miền cha:
 * `d=com` không ký thay ai được), `h=` có `from`, ô To/Cc chứa địa chỉ Kairo và `message-id`, không có `l=`. SPF thôi không đủ.
 * shortcut: chưa kiểm `ed25519-sha256` (Gmail, Outlook ký RSA), thêm khi có người gửi chỉ ký ed25519.
 * shortcut: hỏi DNS ngay trong webhook, không cache, tối đa MAX_SIGNATURES lần; cache theo tên DNS nếu webhook chậm.
 */
class MailAuth
{
    const MIN_KEY_BITS = 1024;      // RFC 8301: khóa ngắn hơn không tin

    const MAX_SIGNATURES = 3;       // mỗi chữ ký tốn một lần hỏi DNS (tên miền do người gửi chọn) và một lần băm thân thư

    /**
     * Header Kairo dùng cho việc (người gửi, To giao việc, tiêu đề, chặn trùng, cách đọc thân thư). Thư viện đọc MIME gộp tên header
     * chỉ theo chữ và số (`T_o`, `Message_ID` là To, Message-ID): tên viết khác kiểu đó thì bỏ thư, không thì header không ký chen
     * vào được (rà soát 2026-11-29).
     */
    const USED = ['from' => 'From', 'to' => 'To', 'cc' => 'Cc', 'messageid' => 'Message-ID', 'subject' => 'Subject', 'contenttype' => 'Content-Type'];

    const MAX_SIGNED_HEADERS = 100; // `h=` dài bất thường thì bỏ (chọn dòng header là vòng lặp lồng)

    /** @var Closure(string): list<string> bản ghi TXT của một tên DNS */
    private Closure $txt;

    /** @param  (Closure(string): list<string>)|null  $txt  thay DNS trong test */
    public function __construct(?Closure $txt = null)
    {
        $this->txt = $txt ?? fn (string $host) => array_map(fn ($r) => implode('', $r['entries'] ?? [$r['txt'] ?? '']),
            @dns_get_record($host, DNS_TXT) ?: []); // không có bản ghi hay lỗi DNS thì mảng rỗng, chữ ký không đạt
    }

    /** Email (chữ thường) của người gửi thư gốc $raw tới $recipient nếu chữ ký DKIM xác thực được, không thì null. */
    public function sender(string $raw, string $recipient): ?string
    {
        // dòng trống hay khoảng trắng ở đầu: thư viện đọc MIME thấy thư không có header, khác phần được kiểm
        if ($raw === '' || ctype_space($raw[0]) || str_contains($raw, "\0")) {
            return null;
        }
        [$fields, $body] = self::split($raw);
        foreach ($fields as [$name]) {
            $canonical = self::USED[preg_replace('/[^a-z0-9]/', '', strtolower($name))] ?? null;
            if ($canonical && strcasecmp($name, $canonical) !== 0) {
                return null;
            }
        }
        $named = fn (string $name) => array_values(array_filter($fields, fn ($f) => strcasecmp($f[0], $name) === 0));
        [$from, $to, $cc] = [$named('From'), $named('To'), $named('Cc')];
        // hai dòng cùng tên: dòng chèn thêm có thể không nằm trong chữ ký, không biết bên nhận dùng dòng nào; Message-ID phải đúng
        // một dòng, không thì chèn Message-ID mới lên trên mỗi lần gửi lại là lách được chặn trùng
        if (count($from) !== 1 || count($to) > 1 || count($cc) > 1 || count($named('Message-ID')) !== 1
            || count($named('Subject')) > 1 || count($named('Content-Type')) > 1) {
            return null;
        }
        $email = self::address(self::value($from[0][1]));
        $recipient = strtolower(trim($recipient));
        // Q12: địa chỉ Kairo phải ở To hoặc Cc (không nhận Bcc): thư người khác nhận được rồi gửi lại tới Kairo (phong bì không
        // được ký) không có địa chỉ Kairo ở đó
        $box = match (true) {
            $to && in_array($recipient, self::addresses(self::value($to[0][1])), true) => 'to',
            $cc && in_array($recipient, self::addresses(self::value($cc[0][1])), true) => 'cc',
            default => null,
        };
        $domain = $email ? substr($email, strrpos($email, '@') + 1) : '';
        // tên miền thường (không `[1.2.3.4]`): dùng để hỏi DNS khóa ký
        if (! $box || ! preg_match('/^[a-z0-9-]+(\.[a-z0-9-]+)+$/', $domain)) {
            return null;
        }
        // phải ký mọi header Kairo dùng: To giao việc (Q6) kể cả khi địa chỉ Kairo ở Cc, Subject là tên việc, Content-Type quyết
        // định phần nào là nội dung, phần nào là tệp
        // (ký thừa khi thư không có Content-Type: không chèn thêm được). Content-Transfer-Encoding không bắt: Gmail không ký, người
        // chèn vào chỉ làm hỏng phần thân đã ký, không chọn được nội dung
        $required = array_merge(['from', 'to', 'message-id', 'subject', 'content-type'], $cc ? ['cc'] : []);
        foreach (array_slice($named('DKIM-Signature'), 0, self::MAX_SIGNATURES) as $signature) {
            if ($this->verifies($signature[1], $fields, $body, $domain, $required)) {
                return $email;
            }
        }

        return null;
    }

    /**
     * @param  list<array{0: string, 1: string}>  $fields
     * @param  list<string>  $required  header bắt buộc có trong `h=`
     */
    private function verifies(string $field, array $fields, string $body, string $domain, array $required): bool
    {
        $tags = self::tags(self::value($field));
        $tag = fn (string $name) => $tags[$name] ?? null;
        $signed = array_map(fn ($h) => strtolower(trim($h)), explode(':', (string) $tag('h')));
        [$headerCanon, $bodyCanon] = explode('/', strtolower((string) ($tag('c') ?? 'simple')), 2) + [1 => 'simple'];
        $selector = (string) $tag('s');
        $expires = $tag('x');

        if (! $tags || $tag('v') !== '1' || strtolower((string) $tag('a')) !== 'rsa-sha256' || $tag('l') !== null
            || strtolower(rtrim((string) $tag('d'), '.')) !== $domain || array_diff($required, $signed)
            || count($signed) > self::MAX_SIGNED_HEADERS
            || array_diff([$headerCanon, $bodyCanon], ['simple', 'relaxed'])
            || ($expires !== null && (! ctype_digit($expires) || (int) $expires < time()))
            || ! preg_match('/^[a-z0-9_-]+(\.[a-z0-9_-]+)*$/i', $selector)) {
            return false;
        }
        $canonical = self::canonicalBody($body, $bodyCanon);
        if ($canonical === null || ! hash_equals(base64_encode(hash('sha256', $canonical, true)), (string) preg_replace('/\s+/', '', (string) $tag('bh')))) {
            return false;
        }
        $key = $this->key("$selector._domainkey.$domain");
        // dòng DKIM-Signature ký với b= rỗng, đứng cuối, không có CRLF cuối (RFC 6376 3.7); regex lỗi thì dữ liệu sai, chữ ký không đạt
        $data = self::signedHeaders($fields, $signed, $headerCanon, $field)
            .self::canonicalHeader((string) preg_replace('/(^|[:;])(\s*b\s*=)[^;]*/', '$1$2', $field), $headerCanon);
        $signature = base64_decode((string) preg_replace('/\s+/', '', (string) $tag('b')), true);

        return $key && $signature !== false && openssl_verify($data, $signature, $key, OPENSSL_ALGO_SHA256) === 1;
    }

    /** Khóa RSA công khai từ bản ghi `{s}._domainkey.{d}`; bỏ khóa thu hồi (`p=` rỗng), khóa khác RSA, khóa ngắn. */
    private function key(string $host): ?OpenSSLAsymmetricKey
    {
        foreach (($this->txt)($host) as $record) {
            $tags = self::tags($record);
            $p = (string) preg_replace('/\s+/', '', $tags['p'] ?? '');
            if (! $tags || ($tags['v'] ?? 'DKIM1') !== 'DKIM1' || strtolower($tags['k'] ?? 'rsa') !== 'rsa' || $p === ''
                || (isset($tags['h']) && ! in_array('sha256', array_map('trim', explode(':', strtolower($tags['h']))), true))) {
                continue;
            }
            $key = openssl_pkey_get_public("-----BEGIN PUBLIC KEY-----\n".chunk_split($p, 64, "\n")."-----END PUBLIC KEY-----\n");
            if ($key && (openssl_pkey_get_details($key)['bits'] ?? 0) >= self::MIN_KEY_BITS) {
                return $key;
            }
        }

        return null;
    }

    /**
     * Tách thư thành các dòng header (giữ nguyên byte, cả phần gập dòng) và phần thân; LF lẻ đổi thành CRLF như trên SMTP.
     *
     * @return array{0: list<array{0: string, 1: string}>, 1: string} [[tên, nguyên dòng], ...], thân
     */
    private static function split(string $raw): array
    {
        $raw = preg_replace('/\r?\n/', "\r\n", $raw) ?? ''; // lỗi regex: không có header nào, không nhận ra ai
        [$head, $body] = explode("\r\n\r\n", $raw, 2) + [1 => ''];
        $fields = [];
        foreach (preg_split('/\r\n(?![ \t])/', $head) ?: [] as $line) {
            str_contains($line, ':') && $fields[] = [rtrim(strstr($line, ':', true), " \t"), $line];
        }

        return [$fields, $body];
    }

    /**
     * Mỗi tên trong `h=` lấy dòng cùng tên chưa dùng, tính từ dưới lên; hết dòng thì không thêm gì (ký thừa, RFC 6376 5.4.2).
     *
     * @param  list<array{0: string, 1: string}>  $fields
     * @param  list<string>  $signed
     * @param  string  $self  chữ ký đang kiểm, không tự ký chính nó (RFC 6376 5.4)
     */
    private static function signedHeaders(array $fields, array $signed, string $canon, string $self): string
    {
        $used = [];
        $data = '';
        foreach ($signed as $name) {
            for ($i = count($fields) - 1; $i >= 0; $i--) {
                if (! isset($used[$i]) && strcasecmp($fields[$i][0], $name) === 0 && $fields[$i][1] !== $self) {
                    $used[$i] = true;
                    $data .= self::canonicalHeader($fields[$i][1], $canon)."\r\n";
                    break;
                }
            }
        }

        return $data;
    }

    private static function canonicalHeader(string $field, string $canon): string
    {
        if ($canon === 'simple') {
            return $field;
        }
        [$name, $value] = explode(':', $field, 2);

        return strtolower(rtrim($name, " \t")).':'.trim((string) preg_replace('/[ \t]+/', ' ', str_replace("\r\n", '', $value)), ' ');
    }

    /** null khi regex lỗi (giới hạn PCRE): coi là không đạt, không được thành thân rỗng (thư thật thân rỗng ghép thân tùy ý vào) */
    private static function canonicalBody(string $body, string $canon): ?string
    {
        if ($canon === 'relaxed') {
            // gộp khoảng trắng rồi bỏ khoảng trắng cuối dòng bằng str_replace: tuyến tính (regex nhìn trước là O(n²) với dãy dài)
            if (($body = preg_replace('/[ \t]++/', ' ', $body)) === null) {
                return null;
            }
            $body = str_replace(" \r\n", "\r\n", $body);
            str_ends_with($body, ' ') && $body = substr($body, 0, -1);
        }
        // bỏ mọi CRLF ở cuối, không dùng regex: chuỗi CRLF rất dài làm PCRE hết stack
        $length = strlen($body);
        while ($length >= 2 && $body[$length - 2] === "\r" && $body[$length - 1] === "\n") {
            $length -= 2;
        }
        $body = substr($body, 0, $length);

        // simple: thân rỗng vẫn là một CRLF; relaxed: thân rỗng là rỗng (RFC 6376 3.4.3, 3.4.4)
        return $body === '' && $canon === 'relaxed' ? '' : $body."\r\n";
    }

    /**
     * Danh sách thẻ `tên=giá trị; ...` của DKIM-Signature hay bản ghi khóa; sai dạng hoặc trùng tên thẻ thì rỗng.
     *
     * @return array<string, string>
     */
    private static function tags(string $value): array
    {
        $tags = [];
        foreach (explode(';', $value) as $part) {
            if (trim($part) === '') {
                continue;
            }
            [$name, $val] = array_map('trim', explode('=', $part, 2)) + [1 => null];
            if ($val === null || ! preg_match('/^[a-z][a-z0-9_]*$/i', $name) || isset($tags[$name])) {
                return [];
            }
            $tags[$name] = $val;
        }

        return $tags;
    }

    /** Phần sau dấu hai chấm của một dòng header. */
    private static function value(string $field): string
    {
        return substr($field, strpos($field, ':') + 1);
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
        $value = (string) preg_replace(['/\r\n[ \t]/', '/"(?:[^"\\\\]|\\\\.)*"/', '/\([^()]*\)/'], [' ', ' ', ' '], $value);
        $list = [];
        foreach (preg_split('/[,;]/', $value) ?: [] as $part) {
            $email = strtolower(trim(preg_match('/<([^<>]*)>/', $part, $m) ? $m[1] : $part));
            filter_var($email, FILTER_VALIDATE_EMAIL) && $list[] = $email;
        }

        return array_values(array_unique($list));
    }
}
