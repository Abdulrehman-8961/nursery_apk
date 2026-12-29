<?php

namespace App\Mail;

use App\Models\ParentInvitation;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

/** Invites a parent to the family area, or tells an existing parent that another child was added. */
class ParentInvitationMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public ParentInvitation $invitation, public bool $alreadyHasAccount = false)
    {
    }

    public function build()
    {
        $nursery = $this->invitation->nursery?->name ?? config('app.name');

        return $this->subject($this->alreadyHasAccount
                ? $this->invitation->child?->name . ' was added to your ' . $nursery . ' account'
                : 'See ' . $this->invitation->child?->name . "'s day at " . $nursery)
            ->view('emails.parent-invitation', [
                'invitation' => $this->invitation,
                'nurseryName' => $nursery,
                'alreadyHasAccount' => $this->alreadyHasAccount,
                'link' => $this->alreadyHasAccount ? route('login') : $this->invitation->url(),
            ]);
    }
}
