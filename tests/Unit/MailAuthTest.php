<?php

namespace Tests\Unit;

use App\Support\MailAuth;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Q8: chỉ nhận ra người gửi khi DKIM đạt và mọi chữ ký có tên miền ký khớp tên miền From; SPF thôi không đủ.
 * Q12: địa chỉ Kairo phải ở To hoặc Cc đã ký, và Message-ID được ký (thư người khác nhận rồi gửi lại tới Kairo bị bỏ).
 */
class MailAuthTest extends TestCase
{
    const KAIRO = 'x+p3@in.kairo.test';

    const MID = ['Message-ID', '<abc@mail.gmail.com>'];

    private static function sig(string $d, string $h = 'from:to:cc:subject:message-id'): array
    {
        return ['DKIM-Signature', "v=1; a=rsa-sha256; c=relaxed/relaxed;\r\n d=$d; s=s1; h=$h; bh=abc; b=xyz"];
    }

    private static function to(string $value = self::KAIRO): array
    {
        return ['To', $value];
    }

    public function test_a_signed_message_from_the_same_domain_names_its_sender(): void
    {
        $headers = [['X-Mailgun-Dkim-Check-Result', 'Pass'], ['From', 'An Nguyen <An.Nguyen@Gmail.com>'], self::to('TA <ta@uit.edu.vn>, X+P3@In.Kairo.Test'), self::sig('gmail.com')];

        $this->assertSame('an.nguyen@gmail.com', MailAuth::sender([...$headers, self::MID], self::KAIRO));
        $this->assertSame('sv@gm.uit.edu.vn', MailAuth::sender([['X-Mailgun-Dkim-Check-Result', 'pass'], ['From', 'sv@gm.uit.edu.vn'], self::to(), self::sig('gm.uit.edu.vn'), self::MID], self::KAIRO));
        // không có dòng From trong header thì dùng trường `from` của Mailgun
        $this->assertSame('me@gmail.com', MailAuth::sender([['X-Mailgun-Dkim-Check-Result', 'Pass'], self::to(), self::sig('gmail.com'), self::MID], self::KAIRO, 'me@gmail.com'));
        // địa chỉ Kairo ở Cc (gửi cho TA, Cc Kairo), Cc được ký
        $cc = [['X-Mailgun-Dkim-Check-Result', 'Pass'], ['From', 'me@gmail.com'], self::to('ta@uit.edu.vn'), ['Cc', self::KAIRO], self::sig('gmail.com', 'from:to:cc:message-id')];
        $this->assertSame('me@gmail.com', MailAuth::sender([...$cc, self::MID], self::KAIRO));
    }

    public static function untrusted(): array
    {
        $pass = ['X-Mailgun-Dkim-Check-Result', 'Pass'];
        $from = ['From', 'boss@gmail.com'];
        $to = self::to();

        return [
            'no DKIM at all, only SPF' => [[['X-Mailgun-Spf', 'Pass'], $from, $to]],
            'DKIM failed' => [[['X-Mailgun-Dkim-Check-Result', 'Fail'], $from, $to, self::sig('gmail.com')]],
            'signed by another domain' => [[$pass, $from, $to, self::sig('evil.example')]],
            'look-alike domain' => [[$pass, $from, $to, self::sig('ail.com')]],
            'one of two signatures from another domain' => [[$pass, $from, $to, self::sig('gmail.com'), self::sig('evil.example')]],
            'a forged Pass next to the real Fail' => [[$pass, ['X-Mailgun-Dkim-Check-Result', 'Fail'], $from, $to, self::sig('gmail.com')]],
            'Pass but no signature' => [[$pass, $from, $to]],
            'two From lines' => [[$pass, $from, ['From', 'me@evil.example'], $to, self::sig('gmail.com')]],
            'two addresses in From' => [[$pass, ['From', '"boss@gmail.com" <me@evil.example>'], $to, self::sig('gmail.com')]],
            'signature without d=' => [[$pass, $from, $to, ['DKIM-Signature', 'v=1; s=s1; h=from:to:message-id; b=xyz']]],
            'signed by a parent domain' => [[$pass, ['From', 'sv@gm.uit.edu.vn'], $to, self::sig('uit.edu.vn')]],
            'signed by a public suffix' => [[$pass, ['From', 'me@evil.github.io'], $to, self::sig('github.io')]],
            'a forged Pass next to the real Pass' => [[$pass, $pass, $from, $to, self::sig('gmail.com')]],
            'From not among the signed headers' => [[$pass, $from, $to, self::sig('gmail.com', 'to:subject:message-id')]],
            'body length limit l= (text added after signing)' => [[$pass, $from, $to, ['DKIM-Signature', 'v=1; d=gmail.com; s=s1; h=From:To:Message-ID; l=120; b=xyz']]],
            // Q12: gửi lại thư người khác nhận được
            'Kairo only in Bcc (not in To or Cc)' => [[$pass, $from, self::to('friend@gmail.com'), self::sig('gmail.com')]],
            'a mail to the plain address sent on to a project' => [[$pass, $from, self::to('x@in.kairo.test'), self::sig('gmail.com')]],
            'To not among the signed headers' => [[$pass, $from, $to, self::sig('gmail.com', 'from:subject:message-id')]],
            'Kairo in an unsigned Cc' => [[$pass, $from, self::to('ta@uit.edu.vn'), ['Cc', self::KAIRO], self::sig('gmail.com', 'from:to:message-id')]],
            'Message-ID not signed' => [[$pass, $from, $to, self::sig('gmail.com', 'from:to:subject')]],
            'a second To line added' => [[$pass, $from, self::to('friend@gmail.com'), $to, self::sig('gmail.com')]],
            'a second Message-ID added (dodges the duplicate check)' => [[$pass, $from, $to, ['Message-ID', '<new@evil.example>'], self::sig('gmail.com')]],
            'Kairo only in a quoted display name' => [[$pass, $from, self::to('"'.self::KAIRO.'" <friend@gmail.com>'), self::sig('gmail.com')]],
            'Kairo only in a comment' => [[$pass, $from, self::to('friend@gmail.com ('.self::KAIRO.')'), self::sig('gmail.com')]],
        ];
    }

    #[DataProvider('untrusted')]
    public function test_anything_else_is_not_trusted(array $headers): void
    {
        $this->assertNull(MailAuth::sender([...$headers, self::MID], self::KAIRO));
    }

    public function test_to_lists_every_address_in_order(): void
    {
        $this->assertSame(['ta@uit.edu.vn', 'x+p3@kairo-mail.tech', 'b@x.org'],
            MailAuth::addresses('"Tâm, TA" <TA@uit.edu.vn>, x+p3@kairo-mail.tech; b@x.org, ta@uit.edu.vn, not-an-address'));
    }
}
