<?php

namespace Tests\Unit;

use App\Support\MailAuth;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Tests\SignedMail;

/**
 * Q8: chỉ nhận ra người gửi khi Kairo tự kiểm được chữ ký DKIM (RFC 6376) của tên miền From; SPF hay header Mailgun không đủ.
 * Q12: địa chỉ Kairo phải ở To hoặc Cc đã ký, Message-ID được ký (thư người khác nhận rồi gửi lại tới Kairo bị bỏ).
 * Thư ở `Fixtures/dkim` ký bằng dkimpy (Python, độc lập), d=sender.test hoặc other.test, selector `sel`.
 */
class MailAuthTest extends TestCase
{
    const KAIRO = 'x+p3@inbox.kairo.test';

    private static function fixture(string $name): string
    {
        return (string) file_get_contents(__DIR__.'/../Fixtures/dkim/'.$name.'.eml');
    }

    /** DNS giả: khóa của dkimpy ở `sel._domainkey` của sender.test và other.test; $record thay bản ghi. */
    private static function dns(?string $record = null): MailAuth
    {
        $record ??= 'v=DKIM1; k=rsa; p='.file_get_contents(__DIR__.'/../Fixtures/dkim/sel.pub');

        return new MailAuth(fn (string $host) => in_array($host, ['sel._domainkey.sender.test', 'sel._domainkey.other.test'], true) ? [$record] : []);
    }

    public function test_mail_signed_by_an_independent_signer_names_its_sender(): void
    {
        // relaxed/relaxed, To gập dòng, ký thừa from và cc (như Gmail), thân có khoảng trắng thừa và dòng trống cuối
        $this->assertSame('ana@sender.test', self::dns()->sender(self::fixture('relaxed'), self::KAIRO));
        // simple/simple, địa chỉ Kairo ở Cc
        $this->assertSame('ana@sender.test', self::dns()->sender(self::fixture('simple'), 'x@inbox.kairo.test'));
        // thư tới Kairo xuống dòng bằng LF, có thêm header không ký ở đầu (Received của Mailgun)
        $lf = "Received: by mxa.mailgun.org\n".str_replace("\r\n", "\n", self::fixture('relaxed'));
        $this->assertSame('ana@sender.test', self::dns()->sender($lf, self::KAIRO));
        // relaxed bỏ qua khoảng trắng đổi trong header đã ký
        $spaced = str_replace('Subject:   Lab   report', "Subject: Lab\t report", self::fixture('relaxed'));
        $this->assertSame('ana@sender.test', self::dns()->sender($spaced, self::KAIRO));
    }

    public static function brokenFixtures(): array
    {
        $relaxed = self::fixture('relaxed');

        return [
            'body changed' => [str_replace('thứ Sáu', 'thứ Hai', $relaxed), null],
            'subject changed' => [str_replace('Lab   report', 'Lab   exam', $relaxed), null],
            'a Cc added (oversigned cc)' => [str_replace('Subject:', "Cc: boss@sender.test\r\nSubject:", $relaxed), null],
            'simple: header spacing changed' => [str_replace('Subject: Simple', 'Subject:  Simple', self::fixture('simple')), null],
            'simple: body spacing changed' => [str_replace('Line one  ', 'Line one ', self::fixture('simple')), null],
            'rsa-sha1' => [self::fixture('sha1'), null],
            'body length limit l=' => [self::fixture('length'), null],
            'Message-ID not signed' => [self::fixture('no-message-id'), null],
            'signed by another domain than From' => [self::fixture('other-domain'), null],
            'key of another signer' => [$relaxed, 'v=DKIM1; k=rsa; p='.file_get_contents(__DIR__.'/../Fixtures/dkim/other.pub')],
            'revoked key (empty p=)' => [$relaxed, 'v=DKIM1; k=rsa; p='],
            'key not for sha256' => [$relaxed, 'v=DKIM1; h=sha1; p='.file_get_contents(__DIR__.'/../Fixtures/dkim/sel.pub')],
        ];
    }

    #[DataProvider('brokenFixtures')]
    public function test_a_signature_that_does_not_verify_is_not_trusted(string $raw, ?string $record): void
    {
        $this->assertNull(self::dns($record)->sender($raw, self::KAIRO));
    }

    public function test_no_key_in_dns_is_not_trusted(): void
    {
        $this->assertNull((new MailAuth(fn () => []))->sender(self::fixture('relaxed'), self::KAIRO));
    }

    public function test_the_test_signer_is_trusted_and_names_the_sender(): void
    {
        $raw = SignedMail::raw(['From' => 'An Nguyen <An.Nguyen@Gmail.com>', 'To' => 'TA <ta@uit.edu.vn>, X+P3@Inbox.Kairo.Test', 'Subject' => 'Hi']);
        $this->assertSame('an.nguyen@gmail.com', SignedMail::trust()->sender($raw, self::KAIRO));
        $cc = SignedMail::raw(['From' => 'me@gmail.com', 'To' => 'ta@uit.edu.vn', 'Cc' => self::KAIRO]);
        $this->assertSame('me@gmail.com', SignedMail::trust()->sender($cc, self::KAIRO));
    }

    public function test_edge_cases_that_still_verify(): void
    {
        $trust = SignedMail::trust();
        $headers = ['From' => 'me@gmail.com', 'To' => self::KAIRO];
        // thân rỗng; thân có dãy khoảng trắng rất dài (relaxed gộp lại, không chậm)
        $this->assertSame('me@gmail.com', $trust->sender(SignedMail::raw($headers, ''), self::KAIRO));
        $this->assertSame('me@gmail.com', $trust->sender(SignedMail::raw($headers, 'a'.str_repeat(" \t", 500000)."b\r\n"), self::KAIRO));
        // chữ ký hỏng đứng trước chữ ký đạt
        $bad = "DKIM-Signature: v=1; a=rsa-sha256; d=gmail.com; s=sel; h=from:to:subject:message-id; bh=x; b=y\r\n";
        $this->assertSame('me@gmail.com', $trust->sender($bad.SignedMail::raw($headers), self::KAIRO));
    }

    public static function untrusted(): array
    {
        $from = 'boss@gmail.com';
        $mail = fn (array $headers, ...$args) => fn () => SignedMail::raw($headers + ['From' => $from, 'To' => self::KAIRO], ...$args);

        return [
            'not signed, only SPF' => [fn () => SignedMail::unsigned(['From' => $from, 'To' => self::KAIRO, 'Received-SPF' => 'pass'])],
            'forged Mailgun result headers' => [fn () => SignedMail::unsigned(['Authentication-Results' => 'mxa.mailgun.org; dkim=pass header.d=gmail.com',
                'X-Mailgun-Incoming' => 'Yes', 'From' => $from, 'To' => self::KAIRO])],
            'signed by another domain' => [$mail([], d: 'evil.example')],
            'look-alike domain' => [$mail([], d: 'ail.com')],
            'signed by a parent domain' => [$mail(['From' => 'sv@gm.uit.edu.vn'], d: 'uit.edu.vn')],
            'signed by a public suffix' => [$mail(['From' => 'me@evil.github.io'], d: 'github.io')],
            'From not signed' => [$mail([], h: 'to:subject:message-id')],
            'expired signature' => [$mail([], tags: 'x=1700000000;')],
            'two From lines' => [fn () => "From: me@evil.example\r\n".SignedMail::raw(['From' => $from, 'To' => self::KAIRO])],
            'two addresses in From' => [$mail(['From' => '"boss@gmail.com" <me@gmail.com>'])],
            // Q12: gửi lại thư người khác nhận được
            'Kairo only in Bcc (not in To or Cc)' => [$mail(['To' => 'friend@gmail.com'])],
            'a mail to the plain address sent on to a project' => [$mail(['To' => 'x@inbox.kairo.test'])],
            'To not signed' => [$mail([], h: 'from:subject:message-id')],
            'Kairo in an unsigned Cc' => [$mail(['To' => 'ta@uit.edu.vn', 'Cc' => self::KAIRO], h: 'from:to:message-id')],
            'a second To line added' => [fn () => 'To: '.self::KAIRO."\r\n".SignedMail::raw(['From' => $from, 'To' => 'friend@gmail.com'])],
            'a second Message-ID added' => [fn () => "Message-ID: <new@evil.example>\r\n".SignedMail::raw(['From' => $from, 'To' => self::KAIRO])],
            'Kairo only in a quoted display name' => [$mail(['To' => '"'.self::KAIRO.'" <friend@gmail.com>'])],
            'Kairo only in a comment' => [$mail(['To' => 'friend@gmail.com ('.self::KAIRO.')'])],
            // rà soát 2026-11-29: thư viện MIME đọc `Message_ID`, `T_o` như Message-ID, To; header Kairo dùng phải được ký
            'a Message_ID added (the MIME reader takes it as Message-ID)' => [fn () => "Message_ID: <new@evil.example>\r\n".SignedMail::raw(['From' => $from, 'To' => self::KAIRO])],
            'a T_o added (picks the assignee)' => [fn () => "T_o: boss@gmail.com\r\n".SignedMail::raw(['From' => $from, 'To' => self::KAIRO])],
            'Subject not signed' => [$mail([], h: 'from:to:message-id')],
            'Content-Type not signed' => [$mail(['Content-Type' => 'text/plain'], h: 'from:to:subject:message-id')],
            'To not signed when Kairo is in Cc' => [$mail(['To' => 'ta@uit.edu.vn', 'Cc' => self::KAIRO], h: 'from:cc:subject:message-id')],
            'a blank line before the headers' => [fn () => "\r\n".SignedMail::raw(['From' => $from, 'To' => self::KAIRO])],
            'an IP literal domain' => [$mail(['From' => 'boss@[127.0.0.1]'], d: '[127.0.0.1]')],
            // thư thật thân rỗng, ghép thân tùy ý có rất nhiều CRLF (regex lỗi từng làm thân thành rỗng)
            'a body added to a signed empty body' => [fn () => SignedMail::raw(['From' => $from, 'To' => self::KAIRO], '').'Evil'.str_repeat("\r\n", 300000).'x'],
        ];
    }

    #[DataProvider('untrusted')]
    public function test_anything_else_is_not_trusted(callable $raw): void
    {
        $this->assertNull(SignedMail::trust()->sender($raw(), self::KAIRO));
    }

    public function test_to_lists_every_address_in_order(): void
    {
        $this->assertSame(['ta@uit.edu.vn', 'x+p3@kairo-mail.tech', 'b@x.org'],
            MailAuth::addresses("\"Tâm, TA\" <TA@uit.edu.vn>,\r\n x+p3@kairo-mail.tech; b@x.org, ta@uit.edu.vn, not-an-address"));
    }
}
