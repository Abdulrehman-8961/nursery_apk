<?php

namespace App\Mail;

use App\Models\Child;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

/** Tells the nursery owner that a parent registered a new child through the registration link. */
class NewChildRegistrationMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Child $child)
    {
    }

    public function build()
    {
        return $this->subject('New child registration: ' . $this->child->name)
            ->view('emails.new-child-registration', ['child' => $this->child]);
    }
}
