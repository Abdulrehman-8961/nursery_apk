<?php

namespace App\Mail;

use App\Models\Nursery;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class NurseryPaymentReceiptMail extends Mailable
{
    use Queueable, SerializesModels;

    public Nursery $nursery;
    public array $details;

    /**
     * Create a new message instance.
     *
     * @return void
     */
    public function __construct(Nursery $nursery, array $details)
    {
        $this->nursery = $nursery;
        $this->details = $details;
    }

    /**
     * Build the message.
     *
     * @return $this
     */
    public function build()
    {
        return $this->subject('Payment received for ' . $this->nursery->name)
            ->markdown('emails.nursery-payment-receipt', [
                'nursery' => $this->nursery,
                'details' => $this->details,
            ]);
    }
}
