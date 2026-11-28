<?php

namespace Tests\Unit;

use App\Support\MailAuth;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/** Q8: chỉ nhận ra người gửi khi DKIM đạt và mọi chữ ký có tên miền ký khớp tên miền From; SPF thôi không đủ. */
class MailAuthTest extends TestCase
{
    private static function sig(string $d): array
    {
        return ['DKIM-Signature', "v=1; a=rsa-sha256; c=relaxed/relaxed;\r\n d=$d; s=s1; h=from:to; bh=abc; b=xyz"];
    }

    public function test_a_signed_message_from_the_same_domain_names_its_sender(): void
    {
        $headers = [['X-Mailgun-Dkim-Check-Result', 'Pass'], ['From', 'An Nguyen <An.Nguyen@Gmail.com>'], self::sig('gmail.com')];

        $this->assertSame('an.nguyen@gmail.com', MailAuth::sender($headers));
        $this->assertSame('sv@gm.uit.edu.vn', MailAuth::sender([['X-Mailgun-Dkim-Check-Result', 'pass'], ['From', 'sv@gm.uit.edu.vn'], self::sig('gm.uit.edu.vn')]));
        // không có dòng From trong header thì dùng trường `from` của Mailgun
        $this->assertSame('me@gmail.com', MailAuth::sender([['X-Mailgun-Dkim-Check-Result', 'Pass'], self::sig('gmail.com')], 'me@gmail.com'));
    }

    public static function untrusted(): array
    {
        $pass = ['X-Mailgun-Dkim-Check-Result', 'Pass'];
        $from = ['From', 'boss@gmail.com'];

        return [
            'no DKIM at all, only SPF' => [[['X-Mailgun-Spf', 'Pass'], $from]],
            'DKIM failed' => [[['X-Mailgun-Dkim-Check-Result', 'Fail'], $from, self::sig('gmail.com')]],
            'signed by another domain' => [[$pass, $from, self::sig('evil.example')]],
            'look-alike domain' => [[$pass, $from, self::sig('ail.com')]],
            'one of two signatures from another domain' => [[$pass, $from, self::sig('gmail.com'), self::sig('evil.example')]],
            'a forged Pass next to the real Fail' => [[$pass, ['X-Mailgun-Dkim-Check-Result', 'Fail'], $from, self::sig('gmail.com')]],
            'Pass but no signature' => [[$pass, $from]],
            'two From lines' => [[$pass, $from, ['From', 'me@evil.example'], self::sig('gmail.com')]],
            'two addresses in From' => [[$pass, ['From', '"boss@gmail.com" <me@evil.example>'], self::sig('gmail.com')]],
            'signature without d=' => [[$pass, $from, ['DKIM-Signature', 'v=1; s=s1; h=from; b=xyz']]],
            'signed by a parent domain' => [[$pass, ['From', 'sv@gm.uit.edu.vn'], self::sig('uit.edu.vn')]],
            'signed by a public suffix' => [[$pass, ['From', 'me@evil.github.io'], self::sig('github.io')]],
            'a forged Pass next to the real Pass' => [[$pass, $pass, $from, self::sig('gmail.com')]],
            'From not among the signed headers' => [[$pass, $from, ['DKIM-Signature', 'v=1; d=gmail.com; s=s1; h=to:subject; b=xyz']]],
            'body length limit l= (text added after signing)' => [[$pass, $from, ['DKIM-Signature', 'v=1; d=gmail.com; s=s1; h=From:To; l=120; b=xyz']]],
        ];
    }

    #[DataProvider('untrusted')]
    public function test_anything_else_is_not_trusted(array $headers): void
    {
        $this->assertNull(MailAuth::sender($headers));
    }

    public function test_to_lists_every_address_in_order(): void
    {
        $this->assertSame(['ta@uit.edu.vn', 'x+p3@kairo-mail.tech', 'b@x.org'],
            MailAuth::addresses('"Tâm, TA" <TA@uit.edu.vn>, x+p3@kairo-mail.tech; b@x.org, ta@uit.edu.vn, not-an-address'));
    }
}
