<?php

namespace App\Mail;

use App\Models\StaffInvitation;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class StaffInvitationMail extends Mailable
{
    use Queueable, SerializesModels;

    public StaffInvitation $invitation;
    public string $inviteUrl;

    public function __construct(StaffInvitation $invitation, string $inviteUrl)
    {
        $this->invitation = $invitation;
        $this->inviteUrl = $inviteUrl;
    }

    public function build()
    {
        return $this->subject('Staff invitation')
            ->view('emails.staff-invitation');
    }
}
