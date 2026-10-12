<?php

namespace App\Console\Commands;

use App\Mail\DailyAttendanceSummaryMail;
use App\Models\AttendanceDispatchLog;
use App\Models\Child;
use App\Models\Nursery;
use App\Services\AttendanceReportService;
use App\Services\SmsService;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;

class SendDailyAttendanceSummary extends Command
{
    protected $signature = 'attendance:send-daily {--date=} {--nursery_id=} {--sms} {--email}';

    protected $description = 'Send daily AM/PM attendance summary to parents (email and/or sms) and store dispatch logs.';

    public function handle(SmsService $smsService): int
    {
        $date = $this->option('date') ? Carbon::parse((string) $this->option('date'))->startOfDay() : Carbon::today();
        $nurseryId = $this->option('nursery_id') ? (int) $this->option('nursery_id') : null;
        $startDate = $date->copy();
        $endDate = $date->copy();

        $sendSms = (bool) $this->option('sms');
        $sendEmail = (bool) $this->option('email');
        if (!$sendSms && !$sendEmail) {
            $sendEmail = true;
        }

        $nurseriesQuery = Nursery::query();
        if ($nurseryId) {
            $nurseriesQuery->where('id', $nurseryId);
        }

        $nurseries = $nurseriesQuery->get();
        foreach ($nurseries as $nursery) {
            $this->info('Nursery #' . $nursery->id . ': ' . $nursery->name);
            $children = Child::where('nursery_id', $nursery->id)->orderBy('name')->get();

            foreach ($children as $child) {
                if ($sendEmail) {
                    $this->dispatchEmail($nursery, $child, $startDate, $endDate);
                }

                if ($sendSms) {
                    $this->dispatchSms($smsService, $nursery, $child, $startDate, $endDate);
                }
            }
        }

        return self::SUCCESS;
    }

    private function dispatchEmail(Nursery $nursery, Child $child, Carbon $startDate, Carbon $endDate): void
    {
        $to = $child->parent_email;
        $reportService = app(AttendanceReportService::class);
        $rows = $reportService->childRowsFromSigns($nursery, $child, $startDate, $endDate);

        $log = AttendanceDispatchLog::create([
            'nursery_id' => $nursery->id,
            'child_id' => $child->id,
            'session_date' => $endDate->toDateString(),
            'channel' => 'email',
            'to' => $to,
            'status' => $to ? 'queued' : 'skipped',
            'payload' => [
                'child' => $child->name,
                'start_date' => $startDate->toDateString(),
                'end_date' => $endDate->toDateString(),
            ],
        ]);

        if (!$to) {
            return;
        }

        try {
            Mail::to($to)->send(new DailyAttendanceSummaryMail($nursery, $child, $startDate, $endDate, $rows));
            $log->status = 'sent';
            $log->sent_at = now();
            $log->save();
        } catch (\Throwable $e) {
            $log->status = 'failed';
            $log->error_message = $e->getMessage();
            $log->save();
        }
    }

    private function dispatchSms(SmsService $smsService, Nursery $nursery, Child $child, Carbon $startDate, Carbon $endDate): void
    {
        $to = $child->parent_phone;
        $message = $nursery->name . ' attendance ' . $startDate->toDateString() . ' to ' . $endDate->toDateString() . ' for ' . $child->name . '.';

        if (!$child->parent_receives_text_messages) {
            AttendanceDispatchLog::create([
                'nursery_id' => $nursery->id,
                'child_id' => $child->id,
                'session_date' => $endDate->toDateString(),
                'channel' => 'sms',
                'to' => $to,
                'status' => 'skipped',
                'error_message' => 'Parent contact is flagged as not receiving text messages.',
                'payload' => [
                    'message' => $message,
                ],
            ]);

            return;
        }

        $smsAvailability = $smsService->smsAvailability($to);

        $log = AttendanceDispatchLog::create([
            'nursery_id' => $nursery->id,
            'child_id' => $child->id,
            'session_date' => $endDate->toDateString(),
            'channel' => 'sms',
            'to' => $smsAvailability['number'] ?: $to,
            'status' => $smsAvailability['available'] ? 'queued' : 'skipped',
            'error_message' => $smsAvailability['available'] ? null : $smsAvailability['reason'],
            'payload' => [
                'message' => $message,
            ],
        ]);

        if (!$smsAvailability['available']) {
            return;
        }

        try {
            $smsService->send($smsAvailability['number'], $message);
            $log->status = 'sent';
            $log->sent_at = now();
            $log->save();
        } catch (\Throwable $e) {
            $log->status = 'failed';
            $log->error_message = $e->getMessage();
            $log->save();
        }
    }
}
