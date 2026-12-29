<?php

namespace App\Mail;

use App\Models\Nursery;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

/** Tells the Super Admin that a new nursery has signed up (spam sign-ups, client fix list 6). */
class NewNurserySignupMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Nursery $nursery, public ?User $owner)
    {
    }

    public function build()
    {
        return $this->subject('New nursery sign-up on NurseryFlow')
            ->view('emails.new-nursery-signup', ['nursery' => $this->nursery, 'owner' => $this->owner]);
    }
}
