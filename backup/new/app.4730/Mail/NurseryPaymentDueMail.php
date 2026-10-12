<?php

namespace App\Mail;

use App\Models\Nursery;
use Carbon\Carbon;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class NurseryPaymentDueMail extends Mailable
{
    use Queueable, SerializesModels;

    public Nursery $nursery;
    public Carbon $dueDate;
    public Carbon $graceEnds;

    /**
     * Create a new message instance.
     *
     * @return void
     */
    public function __construct(Nursery $nursery, Carbon $dueDate, Carbon $graceEnds)
    {
        $this->nursery = $nursery;
        $this->dueDate = $dueDate;
        $this->graceEnds = $graceEnds;
    }

    /**
     * Build the message.
     *
     * @return $this
     */
    public function build()
    {
        return $this->subject('Payment due for ' . $this->nursery->name)
            ->markdown('emails.nursery-payment-due', [
                'nursery' => $this->nursery,
                'dueDate' => $this->dueDate,
                'graceEnds' => $this->graceEnds,
            ]);
    }
}
