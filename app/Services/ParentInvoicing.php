<?php

namespace App\Services;

use App\Mail\ParentInvoiceMail;
use App\Models\Child;
use App\Models\FeeSetting;
use App\Models\Invoice;
use App\Models\InvoicePayment;
use App\Models\Nursery;
use App\Models\User;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use RuntimeException;

/**
 * Parent invoices (section 8): monthly invoices from each child's booked sessions (Edit child > Bookings),
 * less funded hours (Edit child > About > Funded hours per week), plus any extras staff add.
 */
class ParentInvoicing
{
    /** Funded hours per week from the child's About details (e.g. "15" or "30"). */
    public static function fundedHoursPerWeek(Child $child): float
    {
        $value = str_replace(',', '.', trim((string) data_get($child->about_child_details ?? [], 'funded_hours_per_week', '')));

        return is_numeric($value) ? max(0, min(60, (float) $value)) : 0.0;
    }

    /**
     * Booked sessions between two dates: [session => days] and the booked hours in each week.
     * Uses the booking days (mon to fri) and the booking period, when one is set.
     */
    public static function bookedSessions(Child $child, FeeSetting $fees, Carbon $start, Carbon $end): array
    {
        $from = $child->booking_period_from ? $start->copy()->max($child->booking_period_from) : $start->copy();
        $to = $child->booking_period_to ? $end->copy()->min($child->booking_period_to) : $end->copy();
        $days = array_fill_keys(array_keys(FeeSetting::SESSIONS), 0);
        $weekHours = [];

        if ($from->gt($to)) {
            return ['days' => $days, 'week_hours' => $weekHours];
        }

        foreach (CarbonPeriod::create($from->copy()->startOfDay(), $to->copy()->startOfDay()) as $date) {
            $weekday = strtolower($date->format('D'));
            foreach (array_keys(FeeSetting::SESSIONS) as $session) {
                $booked = (bool) $child->{'booking_' . $session};
                $bookedDays = (array) ($child->{'booking_' . $session . '_days'} ?? []);
                if ($booked && in_array($weekday, $bookedDays, true)) {
                    $days[$session]++;
                    $week = $date->format('o-W');
                    $weekHours[$week] = ($weekHours[$week] ?? 0) + $fees->hoursFor($session);
                }
            }
        }

        return ['days' => $days, 'week_hours' => $weekHours];
    }

    /** Invoice lines for one child and period: one line per booked session type, then funded hours taken off. */
    public static function linesFor(Child $child, FeeSetting $fees, Carbon $start, Carbon $end): array
    {
        $booked = self::bookedSessions($child, $fees, $start, $end);
        $lines = [];
        $sort = 0;

        foreach (FeeSetting::SESSIONS as $session => $label) {
            $count = $booked['days'][$session];
            if ($count < 1) {
                continue;
            }
            $price = $fees->priceFor($session);
            $lines[] = [
                'kind' => 'session',
                'description' => $label . ' sessions',
                'quantity' => $count,
                'unit_amount' => $price,
                'amount' => $count * $price,
                'sort' => $sort++,
            ];
        }

        $perWeek = self::fundedHoursPerWeek($child);
        $subtotal = array_sum(array_column($lines, 'amount'));
        if ($perWeek > 0 && $subtotal > 0) {
            $hours = 0.0;
            foreach ($booked['week_hours'] as $weekHours) {
                $hours += min($perWeek, $weekHours);
            }
            $value = $fees->fundedHourValue();
            $amount = min($subtotal, (int) round($hours * $value));
            if ($hours > 0 && $amount > 0) {
                $lines[] = [
                    'kind' => 'funding',
                    'description' => 'Funded hours (' . rtrim(rtrim(number_format($hours, 2), '0'), '.') . ' h at ' . Invoice::money($value) . ')',
                    'quantity' => $hours,
                    'unit_amount' => -$value,
                    'amount' => -$amount,
                    'sort' => $sort++,
                ];
            }
        }

        return $lines;
    }

    public static function nextNumber(Nursery $nursery, FeeSetting $fees): string
    {
        $prefix = trim((string) ($fees->invoice_prefix ?: 'INV'));
        $n = Invoice::where('nursery_id', $nursery->id)->count() + 1;
        do {
            $number = $prefix . '-' . str_pad((string) $n, 4, '0', STR_PAD_LEFT);
            $n++;
        } while (Invoice::where('nursery_id', $nursery->id)->where('number', $number)->exists());

        return $number;
    }

    /** One draft invoice for a child and period, or null when there is nothing to charge. */
    public static function createInvoice(Nursery $nursery, Child $child, Carbon $start, Carbon $end, ?User $by = null, bool $allowEmpty = false): ?Invoice
    {
        $fees = FeeSetting::forNursery($nursery);
        $lines = self::linesFor($child, $fees, $start, $end);
        if (!$lines && !$allowEmpty) {
            return null;
        }

        return DB::transaction(function () use ($nursery, $child, $start, $end, $by, $fees, $lines) {
            $invoice = Invoice::create([
                'nursery_id' => $nursery->id,
                'child_id' => $child->id,
                'number' => self::nextNumber($nursery, $fees),
                'period_start' => $start->toDateString(),
                'period_end' => $end->toDateString(),
                'issue_date' => today()->toDateString(),
                'due_date' => today()->addDays(max(0, (int) ($fees->due_days ?? 14)))->toDateString(),
                'status' => 'draft',
                'created_by' => $by?->id,
            ]);
            foreach ($lines as $line) {
                $invoice->lines()->create($line);
            }

            return $invoice->recalculate();
        });
    }

    /**
     * Draft invoices for every child with bookings in [month] (Y-m) who has no invoice for it yet.
     * Returns [created, skipped_already_invoiced].
     */
    public static function generateMonth(Nursery $nursery, string $month, ?User $by = null): array
    {
        $start = Carbon::createFromFormat('Y-m-d', $month . '-01')->startOfDay();
        $end = $start->copy()->endOfMonth()->startOfDay();
        $created = 0;
        $skipped = 0;

        $children = Child::where('nursery_id', $nursery->id)->orderBy('name')->get();
        foreach ($children as $child) {
            $exists = Invoice::where('child_id', $child->id)
                ->where('status', '!=', 'void')
                ->whereDate('period_start', $start->toDateString())
                ->exists();
            if ($exists) {
                $skipped++;
                continue;
            }
            if (self::createInvoice($nursery, $child, $start, $end, $by)) {
                $created++;
            }
        }

        return [$created, $skipped];
    }

    /** Draft to sent, and email the parent the invoice link. Returns whether an email went out. */
    public static function send(Invoice $invoice): bool
    {
        if ($invoice->status === 'void') {
            throw new RuntimeException('A cancelled invoice cannot be sent.');
        }
        if ($invoice->status === 'draft') {
            $invoice->status = 'sent';
            $invoice->issue_date = today();
            $invoice->sent_at = now();
            $invoice->save();
            $invoice->recalculate();
            self::autoCollect($invoice);
        }

        return self::email($invoice, false);
    }

    /** When the nursery collects by Direct Debit automatically and the child has one, collect this invoice. */
    public static function autoCollect(Invoice $invoice): void
    {
        $gocardless = NurseryGoCardless::for($invoice->nursery_id);
        if (!$gocardless->autoCollect() || $invoice->balance() <= 0 || $invoice->gocardless_payment_id || !$invoice->child?->activeMandate()) {
            return;
        }
        try {
            $gocardless->collect($invoice);
        } catch (RuntimeException $e) {
            \Illuminate\Support\Facades\Log::warning('Direct Debit collection failed', ['invoice' => $invoice->id, 'error' => $e->getMessage()]);
        }
    }

    public static function email(Invoice $invoice, bool $reminder): bool
    {
        $email = $invoice->parentEmail();
        if (!$email) {
            return false;
        }
        Mail::to($email)->send(new ParentInvoiceMail($invoice->loadMissing('child', 'nursery'), $reminder));
        if ($reminder) {
            $invoice->forceFill(['last_reminder_at' => now(), 'reminder_count' => $invoice->reminder_count + 1])->save();
        }

        return true;
    }

    public static function recordPayment(Invoice $invoice, int $amount, string $method, Carbon|string $paidAt, ?string $reference = null, ?User $by = null, ?string $squarePaymentId = null): InvoicePayment
    {
        if ($invoice->status === 'draft' || $invoice->status === 'void') {
            throw new RuntimeException('Send the invoice before recording a payment.');
        }

        $payment = $invoice->payments()->create([
            'nursery_id' => $invoice->nursery_id,
            'amount' => $amount,
            'method' => $method,
            'paid_at' => Carbon::parse($paidAt)->toDateString(),
            'reference' => $reference,
            'square_payment_id' => $squarePaymentId,
            'recorded_by' => $by?->id,
        ]);
        $invoice->recalculate();

        return $payment;
    }

    /** Sent invoices past their due date: email a reminder when none went out in the last [reminder_every_days]. */
    public static function sendReminders(): int
    {
        $sent = 0;
        Invoice::overdue()->with('child', 'nursery')->chunkById(100, function ($invoices) use (&$sent) {
            foreach ($invoices as $invoice) {
                $every = max(1, (int) (FeeSetting::forNursery($invoice->nursery_id)->reminder_every_days ?? 7));
                if ($invoice->last_reminder_at && $invoice->last_reminder_at->gt(now()->subDays($every))) {
                    continue;
                }
                if (self::email($invoice, true)) {
                    $sent++;
                }
            }
        });

        return $sent;
    }

    /** The headline numbers for the Invoices page. */
    public static function stats(Nursery $nursery): array
    {
        $base = Invoice::where('nursery_id', $nursery->id)->where('status', '!=', 'void');
        $outstanding = (clone $base)->where('status', 'sent')->get();
        $overdue = $outstanding->filter->isOverdue();

        return [
            'outstanding' => (int) $outstanding->sum(fn (Invoice $i) => $i->balance()),
            'outstanding_count' => $outstanding->count(),
            'overdue' => (int) $overdue->sum(fn (Invoice $i) => $i->balance()),
            'overdue_count' => $overdue->count(),
            'drafts' => (clone $base)->where('status', 'draft')->count(),
            'paid_this_month' => (int) InvoicePayment::where('nursery_id', $nursery->id)
                ->whereBetween('paid_at', [today()->startOfMonth()->toDateString(), today()->endOfMonth()->toDateString()])
                ->sum('amount'),
        ];
    }
}
