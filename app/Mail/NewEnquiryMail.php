<?php

namespace App\Mail;

use App\Models\Enquiry;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

/** Tells the nursery owner that a family sent the enquiry form. */
class NewEnquiryMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Enquiry $enquiry)
    {
    }

    public function build()
    {
        return $this->subject('New enquiry: ' . $this->enquiry->child_name)
            ->view('emails.new-enquiry', ['enquiry' => $this->enquiry]);
    }
}
