<?php

namespace App\Mail;

use App\Models\ProjectInvitation;
use Illuminate\Contracts\Queue\ShouldQueueAfterCommit;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\Attributes\DeleteWhenMissingModels;
use Illuminate\Queue\SerializesModels;

/** UC04.03 bước 2: email chứa link /invitations/{token}, hạn 7 ngày (BR04.02). Rà soát P4: luôn qua hàng đợi, sau khi commit. */
#[DeleteWhenMissingModels] // lời mời đã thu hồi trước khi worker gửi: bỏ job, không vào failed_jobs
class ProjectInvitationMail extends Mailable implements ShouldQueueAfterCommit
{
    use SerializesModels;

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
