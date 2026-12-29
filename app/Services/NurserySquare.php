<?php

namespace App\Services;

use App\Models\FeeSetting;
use App\Models\Invoice;
use Illuminate\Http\Client\Response;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Parent card payments through the nursery's OWN Square account (Parent Fees > Fee settings),
 * so fees go to the nursery and not to NurseryFlow's subscription account.
 */
class NurserySquare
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
        return $this->fees->squareReady();
    }

    /** A Square payment link for the invoice balance; reused while the balance is unchanged. */
    public function paymentLink(Invoice $invoice): string
    {
        if (!$this->ready()) {
            throw new RuntimeException('Online card payment is not set up for this nursery.');
        }
        $balance = $invoice->balance();
        if ($balance <= 0) {
            throw new RuntimeException('This invoice is already paid.');
        }

        // Reuse the link made for the same amount; a part payment needs a new link for the rest.
        if ($invoice->square_payment_url && $invoice->square_order_id && (int) cache('square_link_amount:' . $invoice->id) === $balance) {
            return $invoice->square_payment_url;
        }

        $data = $this->post('/v2/online-checkout/payment-links', [
            'idempotency_key' => (string) Str::uuid(),
            'quick_pay' => [
                'name' => 'Invoice ' . $invoice->number . ' - ' . ($invoice->child?->name ?? ''),
                'price_money' => ['amount' => $balance, 'currency' => strtoupper((string) config('services.square.currency', 'GBP'))],
                'location_id' => $this->fees->square_location_id,
            ],
            'payment_note' => 'Invoice ' . $invoice->number,
            'checkout_options' => ['redirect_url' => $invoice->publicUrl() . '?paid=1'],
        ]);

        $link = (array) data_get($data, 'payment_link', []);
        if (empty($link['url'])) {
            throw new RuntimeException('Square did not return a payment link.');
        }
        $invoice->forceFill([
            'square_payment_link_id' => $link['id'] ?? null,
            'square_order_id' => $link['order_id'] ?? null,
            'square_payment_url' => $link['url'],
        ])->save();
        cache()->put('square_link_amount:' . $invoice->id, $balance, now()->addDays(60));

        return $link['url'];
    }

    /** Record any completed Square payments on the invoice's order. Returns how many were added. */
    public function sync(Invoice $invoice): int
    {
        if (!$this->ready() || !$invoice->square_order_id) {
            return 0;
        }
        $order = (array) data_get($this->get('/v2/orders/' . rawurlencode($invoice->square_order_id)), 'order', []);
        $added = 0;
        foreach ((array) ($order['tenders'] ?? []) as $tender) {
            $paymentId = (string) ($tender['payment_id'] ?? $tender['id'] ?? '');
            $amount = (int) data_get($tender, 'amount_money.amount', 0);
            if ($paymentId === '' || $amount <= 0 || \App\Models\InvoicePayment::where('square_payment_id', $paymentId)->exists()) {
                continue;
            }
            $payment = (array) data_get($this->get('/v2/payments/' . rawurlencode($paymentId)), 'payment', []);
            if (($payment['status'] ?? '') !== 'COMPLETED') {
                continue;
            }
            ParentInvoicing::recordPayment($invoice, $amount, 'card', now(), 'Square ' . $paymentId, null, $paymentId);
            $added++;
        }

        return $added;
    }

    /** Square webhook check with the nursery's own signature key and the URL Square posts to. */
    public function verifyWebhook(Request $request): bool
    {
        $key = trim((string) $this->fees->square_webhook_signature_key);
        $signature = (string) $request->header('x-square-hmacsha256-signature', '');
        if ($key === '' || $signature === '') {
            return false;
        }
        $url = route('parent-invoices.square-webhook', $this->fees->nursery_id);
        $expected = base64_encode(hash_hmac('sha256', $url . $request->getContent(), $key, true));

        return hash_equals($expected, $signature);
    }

    private function baseUrl(): string
    {
        return $this->fees->square_environment === 'sandbox'
            ? 'https://connect.squareupsandbox.com'
            : 'https://connect.squareup.com';
    }

    private function request()
    {
        return Http::withToken((string) $this->fees->square_access_token)
            ->acceptJson()
            ->timeout(20)
            ->withHeaders(['Square-Version' => (string) config('services.square.api_version', '2026-01-22')]);
    }

    private function get(string $path): array
    {
        return $this->decode($this->request()->get($this->baseUrl() . $path));
    }

    private function post(string $path, array $payload): array
    {
        return $this->decode($this->request()->post($this->baseUrl() . $path, $payload));
    }

    private function decode(Response $response): array
    {
        if ($response->failed()) {
            $detail = data_get($response->json(), 'errors.0.detail') ?: ('Square error ' . $response->status());
            throw new RuntimeException((string) $detail);
        }

        return (array) $response->json();
    }
}
