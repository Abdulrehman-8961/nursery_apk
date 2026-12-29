<?php

namespace App\Services;

use App\Models\Nursery;
use Illuminate\Http\Client\Response;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use RuntimeException;

class SquarePaymentService
{
    public function isConfigured(): bool
    {
        return $this->accessToken() !== ''
            && $this->applicationId() !== ''
            && $this->locationId() !== '';
    }

    public function applicationId(): string
    {
        return trim((string) config('services.square.application_id'));
    }

    public function locationId(): string
    {
        return trim((string) config('services.square.location_id'));
    }

    public function currency(): string
    {
        return strtoupper((string) config('services.square.currency', 'GBP'));
    }

    public function sdkUrl(): string
    {
        return $this->environment() === 'production'
            ? 'https://web.squarecdn.com/v1/square.js'
            : 'https://sandbox.web.squarecdn.com/v1/square.js';
    }

    public function chargeNewCard(
        Nursery $nursery,
        string $sourceId,
        ?string $cardholderName = null
    ): array {
        $customerId = $this->createCustomerForNursery($nursery);
        $payment = $this->createPayment($nursery, $sourceId, $customerId);
        $card = $this->createCard($customerId, (string) $payment['id'], $cardholderName ?: $nursery->name, $nursery);

        return [
            'customer' => ['id' => $customerId],
            'card' => $card,
            'payment' => $payment,
        ];
    }

    /** Free trial: save the card on the nursery's Square customer without charging it. */
    public function saveCard(
        Nursery $nursery,
        string $sourceId,
        ?string $cardholderName = null
    ): array {
        $customerId = $this->createCustomerForNursery($nursery);
        $card = $this->createCard($customerId, $sourceId, $cardholderName ?: $nursery->name, $nursery);

        return [
            'customer' => ['id' => $customerId],
            'card' => $card,
        ];
    }

    /** Remove a saved card so it can never be charged again (trial cancelled). */
    public function disableCard(string $cardId): void
    {
        $this->decodeResponse(
            $this->request()->send('POST', $this->baseUrl() . '/v2/cards/' . rawurlencode($cardId) . '/disable')
        );
    }

    public function chargeSavedCard(Nursery $nursery): array
    {
        if (!$nursery->gateway_customer_id || !$nursery->gateway_payment_method_id) {
            throw new RuntimeException('Square customer or saved card is missing.');
        }

        $payment = $this->createPayment(
            $nursery,
            (string) $nursery->gateway_payment_method_id,
            (string) $nursery->gateway_customer_id
        );

        return [
            'customer' => ['id' => $nursery->gateway_customer_id],
            'card' => ['id' => $nursery->gateway_payment_method_id],
            'payment' => $payment,
        ];
    }

    public function retrievePayment(string $paymentId): array
    {
        $data = $this->get('/v2/payments/' . rawurlencode($paymentId));
        $payment = data_get($data, 'payment');

        if (!is_array($payment)) {
            throw new RuntimeException('Square payment was not found.');
        }

        return $payment;
    }

    public function verifyWebhookSignature(Request $request): bool
    {
        $signatureKey = trim((string) config('services.square.webhook_signature_key'));
        $signature = (string) $request->header('x-square-hmacsha256-signature', '');

        if ($signatureKey === '' || $signature === '') {
            return false;
        }

        $notificationUrl = trim((string) config('services.square.webhook_url'));
        if ($notificationUrl === '') {
            $notificationUrl = route('square.webhook');
        }

        $expected = base64_encode(hash_hmac('sha256', $notificationUrl . $request->getContent(), $signatureKey, true));

        return hash_equals($expected, $signature);
    }

    private function createCustomerForNursery(Nursery $nursery): string
    {
        if ($nursery->payment_gateway === 'square' && $nursery->gateway_customer_id) {
            // Reuse the saved customer only if it still exists in this Square account (it is gone
            // when the Square keys/account changed); otherwise a new customer is created below.
            $response = $this->request()->get($this->baseUrl() . '/v2/customers/' . rawurlencode((string) $nursery->gateway_customer_id));
            if ($response->successful()) {
                return (string) $nursery->gateway_customer_id;
            }
            if ($response->status() !== 404) {
                throw new RuntimeException($this->errorMessage($response));
            }
        }

        $owner = $nursery->owner;
        $payload = [
            'idempotency_key' => (string) Str::uuid(),
            'company_name' => $nursery->name,
            'reference_id' => 'nursery:' . $nursery->id,
        ];

        if ($owner?->email) {
            $payload['email_address'] = $owner->email;
        }

        if ($nursery->phone) {
            $payload['phone_number'] = $nursery->phone;
        }

        $data = $this->post('/v2/customers', $payload);
        $customerId = data_get($data, 'customer.id');

        if (!$customerId) {
            throw new RuntimeException('Square customer could not be created.');
        }

        $nursery->payment_gateway = 'square';
        $nursery->gateway_customer_id = $customerId;
        $nursery->save();

        return (string) $customerId;
    }

    private function createCard(
        string $customerId,
        string $sourceId,
        string $cardholderName,
        Nursery $nursery
    ): array {
        $payload = [
            'idempotency_key' => (string) Str::uuid(),
            'source_id' => $sourceId,
            'card' => [
                'customer_id' => $customerId,
                'cardholder_name' => $cardholderName,
                'reference_id' => 'nursery:' . $nursery->id,
            ],
        ];

        $data = $this->post('/v2/cards', $payload);
        $card = data_get($data, 'card');

        if (!is_array($card) || empty($card['id'])) {
            throw new RuntimeException('Square card could not be saved.');
        }

        return $card;
    }

    private function createPayment(
        Nursery $nursery,
        string $sourceId,
        string $customerId
    ): array {
        $amount = (int) ($nursery->billing_monthly_amount ?? config('services.square.amount', 5000));
        $currency = strtoupper((string) ($nursery->billing_currency ?? $this->currency()));

        if ($amount <= 0) {
            throw new RuntimeException('Billing amount is missing.');
        }

        $payload = [
            'idempotency_key' => (string) Str::uuid(),
            'source_id' => $sourceId,
            'amount_money' => [
                'amount' => $amount,
                'currency' => $currency,
            ],
            'autocomplete' => true,
            'customer_id' => $customerId,
            'location_id' => $this->locationId(),
            'reference_id' => 'nursery:' . $nursery->id,
            'note' => 'Nursery monthly subscription',
        ];

        if ($nursery->owner?->email) {
            $payload['buyer_email_address'] = $nursery->owner->email;
        }

        $data = $this->post('/v2/payments', $payload);
        $payment = data_get($data, 'payment');

        if (!is_array($payment) || empty($payment['id'])) {
            throw new RuntimeException('Square payment could not be created.');
        }

        return $payment;
    }

    private function get(string $path): array
    {
        return $this->decodeResponse($this->request()->get($this->baseUrl() . $path));
    }

    private function post(string $path, array $payload): array
    {
        return $this->decodeResponse($this->request()->post($this->baseUrl() . $path, $payload));
    }

    private function request()
    {
        if (!$this->isConfigured()) {
            throw new RuntimeException('Square is not configured yet.');
        }

        return Http::withToken($this->accessToken())
            ->acceptJson()
            ->asJson()
            ->timeout(30)
            ->withHeaders([
                'Square-Version' => (string) config('services.square.api_version', '2026-01-22'),
            ]);
    }

    private function decodeResponse(Response $response): array
    {
        if ($response->failed()) {
            throw new RuntimeException($this->errorMessage($response));
        }

        return $response->json() ?: [];
    }

    private function errorMessage(Response $response): string
    {
        $errors = $response->json('errors');
        if (is_array($errors) && isset($errors[0])) {
            $detail = $errors[0]['detail'] ?? $errors[0]['code'] ?? null;
            if ($detail) {
                return (string) $detail;
            }
        }

        return 'Square payment request failed.';
    }

    private function accessToken(): string
    {
        return trim((string) config('services.square.access_token'));
    }

    private function environment(): string
    {
        return strtolower((string) config('services.square.environment', 'sandbox')) === 'production'
            ? 'production'
            : 'sandbox';
    }

    private function baseUrl(): string
    {
        return $this->environment() === 'production'
            ? 'https://connect.squareup.com'
            : 'https://connect.squareupsandbox.com';
    }
}
