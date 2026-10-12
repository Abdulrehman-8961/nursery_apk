@extends('layouts.app')

@section('page_heading', 'Billing')

@section('content')
@php
    $showPayForm = !$nursery->isSubscriptionActive() || $nursery->gateway_status === 'past_due';
    $squareAppId = config('services.square.application_id');
    $squareLocationId = config('services.square.location_id');
    $squareSdkUrl = app(\App\Services\SquarePaymentService::class)->sdkUrl();
    $squareConfigured = $squareAppId && $squareLocationId && config('services.square.access_token');
    $amountCents = (int) ($nursery->billing_monthly_amount ?? config('services.square.amount', 5000));
    $currency = strtoupper((string) ($nursery->billing_currency ?? config('services.square.currency', 'gbp')));
    $amountDollars = number_format($amountCents / 100, 2);
@endphp
<div class="container py-4">
    <div class="page-hero">
        <div>
            <span class="hero-tag">Billing</span>
            <h1 class="display-6 fw-bold mb-2">Activate your nursery</h1>
            <p class="text-muted mb-0">Pay {{ $amountDollars }} {{ $currency }} now and keep your nursery active every month.</p>
        </div>
        <div class="d-flex gap-2">
            <a class="btn btn-outline-primary btn-lg" href="{{ route('billing.history') }}">View transactions</a>
        </div>
    </div>

    @if ($nursery->isSubscriptionLocked())
        <div class="alert alert-warning">Access is paused because the last payment is overdue. Please pay to unlock the nursery.</div>
    @endif

    @if ($errors->any())
        <div class="alert alert-danger">
            {{ $errors->first() }}
        </div>
    @endif

    @if (session('status'))
        <div class="alert alert-success">
            {{ session('status') }}
        </div>
    @endif

    <div class="row g-4">
        <div class="col-lg-7">
            <div class="section-card">
                <div class="section-header">
                    <div>
                        <h2 class="section-title">Nursery subscription</h2>
                        <p class="section-subtitle">Monthly plan that keeps your nursery active.</p>
                    </div>
                    <span class="badge-soft">{{ $amountDollars }} {{ $currency }} / month</span>
                </div>

                <div class="info-list">
                    <div>
                        <strong>Unlimited rooms and staff invites</strong>
                        <span>Keep all your operational tools in one place.</span>
                    </div>
                    <div>
                        <strong>Grace period included</strong>
                        <span>You have 7 days after the due date before access is paused.</span>
                    </div>
                    <div>
                        <strong>Automatic monthly billing</strong>
                        <span>We charge the saved card every month.</span>
                    </div>
                </div>

                @if (!$squareConfigured)
                    <div class="alert alert-danger mt-4">Square is not configured. Add Square application, location, and access token settings.</div>
                @elseif ($showPayForm)
                    <form id="payment-form" class="mt-4">
                        <div class="mb-3">
                            <label class="form-label">Cardholder name</label>
                            <input type="text" id="cardholder-name" class="form-control" value="{{ $nursery->name }}" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Card details</label>
                            <div id="card-container" class="square-card-element"></div>
                        </div>
                        <div id="payment-message" class="text-danger small mb-3" role="alert"></div>
                        <button type="submit" class="btn btn-primary btn-lg" id="submit-button" disabled>
                            <span class="spinner-border spinner-border-sm me-2 d-none" role="status" aria-hidden="true" data-pay-spinner></span>
                            <span data-pay-label>Pay {{ $amountDollars }} {{ $currency }} and activate</span>
                        </button>
                    </form>
                @else
                    <a class="btn btn-outline-primary btn-lg mt-4" href="{{ route('rooms.create') }}">Go to rooms</a>
                @endif
            </div>
        </div>
        <div class="col-lg-5">
            <div class="section-card h-100">
                <div class="section-header">
                    <div>
                        <h2 class="section-title">Current status</h2>
                        <p class="section-subtitle">Subscription status for {{ $nursery->name }}.</p>
                    </div>
                </div>

                @if ($nursery->isSubscriptionActive())
                    <div class="status-pill">Active</div>
                    @if ($nursery->current_period_end)
                        <p class="mt-3 mb-0 text-muted">Next billing date: {{ $nursery->current_period_end->format('M d, Y') }}</p>
                    @endif
                @elseif ($nursery->gateway_status === 'past_due')
                    <div class="status-pill">Past due</div>
                    @if ($nursery->subscriptionGraceEndsAt())
                        <p class="mt-3 mb-0 text-muted">Grace period ends: {{ $nursery->subscriptionGraceEndsAt()->format('M d, Y') }}</p>
                    @endif
                @else
                    <div class="status-pill">Inactive</div>
                    <p class="mt-3 mb-0 text-muted">Complete payment to unlock nursery tools.</p>
                @endif
            </div>
        </div>
    </div>
</div>

@if ($squareConfigured && $showPayForm)
    <script src="{{ $squareSdkUrl }}"></script>
    <script>
        document.addEventListener('DOMContentLoaded', async () => {
            const appId = @json($squareAppId);
            const locationId = @json($squareLocationId);
            const amount = @json($amountDollars);
            const currency = @json($currency);
            const buyerEmail = @json(optional($nursery->owner)->email ?? '');
            const buyerName = @json($nursery->name);
            const form = document.getElementById('payment-form');
            const submitButton = document.getElementById('submit-button');
            const messageEl = document.getElementById('payment-message');

            if (!form || !window.Square) {
                if (messageEl) messageEl.textContent = 'Square payment form could not be loaded.';
                return;
            }

            let payments;
            let card;

            try {
                payments = window.Square.payments(appId, locationId);
                card = await payments.card();
                await card.attach('#card-container');
                submitButton.disabled = false;
            } catch (error) {
                messageEl.textContent = 'Square payment form could not be initialized.';
                return;
            }

            const resetButton = () => {
                submitButton.disabled = false;
                const spinner = submitButton.querySelector('[data-pay-spinner]');
                const label = submitButton.querySelector('[data-pay-label]');
                if (spinner) spinner.classList.add('d-none');
                if (label) label.textContent = 'Pay {{ $amountDollars }} {{ $currency }} and activate';
            };

            form.addEventListener('submit', async (event) => {
                event.preventDefault();
                messageEl.textContent = '';
                submitButton.disabled = true;
                const spinner = submitButton.querySelector('[data-pay-spinner]');
                const label = submitButton.querySelector('[data-pay-label]');
                if (spinner) spinner.classList.remove('d-none');
                if (label) label.textContent = 'Processing...';

                try {
                    const cardholderName = document.getElementById('cardholder-name').value || buyerName;
                    const tokenResult = await card.tokenize({
                        amount: amount,
                        currencyCode: currency,
                        intent: 'CHARGE_AND_STORE',
                        customerInitiated: true,
                        sellerKeyedIn: false,
                        billingContact: {
                            givenName: cardholderName,
                            email: buyerEmail,
                            countryCode: 'GB',
                        },
                    });

                    if (tokenResult.status !== 'OK') {
                        messageEl.textContent = tokenResult.errors?.[0]?.message || 'Card tokenization failed.';
                        resetButton();
                        return;
                    }

                    const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
                    const response = await fetch('{{ route('billing.checkout') }}', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': csrfToken,
                        },
                        body: JSON.stringify({
                            source_id: tokenResult.token,
                            cardholder_name: cardholderName,
                        }),
                    });

                    const data = await response.json();
                    if (!response.ok) {
                        messageEl.textContent = data.message || 'Payment failed.';
                        resetButton();
                        return;
                    }

                    window.location.href = '{{ route('rooms.create') }}';
                } catch (error) {
                    messageEl.textContent = error.message || 'Unexpected error. Please try again.';
                    resetButton();
                }
            });
        });
    </script>
@endif
@endsection
