<?php

namespace App\Services;

use App\Models\Child;
use App\Models\DirectDebitMandate;
use App\Models\FeeSetting;
use App\Models\Invoice;
use App\Models\InvoicePayment;
use Illuminate\Http\Client\Response;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Parent Direct Debit through the nursery's OWN GoCardless account (Parent Fees > Fee settings).
 * Set-up: a GoCardless Billing Request for a Bacs mandate and its hosted page (the parent enters
 * their bank details with GoCardless, never with us). Collection: a GoCardless payment per invoice.
 */
class NurseryGoCardless
{
    public function __construct(private FeeSetting $fees)
    {
    }

    public static function for(int $nurseryId): self
    {
        return new self(FeeSetting::forNursery($nurseryId));
    }

    public function ready(): bool
    {
        return $this->fees->directDebitReady();
    }

    public function autoCollect(): bool
    {
        return $this->ready() && (bool) ($this->fees->dd_auto_collect ?? true);
    }

    /** Start a Direct Debit set-up for [child]; returns the GoCardless page the parent opens. */
    public function setupUrl(Child $child, string $returnUrl, ?string $email = null, ?string $name = null): string
    {
        if (!$this->ready()) {
            throw new RuntimeException('Direct Debit is not set up for this nursery.');
        }

        $request = $this->post('/billing_requests', ['billing_requests' => [
            'mandate_request' => ['scheme' => 'bacs', 'currency' => 'GBP'],
            'metadata' => ['child_id' => (string) $child->id],
        ]]);
        $billingRequestId = (string) data_get($request, 'billing_requests.id');
        if ($billingRequestId === '') {
            throw new RuntimeException('GoCardless did not start the Direct Debit set-up.');
        }

        [$given, $family] = array_pad(explode(' ', trim((string) $name), 2), 2, null);
        $flow = $this->post('/billing_request_flows', ['billing_request_flows' => array_filter([
            'redirect_uri' => $returnUrl,
            'exit_uri' => $returnUrl,
            'links' => ['billing_request' => $billingRequestId],
            'prefilled_customer' => array_filter(['email' => $email, 'given_name' => $given, 'family_name' => $family]) ?: null,
        ])]);
        $url = (string) data_get($flow, 'billing_request_flows.authorisation_url');
        if ($url === '') {
            throw new RuntimeException('GoCardless did not return a set-up page.');
        }

        DirectDebitMandate::create([
            'nursery_id' => $child->nursery_id,
            'child_id' => $child->id,
            'billing_request_id' => $billingRequestId,
            'status' => 'pending',
            'account_name' => $name,
        ]);

        return $url;
    }

    /** After the parent comes back (or a webhook): pick up the mandate from pending set-ups. */
    public function syncMandates(Child $child): ?DirectDebitMandate
    {
        if (!$this->ready()) {
            return null;
        }
        foreach ($child->directDebitMandates()->whereIn('status', ['pending', 'pending_submission', 'submitted'])->get() as $mandate) {
            if (!$mandate->mandate_id && $mandate->billing_request_id) {
                $request = $this->get('/billing_requests/' . rawurlencode($mandate->billing_request_id));
                $mandateId = data_get($request, 'billing_requests.links.mandate_request_mandate');
                if ($mandateId) {
                    $mandate->mandate_id = $mandateId;
                } elseif (in_array(data_get($request, 'billing_requests.status'), ['cancelled'], true)) {
                    $mandate->status = 'cancelled';
                }
            }
            if ($mandate->mandate_id) {
                $mandate->status = (string) data_get($this->get('/mandates/' . rawurlencode($mandate->mandate_id)), 'mandates.status', $mandate->status);
            }
            $mandate->save();
        }

        return $child->activeMandate();
    }

    /** Ask GoCardless to collect the invoice balance from the child's Direct Debit. */
    public function collect(Invoice $invoice): string
    {
        $mandate = $invoice->child?->activeMandate();
        if (!$this->ready() || !$mandate) {
            throw new RuntimeException('There is no active Direct Debit for this child.');
        }
        if ($invoice->status !== 'sent' || $invoice->balance() <= 0) {
            throw new RuntimeException('Only sent invoices with money owed can be collected.');
        }
        if ($invoice->gocardless_payment_id && in_array($invoice->dd_status, ['pending_submission', 'submitted', 'confirmed'], true)) {
            throw new RuntimeException('A Direct Debit collection is already on its way for this invoice.');
        }

        $payment = $this->post('/payments', ['payments' => [
            'amount' => $invoice->balance(),
            'currency' => 'GBP',
            'description' => 'Invoice ' . $invoice->number,
            'metadata' => ['invoice_id' => (string) $invoice->id],
            'links' => ['mandate' => $mandate->mandate_id],
        ]], (string) Str::uuid());
        $paymentId = (string) data_get($payment, 'payments.id');
        $invoice->forceFill([
            'gocardless_payment_id' => $paymentId,
            'dd_status' => (string) data_get($payment, 'payments.status', 'pending_submission'),
        ])->save();

        return (string) data_get($payment, 'payments.charge_date', '');
    }

    /** Update an invoice from its GoCardless payment; a confirmed or paid-out payment is recorded once. */
    public function syncPayment(Invoice $invoice): void
    {
        if (!$this->ready() || !$invoice->gocardless_payment_id) {
            return;
        }
        $payment = (array) data_get($this->get('/payments/' . rawurlencode($invoice->gocardless_payment_id)), 'payments', []);
        $status = (string) ($payment['status'] ?? $invoice->dd_status);
        $invoice->forceFill(['dd_status' => $status])->save();

        if (in_array($status, ['confirmed', 'paid_out'], true)
            && !InvoicePayment::where('gocardless_payment_id', $invoice->gocardless_payment_id)->exists()) {
            $recorded = ParentInvoicing::recordPayment(
                $invoice,
                (int) ($payment['amount'] ?? $invoice->balance()),
                'direct_debit',
                $payment['charge_date'] ?? now(),
                'GoCardless ' . $invoice->gocardless_payment_id,
            );
            $recorded->forceFill(['gocardless_payment_id' => $invoice->gocardless_payment_id])->save();
        }
    }

    /** GoCardless webhook: "Webhook-Signature" is the HMAC-SHA256 (hex) of the body with the endpoint secret. */
    public function verifyWebhook(Request $request): bool
    {
        $secret = trim((string) $this->fees->gocardless_webhook_secret);
        $signature = (string) $request->header('Webhook-Signature', '');
        if ($secret === '' || $signature === '') {
            return false;
        }

        return hash_equals(hash_hmac('sha256', $request->getContent(), $secret), $signature);
    }

    private function baseUrl(): string
    {
        return $this->fees->gocardless_environment === 'sandbox'
            ? 'https://api-sandbox.gocardless.com'
            : 'https://api.gocardless.com';
    }

    private function request(?string $idempotencyKey = null)
    {
        return Http::withToken((string) $this->fees->gocardless_access_token)
            ->acceptJson()
            ->timeout(20)
            ->withHeaders(array_filter(['GoCardless-Version' => '2015-07-06', 'Idempotency-Key' => $idempotencyKey]));
    }

    private function get(string $path): array
    {
        return $this->decode($this->request()->get($this->baseUrl() . $path));
    }

    private function post(string $path, array $payload, ?string $idempotencyKey = null): array
    {
        return $this->decode($this->request($idempotencyKey)->post($this->baseUrl() . $path, $payload));
    }

    private function decode(Response $response): array
    {
        if ($response->failed()) {
            $message = data_get($response->json(), 'error.message') ?: ('GoCardless error ' . $response->status());
            throw new RuntimeException((string) $message);
        }

        return (array) $response->json();
    }
}
