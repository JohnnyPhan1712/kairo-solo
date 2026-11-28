<?php

namespace Tests;

use App\Support\MailAuth;
use OpenSSLAsymmetricKey;

/**
 * Thư gốc (raw MIME) có chữ ký DKIM thật cho test, ký bằng khóa thử tạo lúc chạy (relaxed/relaxed như Gmail). `trust()` là
 * MailAuth thấy khóa thử ở mọi tên miền. Bộ kiểm chữ ký được đối chiếu với thư ký bằng dkimpy ở `Fixtures/dkim` (MailAuthTest).
 */
final class SignedMail
{
    private static ?OpenSSLAsymmetricKey $key = null;

    public static function trust(): MailAuth
    {
        return new MailAuth(fn () => [self::record()]);
    }

    public static function record(): string
    {
        $pem = openssl_pkey_get_details(self::key())['key'];

        return 'v=DKIM1; k=rsa; p='.preg_replace('/-----[^-]+-----|\s/', '', $pem);
    }

    /**
     * @param  array<string, string>  $headers  theo thứ tự trong thư; thiếu Message-ID thì thêm
     * @param  string  $tags  thẻ thêm vào chữ ký, ví dụ `x=1;`
     */
    public static function raw(array $headers, string $body = "Hello\r\n", ?string $d = null, string $h = 'content-type:from:to:cc:subject:date:message-id:from:cc', string $tags = ''): string
    {
        $headers += ['Message-ID' => '<'.bin2hex(random_bytes(8)).'@mail.test>'];
        $from = (string) MailAuth::address($headers['From'] ?? '');
        $d ??= substr($from, strrpos($from, '@') + 1);
        $relaxed = fn (string $name, string $value) => strtolower($name).':'.trim((string) preg_replace('/\s+/', ' ', $value));
        $canonBody = (string) preg_replace(['/[ \t]+(?=\r\n|\z)/', '/[ \t]+/', '/(\r\n)+\z/'], ['', ' ', ''], $body);
        $bh = base64_encode(hash('sha256', $canonBody === '' ? '' : $canonBody."\r\n", true));

        $data = '';
        $used = [];
        foreach (explode(':', $h) as $name) {
            foreach ($headers as $key => $value) {
                if (strcasecmp($key, $name) === 0 && ! isset($used[$key])) {
                    $used[$key] = true;
                    $data .= $relaxed($key, $value)."\r\n";
                }
            }
        }
        $sig = "v=1; a=rsa-sha256; c=relaxed/relaxed; d=$d; s=sel; $tags h=$h; bh=$bh; b=";
        openssl_sign($data.$relaxed('DKIM-Signature', $sig), $b, self::key(), OPENSSL_ALGO_SHA256);

        return "DKIM-Signature: $sig".base64_encode($b)."\r\n".self::unsigned($headers, $body);
    }

    /** @param  array<string, string>  $headers */
    public static function unsigned(array $headers, string $body = "Hello\r\n"): string
    {
        $headers += ['Message-ID' => '<'.bin2hex(random_bytes(8)).'@mail.test>'];

        return implode('', array_map(fn ($k, $v) => "$k: $v\r\n", array_keys($headers), $headers))."\r\n".$body;
    }

    private static function key(): OpenSSLAsymmetricKey
    {
        if (! self::$key) {
            // Windows không có sẵn openssl.cnf thì openssl_pkey_new trả false: đưa một file cấu hình tối thiểu
            $config = tempnam(sys_get_temp_dir(), 'ossl');
            file_put_contents($config, "[req]\ndistinguished_name = dn\n[dn]\n");
            $key = openssl_pkey_new(['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA, 'config' => $config]);
            unlink($config);
            self::$key = $key ?: throw new \RuntimeException('openssl_pkey_new: '.openssl_error_string());
        }

        return self::$key;
    }
}
