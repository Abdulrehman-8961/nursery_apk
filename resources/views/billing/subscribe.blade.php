@extends('layouts.app')

@section('page_heading', 'My subscription')

@section('content')
@php
    $canTrial = $nursery->canStartTrial();
    $showPayForm = !$nursery->isBillingPaused()
        && (!$nursery->isSubscriptionActive() || in_array($nursery->gateway_status, ['past_due', 'trial_canceled'], true));
    $squareAppId = config('services.square.application_id');
    $squareLocationId = config('services.square.location_id');
    $squareSdkUrl = app(\App\Services\SquarePaymentService::class)->sdkUrl();
    $squareConfigured = $squareAppId && $squareLocationId && config('services.square.access_token');
    $amountCents = (int) ($nursery->billing_monthly_amount ?? config('services.square.amount', 5000));
    $currency = strtoupper((string) ($nursery->billing_currency ?? config('services.square.currency', 'gbp')));
    $amountDollars = number_format($amountCents / 100, 2);
    $submitLabel = $canTrial ? 'Start 1 month free trial' : 'Pay ' . $amountDollars . ' ' . $currency . ' and activate';
@endphp
<div class="container">
    {{-- Visible summary (the site-wide page hero is hidden): real status plus the subscription pages. --}}
    <div class="section-card mb-3 d-flex flex-wrap justify-content-between align-items-center gap-3" data-subscription-summary>
        <div>
            {{-- The heading follows the real status; "Activate" only shows when payment is needed. --}}
            @if ($nursery->isBillingPaused())
                <h2 class="section-title mb-1">Billing is paused</h2>
                <p class="section-subtitle mb-0">No payments are taken while billing is paused. Your nursery keeps working.</p>
            @elseif ($nursery->isOnTrial())
                <h2 class="section-title mb-1">Free trial</h2>
                <p class="section-subtitle mb-0">Your trial ends on {{ $nursery->trial_ends_at->format('d/m/Y') }}. Then {{ $amountDollars }} {{ $currency }} is charged every month.</p>
            @elseif ($nursery->isSubscriptionActive() && !$showPayForm)
                <h2 class="section-title mb-1">Your subscription is active</h2>
                <p class="section-subtitle mb-0">{{ $nursery->current_period_end ? 'Next payment of ' . $amountDollars . ' ' . $currency . ' is due on ' . $nursery->current_period_end->format('d/m/Y') . '.' : 'Your nursery is active.' }}</p>
            @elseif ($canTrial)
                <h2 class="section-title mb-1">Start your free month</h2>
                <p class="section-subtitle mb-0">Add your card today. Nothing is charged now. After 1 month free we charge {{ $amountDollars }} {{ $currency }} every month automatically.</p>
            @else
                <h2 class="section-title mb-1">Activate your nursery</h2>
                <p class="section-subtitle mb-0">Pay {{ $amountDollars }} {{ $currency }} now and keep your nursery active every month.</p>
            @endif
        </div>
        <div class="d-flex flex-wrap gap-2">
            <a class="btn btn-outline-primary" href="{{ route('billing.history') }}">Payment history</a>
            <a class="btn btn-outline-primary" href="{{ route('finance.invoices') }}">Invoices</a>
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
                    @if ($canTrial)
                        <div>
                            <strong>1 month free trial</strong>
                            <span>Your card is saved, not charged. Cancel any time during the trial and you will not be charged.</span>
                        </div>
                    @endif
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
                            <span data-pay-label>{{ $submitLabel }}</span>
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

                @if ($nursery->isBillingPaused())
                    <div class="status-pill">Paused</div>
                    <p class="mt-3 mb-0 text-muted">Billing is paused. No payments are taken and your nursery keeps working.</p>
                @elseif ($nursery->isOnTrial())
                    <div class="status-pill">Free trial</div>
                    <p class="mt-3 mb-1 text-muted">Trial ends: {{ $nursery->trial_ends_at->format('d/m/Y') }}</p>
                    <p class="mb-3 text-muted">First payment of {{ $amountDollars }} {{ $currency }} will be taken automatically on {{ $nursery->trial_ends_at->format('d/m/Y') }}.</p>
                    <form method="POST" action="{{ route('billing.trial.cancel') }}" onsubmit="return confirm('Cancel the free trial? Your card will not be charged.');">
                        @csrf
                        <button type="submit" class="btn btn-outline-danger">Cancel trial</button>
                    </form>
                @elseif ($nursery->gateway_status === 'past_due')
                    {{-- Payment failed: access continues during the grace period, then it is locked. --}}
                    <div class="status-pill">Past due</div>
                    <p class="mt-3 mb-0 text-muted">The last payment failed. Pay before {{ optional($nursery->subscriptionGraceEndsAt())->format('d/m/Y') }} or access will be paused.</p>
                @elseif ($nursery->isTrialCanceled() && $nursery->isSubscriptionActive())
                    <div class="status-pill">Trial cancelled</div>
                    <p class="mt-3 mb-0 text-muted">Your card will not be charged. Access continues until {{ $nursery->current_period_end->format('d/m/Y') }}. Pay to keep using the nursery after that.</p>
                @elseif ($nursery->isSubscriptionActive())
                    <div class="status-pill">Active</div>
                    @if ($nursery->current_period_end)
                        <p class="mt-3 mb-0 text-muted">Next billing date: {{ $nursery->current_period_end->format('d/m/Y') }}</p>
                    @endif
                @elseif ($nursery->gateway_status === 'past_due')
                    <div class="status-pill">Past due</div>
                    @if ($nursery->subscriptionGraceEndsAt())
                        <p class="mt-3 mb-0 text-muted">Grace period ends: {{ $nursery->subscriptionGraceEndsAt()->format('d/m/Y') }}</p>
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
            const isTrial = @json($canTrial);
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
                if (label) label.textContent = @json($submitLabel);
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
                    // Free trial: the card is only stored now and charged after the free month.
                    const tokenResult = await card.tokenize({
                        ...(isTrial ? {} : { amount: amount, currencyCode: currency }),
                        intent: isTrial ? 'STORE' : 'CHARGE_AND_STORE',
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
                    const response = await fetch(isTrial ? '{{ route('billing.trial') }}' : '{{ route('billing.checkout') }}', {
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
