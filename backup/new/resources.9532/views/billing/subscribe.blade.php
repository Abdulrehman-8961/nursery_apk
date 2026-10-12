@extends('layouts.app')

@section('page_heading', 'Billing')

@section('content')
@php
    $showPayForm = !$nursery->isSubscriptionActive() || $nursery->stripe_status === 'past_due';
    $stripeKey = config('services.stripe.key');
    $amountCents = (int) ($nursery->billing_monthly_amount ?? config('services.stripe.amount', 5000));
    $currency = strtoupper((string) ($nursery->billing_currency ?? config('services.stripe.currency', 'gbp')));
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
                    <span class="badge-soft">{{ $amountDollars }} GBP / month</span>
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

                @if (!$stripeKey)
                    <div class="alert alert-danger mt-4">Stripe is not configured. Add STRIPE_KEY and STRIPE_SECRET.</div>
                @elseif ($showPayForm)
                    <form id="payment-form" class="mt-4">
                        <div class="mb-3">
                            <label class="form-label">Cardholder name</label>
                            <input type="text" id="cardholder-name" class="form-control" value="{{ $nursery->name }}" required>
                        </div>
                        <div class="mb-3">
                            <label class="form-label">Card details</label>
                            <div id="card-element" class="stripe-card-element"></div>
                        </div>
                        <div id="payment-message" class="text-danger small mb-3" role="alert"></div>
                        <button type="submit" class="btn btn-primary btn-lg" id="submit-button">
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
                @elseif ($nursery->stripe_status === 'past_due')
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

@if ($stripeKey && $showPayForm)
    <script src="https://js.stripe.com/v3/"></script>
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const stripeKey = @json($stripeKey);
            if (!stripeKey) {
                return;
            }

            const stripe = Stripe(stripeKey);
            const elements = stripe.elements();
            const card = elements.create('card', {
                style: {
                    base: {
                        color: '#1f2a37',
                        fontFamily: 'Sora, sans-serif',
                        fontSize: '16px',
                        '::placeholder': {
                            color: '#9ca3af'
                        }
                    }
                }
            });

            card.mount('#card-element');

            const form = document.getElementById('payment-form');
            const submitButton = document.getElementById('submit-button');
            const messageEl = document.getElementById('payment-message');

            if (!form) {
                return;
            }

            form.addEventListener('submit', async (event) => {
                event.preventDefault();
                messageEl.textContent = '';
                submitButton.disabled = true;
                const spinner = submitButton.querySelector('[data-pay-spinner]');
                const label = submitButton.querySelector('[data-pay-label]');
                if (spinner) spinner.classList.remove('d-none');
                if (label) label.textContent = 'Processing…';

                try {
                    const token = document.querySelector('meta[name="csrf-token"]').getAttribute('content');
                    const intentResponse = await fetch('{{ route('billing.checkout') }}', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': token,
                        },
                        body: JSON.stringify({})
                    });

                    const intentData = await intentResponse.json();
                    if (!intentResponse.ok) {
                        messageEl.textContent = intentData.message || 'Unable to start payment.';
                        submitButton.disabled = false;
                        if (spinner) spinner.classList.add('d-none');
                        if (label) label.textContent = 'Pay {{ $amountDollars }} {{ $currency }} and activate';
                        return;
                    }

                    const cardholderName = document.getElementById('cardholder-name').value;
                    const result = await stripe.confirmCardPayment(intentData.client_secret, {
                        payment_method: {
                            card: card,
                            billing_details: {
                                name: cardholderName,
                            }
                        }
                    });

                    if (result.error) {
                        messageEl.textContent = result.error.message || 'Payment failed.';
                        submitButton.disabled = false;
                        if (spinner) spinner.classList.add('d-none');
                        if (label) label.textContent = 'Pay {{ $amountDollars }} {{ $currency }} and activate';
                        return;
                    }

                    if (!result.paymentIntent || result.paymentIntent.status !== 'succeeded') {
                        messageEl.textContent = 'Payment could not be completed.';
                        submitButton.disabled = false;
                        if (spinner) spinner.classList.add('d-none');
                        if (label) label.textContent = 'Pay {{ $amountDollars }} {{ $currency }} and activate';
                        return;
                    }

                    const confirmResponse = await fetch('{{ route('billing.confirm') }}', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': token,
                        },
                        body: JSON.stringify({ payment_intent_id: result.paymentIntent.id })
                    });

                    const confirmData = await confirmResponse.json();
                    if (!confirmResponse.ok) {
                        messageEl.textContent = confirmData.message || 'Payment recorded but confirmation failed.';
                        submitButton.disabled = false;
                        if (spinner) spinner.classList.add('d-none');
                        if (label) label.textContent = 'Pay {{ $amountDollars }} {{ $currency }} and activate';
                        return;
                    }

                    window.location.href = '{{ route('rooms.create') }}';
                } catch (error) {
                    messageEl.textContent = 'Unexpected error. Please try again.';
                    submitButton.disabled = false;
                    if (spinner) spinner.classList.add('d-none');
                    if (label) label.textContent = 'Pay {{ $amountDollars }} {{ $currency }} and activate';
                }
            });
        });
    </script>
@endif
@endsection
