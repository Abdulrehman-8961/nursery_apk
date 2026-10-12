<?php

namespace App\Mail;

use App\Models\Child;
use App\Models\Nursery;
use Carbon\Carbon;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class DailyAttendanceSummaryMail extends Mailable
{
    use Queueable, SerializesModels;

    public Nursery $nursery;
    public Child $child;
    public Carbon $startDate;
    public Carbon $endDate;
    public array $rows;

    /**
     * @param array<int, array{date:string, am_in:?string, am_out:?string, pm_in:?string, pm_out:?string}> $rows
     */
    public function __construct(Nursery $nursery, Child $child, Carbon $startDate, Carbon $endDate, array $rows)
    {
        $this->nursery = $nursery;
        $this->child = $child;
        $this->startDate = $startDate;
        $this->endDate = $endDate;
        $this->rows = $rows;
    }

    public function build()
    {
        $subject = 'Attendance report: ' . $this->child->name
            . ' (' . $this->startDate->toDateString() . ' to ' . $this->endDate->toDateString() . ')';

        return $this->subject($subject)
            ->view('emails.daily_attendance_summary');
    }
}
 