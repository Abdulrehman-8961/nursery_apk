<?php

namespace App\Services;

use App\Mail\NurseryPaymentDueMail;
use App\Mail\NurseryPaymentReceiptMail;
use App\Models\Nursery;
use App\Models\Payment;
use Carbon\Carbon;
use Illuminate\Support\Facades\Mail;

class NurseryBillingService
{
    public function extractSquarePaymentDetails(array $payment, ?array $card = null): array
    {
        $paymentId = data_get($payment, 'id');
        $transactionId = data_get($payment, 'order_id', data_get($payment, 'receipt_number', $paymentId));
        $amount = data_get($payment, 'amount_money.amount');
        $currency = strtoupper((string) data_get($payment, 'amount_money.currency', config('services.square.currency', 'GBP')));
        $cardBrand = data_get($payment, 'card_details.card.card_brand', data_get($card, 'card_brand'));
        $cardLast4 = data_get($payment, 'card_details.card.last_4', data_get($card, 'last_4'));
        $cardId = data_get($card, 'id', data_get($payment, 'source_id'));

        $details = [
            'gateway' => 'square',
            'payment_id' => $paymentId,
            'transaction_id' => $transactionId,
            'payment_method_id' => $cardId,
            'customer_id' => data_get($payment, 'customer_id'),
            'amount' => $amount,
            'currency' => $currency,
            'card_last4' => $cardLast4,
            'card_brand' => $cardBrand,
            'status' => strtolower((string) data_get($payment, 'status', 'COMPLETED')),
            'receipt_url' => data_get($payment, 'receipt_url'),
            'paid_at' => $this->resolvePaidAt(data_get($payment, 'created_at')),
        ];

        $details['amount_formatted'] = $this->formatAmount($details['amount'], $details['currency']);
        $details['card_label'] = $this->formatCardLabel($details['card_brand'], $details['card_last4']);

        return $details;
    }

    public function recordSuccessfulPayment(Nursery $nursery, array $details): void
    {
        $nursery->payment_gateway = $details['gateway'] ?? 'square';

        if (!empty($details['customer_id'])) {
            $nursery->gateway_customer_id = $details['customer_id'];
        }

        if (!empty($details['payment_method_id'])) {
            $nursery->gateway_payment_method_id = $details['payment_method_id'];
        }

        $nursery->gateway_status = 'active';
        $nursery->current_period_start = now();
        $nursery->current_period_end = now()->addMonth();
        $nursery->past_due_since = null;
        $nursery->locked_at = null;
        $nursery->due_notice_sent_at = null;

        $nursery->last_gateway_payment_id = $details['payment_id'] ?? null;
        $nursery->last_gateway_transaction_id = $details['transaction_id'] ?? null;
        $nursery->last_payment_amount = $details['amount'] ?? null;
        $nursery->last_payment_currency = $details['currency'] ?? null;
        $nursery->last_payment_method_last4 = $details['card_last4'] ?? null;
        $nursery->last_payment_method_brand = $details['card_brand'] ?? null;
        $nursery->last_payment_at = $details['paid_at'] ?? now();

        $nursery->save();

        $this->recordPayment($nursery, $details);
    }

    /** Card saved, nothing charged: one month free, then nursery:charge bills the saved card. */
    public function startTrial(Nursery $nursery, array $customer, array $card): void
    {
        $trialEnds = now()->addMonth();

        $nursery->payment_gateway = 'square';
        $nursery->gateway_customer_id = data_get($customer, 'id', $nursery->gateway_customer_id);
        $nursery->gateway_payment_method_id = data_get($card, 'id');
        $nursery->gateway_status = 'trialing';
        $nursery->current_period_start = now();
        $nursery->current_period_end = $trialEnds;
        $nursery->trial_ends_at = $trialEnds;
        $nursery->trial_available = false;
        $nursery->trial_canceled_at = null;
        $nursery->past_due_since = null;
        $nursery->locked_at = null;
        $nursery->due_notice_sent_at = null;
        $nursery->last_payment_method_last4 = data_get($card, 'last_4');
        $nursery->last_payment_method_brand = data_get($card, 'card_brand');
        $nursery->save();
    }

    /** Cancel during the trial: the card is removed and never charged; access lasts until the trial end. */
    public function cancelTrial(Nursery $nursery, SquarePaymentService $squarePayments): void
    {
        if ($nursery->gateway_payment_method_id) {
            try {
                $squarePayments->disableCard((string) $nursery->gateway_payment_method_id);
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning('Square card could not be disabled.', [
                    'nursery_id' => $nursery->id,
                    'message' => $e->getMessage(),
                ]);
            }
        }

        $nursery->gateway_payment_method_id = null;
        $nursery->gateway_status = 'trial_canceled';
        $nursery->trial_canceled_at = now();
        $nursery->save();
    }

    /**
     * Super Admin "Free until": nothing is charged before $until; after it the saved card is
     * charged as usual (no saved card: the owner pays on the billing page).
     */
    public function setFreeUntil(Nursery $nursery, Carbon $until): void
    {
        $nursery->current_period_end = $until;
        $nursery->current_period_start ??= now();

        if ($nursery->gateway_status === 'trialing') {
            $nursery->trial_ends_at = $until;
        } elseif ($nursery->gateway_status !== 'trial_canceled') {
            $nursery->gateway_status = 'active';
            $nursery->trial_available = false;
        }

        $nursery->past_due_since = null;
        $nursery->locked_at = null;
        $nursery->due_notice_sent_at = null;
        $nursery->save();
    }

    public function pauseBilling(Nursery $nursery): void
    {
        $nursery->billing_paused_at = now();
        $nursery->save();
    }

    /** Resume: an overdue date moves to today, so the card is charged on the next nightly run. */
    public function resumeBilling(Nursery $nursery): void
    {
        $nursery->billing_paused_at = null;

        if ($nursery->current_period_end && $nursery->current_period_end->isPast()) {
            $nursery->current_period_end = now();
            $nursery->locked_at = null;
        }

        $nursery->save();
    }

    public function recordPayment(Nursery $nursery, array $details): void
    {
        $paymentId = $details['payment_id'] ?? null;
        if (!$paymentId) {
            return;
        }

        Payment::updateOrCreate(
            ['gateway_payment_id' => $paymentId],
            [
                'nursery_id' => $nursery->id,
                'gateway' => $details['gateway'] ?? 'square',
                'gateway_transaction_id' => $details['transaction_id'] ?? null,
                'payment_intent_id' => $paymentId,
                'charge_id' => $details['transaction_id'] ?? null,
                'amount' => $details['amount'] ?? null,
                'currency' => $details['currency'] ?? null,
                'card_brand' => $details['card_brand'] ?? null,
                'card_last4' => $details['card_last4'] ?? null,
                'status' => $details['status'] ?? 'completed',
                'description' => 'Nursery monthly subscription',
                'receipt_url' => $details['receipt_url'] ?? null,
                'paid_at' => $details['paid_at'] ?? now(),
            ]
        );
    }

    public function sendReceipt(Nursery $nursery, array $details): void
    {
        $email = optional($nursery->owner)->email;
        if (!$email) {
            return;
        }

        Mail::to($email)->send(new NurseryPaymentReceiptMail($nursery, $details));
    }

    public function markPastDue(Nursery $nursery): void
    {
        if (!$nursery->current_period_end) {
            return;
        }

        $nursery->gateway_status = 'past_due';
        if (!$nursery->past_due_since) {
            $nursery->past_due_since = now();
        }

        if (!$nursery->due_notice_sent_at) {
            $this->sendDueNotice($nursery);
            $nursery->due_notice_sent_at = now();
        }

        $nursery->save();
    }

    public function sendDueNotice(Nursery $nursery): void
    {
        $email = optional($nursery->owner)->email;
        if (!$email) {
            return;
        }

        $dueDate = $nursery->current_period_end ?? now();
        $graceEnds = $dueDate->copy()->addDays(7);

        Mail::to($email)->send(new NurseryPaymentDueMail($nursery, $dueDate, $graceEnds));
    }

    private function resolvePaidAt($value): Carbon
    {
        if ($value) {
            try {
                return Carbon::parse($value);
            } catch (\Throwable $e) {
                return now();
            }
        }

        return now();
    }

    private function formatAmount($amount, string $currency): string
    {
        if (!$amount) {
            return strtoupper($currency);
        }

        $value = number_format($amount / 100, 2);
        return $value . ' ' . strtoupper($currency);
    }

    private function formatCardLabel(?string $brand, ?string $last4): string
    {
        if (!$last4) {
            return 'Card on file';
        }

        $brandLabel = $brand ? ucwords(strtolower(str_replace('_', ' ', $brand))) : 'Card';
        return $brandLabel . ' ending ' . $last4;
    }
}
