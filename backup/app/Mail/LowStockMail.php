<?php

namespace App\Mail;

use App\Models\LowStockList;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class LowStockMail extends Mailable
{
    use Queueable, SerializesModels;

    public LowStockList $list;

    public function __construct(LowStockList $list)
    {
        $this->list = $list;
    }

    public function build()
    {
        $nurseryName = $this->list->nursery?->name ?: 'Nursery';
        $subject = "Low Stock List - {$nurseryName}";

        return $this->subject($subject)
            ->view('emails.low_stock')
            ->with([
                'list' => $this->list,
            ]);
    }
}

