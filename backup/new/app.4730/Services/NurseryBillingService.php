<?php

namespace App\Services;

use App\Mail\NurseryPaymentDueMail;
use App\Mail\NurseryPaymentReceiptMail;
use App\Models\Nursery;
use App\Models\Payment;
use Carbon\Carbon;
use Illuminate\Support\Facades\Mail;
use Stripe\StripeClient;

class NurseryBillingService
{
    public function extractPaymentDetails($paymentIntent, ?StripeClient $stripe = null): array
    {
        $paymentIntentId = data_get($paymentIntent, 'id');
        $details = [
            'payment_intent_id' => $paymentIntentId,
            'transaction_id' => data_get($paymentIntent, 'charges.data.0.id', $paymentIntentId),
            'payment_method_id' => data_get($paymentIntent, 'payment_method'),
            'customer_id' => data_get($paymentIntent, 'customer'),
            'amount' => data_get($paymentIntent, 'amount_received', data_get($paymentIntent, 'amount')),
            'currency' => strtoupper((string) data_get($paymentIntent, 'currency', config('services.stripe.currency', 'gbp'))),
            'card_last4' => data_get($paymentIntent, 'charges.data.0.payment_method_details.card.last4'),
            'card_brand' => data_get($paymentIntent, 'charges.data.0.payment_method_details.card.brand'),
            'paid_at' => $this->resolvePaidAt($paymentIntent),
        ];

        if ($stripe && $paymentIntentId && (!$details['card_last4'] || $details['transaction_id'] === $paymentIntentId)) {
            try {
                $expanded = $stripe->paymentIntents->retrieve($paymentIntentId, [
                    'expand' => ['charges.data.payment_method_details'],
                ]);
                $details = $this->mergeDetails($details, $expanded);
            } catch (\Throwable $e) {
                // Ignore enrichment failures.
            }
        }

        if ($stripe && !$details['card_last4'] && $details['payment_method_id']) {
            try {
                $paymentMethod = $stripe->paymentMethods->retrieve($details['payment_method_id'], []);
                $details['card_last4'] = data_get($paymentMethod, 'card.last4');
                $details['card_brand'] = data_get($paymentMethod, 'card.brand');
            } catch (\Throwable $e) {
                // Ignore payment method lookup failures.
            }
        }

        $details['amount_formatted'] = $this->formatAmount($details['amount'], $details['currency']);
        $details['card_label'] = $this->formatCardLabel($details['card_brand'], $details['card_last4']);

        return $details;
    }

    public function recordSuccessfulPayment(Nursery $nursery, array $details)
    {
        if (!empty($details['customer_id'])) {
            $nursery->stripe_customer_id = $details['customer_id'];
        }

        if (!empty($details['payment_method_id'])) {
            $nursery->stripe_payment_method_id = $details['payment_method_id'];
        }

        $nursery->stripe_status = 'active';
        $nursery->current_period_start = now();
        $nursery->current_period_end = now()->addMonth();
        $nursery->past_due_since = null;
        $nursery->locked_at = null;
        $nursery->due_notice_sent_at = null;

        $nursery->last_payment_intent_id = $details['payment_intent_id'] ?? null;
        $nursery->last_payment_charge_id = $details['transaction_id'] ?? null;
        $nursery->last_payment_amount = $details['amount'] ?? null;
        $nursery->last_payment_currency = $details['currency'] ?? null;
        $nursery->last_payment_method_last4 = $details['card_last4'] ?? null;
        $nursery->last_payment_method_brand = $details['card_brand'] ?? null;
        $nursery->last_payment_at = $details['paid_at'] ?? now();

        $nursery->save();

        $this->recordPayment($nursery, $details);
    }

    public function recordPayment(Nursery $nursery, array $details)
    {
        $paymentIntentId = $details['payment_intent_id'] ?? null;
        if (!$paymentIntentId) {
            return;
        }

        Payment::updateOrCreate(
            ['payment_intent_id' => $paymentIntentId],
            [
                'nursery_id' => $nursery->id,
                'charge_id' => $details['transaction_id'] ?? null,
                'amount' => $details['amount'] ?? null,
                'currency' => $details['currency'] ?? null,
                'card_brand' => $details['card_brand'] ?? null,
                'card_last4' => $details['card_last4'] ?? null,
                'status' => 'succeeded',
                'description' => 'Nursery monthly subscription',
                'paid_at' => $details['paid_at'] ?? now(),
            ]
        );
    }

    public function sendReceipt(Nursery $nursery, array $details)
    {
        $email = optional($nursery->owner)->email;
        if (!$email) {
            return;
        }

        Mail::to($email)->send(new NurseryPaymentReceiptMail($nursery, $details));
    }

    public function markPastDue(Nursery $nursery)
    {
        if (!$nursery->current_period_end) {
            return;
        }

        $nursery->stripe_status = 'past_due';
        if (!$nursery->past_due_since) {
            $nursery->past_due_since = now();
        }

        if (!$nursery->due_notice_sent_at) {
            $this->sendDueNotice($nursery);
            $nursery->due_notice_sent_at = now();
        }

        $nursery->save();
    }

    public function sendDueNotice(Nursery $nursery)
    {
        $email = optional($nursery->owner)->email;
        if (!$email) {
            return;
        }

        $dueDate = $nursery->current_period_end ?? now();
        $graceEnds = $dueDate->copy()->addDays(7);

        Mail::to($email)->send(new NurseryPaymentDueMail($nursery, $dueDate, $graceEnds));
    }

    private function resolvePaidAt($paymentIntent)
    {
        $timestamp = data_get($paymentIntent, 'charges.data.0.created', data_get($paymentIntent, 'created'));
        return $timestamp ? Carbon::createFromTimestamp($timestamp) : now();
    }

    private function mergeDetails(array $details, $paymentIntent): array
    {
        $details['transaction_id'] = data_get($paymentIntent, 'charges.data.0.id', $details['transaction_id']);
        $details['card_last4'] = data_get($paymentIntent, 'charges.data.0.payment_method_details.card.last4', $details['card_last4']);
        $details['card_brand'] = data_get($paymentIntent, 'charges.data.0.payment_method_details.card.brand', $details['card_brand']);
        $details['paid_at'] = $this->resolvePaidAt($paymentIntent);

        return $details;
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

        $brandLabel = $brand ? ucfirst($brand) : 'Card';
        return $brandLabel . ' ending ' . $last4;
    }
}
