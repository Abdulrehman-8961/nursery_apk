<?php

namespace App\Mail;

use App\Models\Child;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

/** Sends the parent the link to their child's registration form, to finish or change it later. */
class ChildRegistrationLinkMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Child $child)
    {
    }

    public function build()
    {
        return $this->subject('Your registration for ' . $this->child->name . ' at ' . ($this->child->nursery?->name ?? 'the nursery'))
            ->view('emails.child-registration-link', ['child' => $this->child]);
    }
}
