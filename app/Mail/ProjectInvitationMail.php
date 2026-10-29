<?php

namespace App\Mail;

use App\Models\ProjectInvitation;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/** UC16 bước 2: email chứa link /invitations/{token}, hạn 7 ngày (BR32). */
class ProjectInvitationMail extends Mailable
{
    public function __construct(public ProjectInvitation $invitation) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->invitation->inviter->name.' invited you to '.$this->invitation->project->name.' on Kairo');
    }

    public function content(): Content
    {
        return new Content(text: 'mail.invitation');
    }
}
