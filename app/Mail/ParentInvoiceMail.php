<?php

namespace App\Mail;

use App\Models\Invoice;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

/** A parent invoice email (new invoice, or a reminder when it is overdue) with the link to view and pay. */
class ParentInvoiceMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Invoice $invoice, public bool $reminder = false)
    {
    }

    public function build()
    {
        $nurseryName = $this->invoice->nursery?->name ?? config('app.name');
        $subject = $this->reminder
            ? 'Reminder: invoice ' . $this->invoice->number . ' is overdue'
            : 'Invoice ' . $this->invoice->number . ' from ' . $nurseryName;

        return $this->subject($subject)->markdown('emails.parent-invoice', [
            'invoice' => $this->invoice,
            'nurseryName' => $nurseryName,
            'reminder' => $this->reminder,
        ]);
    }
}
