<?php

namespace App\Console\Commands;

use App\Services\ParentInvoicing;
use Illuminate\Console\Command;

/** Daily: email parents about overdue invoices (no more often than each nursery's "reminder every" days). */
class SendInvoiceReminders extends Command
{
    protected $signature = 'invoices:send-reminders';

    protected $description = 'Email parents a reminder for overdue invoices';

    public function handle(): int
    {
        $sent = ParentInvoicing::sendReminders();
        $this->info($sent . ' reminder(s) sent.');

        return self::SUCCESS;
    }
}
