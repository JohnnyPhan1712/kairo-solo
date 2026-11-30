<?php

namespace App\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * Module Thông báo (UC11.01, UC11.02). Một lớp cho bốn loại email chữ thường: $kind chọn view `mail.{kind}`
 * (reminders, your-day, mentions, test); $data là dữ liệu đã dựng sẵn thành chuỗi.
 */
class NotificationMail extends Mailable
{
    public bool $afterCommit = true; // rà soát P4: chỉ có tác dụng khi gọi queue() (thư trong request); cron vẫn send()

    public function __construct(public string $kind, public string $subjectLine, public array $data = []) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->subjectLine);
    }

    public function content(): Content
    {
        return new Content(text: 'mail.'.$this->kind, with: $this->data);
    }
}
