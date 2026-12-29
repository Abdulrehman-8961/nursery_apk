@extends('layouts.app')

@section('page_heading', 'Payment history')

@section('content')
@php
    $formatAmount = function ($payment) {
        $amount = $payment->amount ? number_format($payment->amount / 100, 2) : '0.00';
        $currency = strtoupper($payment->currency ?? config('services.square.currency', 'gbp'));
        return $amount . ' ' . $currency;
    };
@endphp
<div class="container">
    <div class="page-hero">
        <div>
            <span class="hero-tag">My subscription</span>
            <h1 class="display-6 fw-bold mb-2">Payment history</h1>
            <p class="text-muted mb-0">Payments for {{ $nursery->name }}'s NurseryFlow subscription.</p>
        </div>
    </div>

    {{-- Outside the hidden page hero, so the buttons show. --}}
    <div class="d-flex flex-wrap justify-content-end gap-2 mb-3">
        <a class="btn btn-outline-primary" href="{{ route('billing.subscribe') }}">Back to my subscription</a>
        <a class="btn btn-outline-primary" href="{{ route('finance.invoices') }}">Invoices</a>
    </div>

    <div class="section-card">
        <div class="section-header">
            <div>
                <h2 class="section-title">Payments</h2>
                <p class="section-subtitle">Monthly subscription charges for your nursery.</p>
            </div>
        </div>

        @if ($payments->isEmpty())
            <div class="placeholder-box">
                <p class="mb-2">No transactions yet.</p>
                <span class="text-muted small">Complete your first payment to see invoices.</span>
            </div>
        @else
            <div class="table-responsive">
                <table class="table align-middle">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Amount</th>
                            <th>Status</th>
                            <th>Card</th>
                            <th>Transaction</th>
                            <th>Invoice</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($payments as $payment)
                            @php
                                $paidAt = $payment->paid_at ?? $payment->created_at;
                                $cardBrand = $payment->card_brand
                                    ? ucwords(str_replace('_', ' ', $payment->card_brand))
                                    : 'Card';
                                $cardLabel = $payment->card_last4
                                    ? ($cardBrand . ' ' . $payment->card_last4)
                                    : 'Card on file';
                                $transactionId = $payment->gateway_transaction_id
                                    ?: $payment->gateway_payment_id
                                    ?: $payment->charge_id
                                    ?: $payment->payment_intent_id;
                            @endphp
                            <tr>
                                <td>{{ $paidAt ? $paidAt->format('d/m/Y') : '-' }}</td>
                                <td>{{ $formatAmount($payment) }}</td>
                                <td>
                                    <span class="status-pill">{{ ucfirst($payment->status ?? 'succeeded') }}</span>
                                </td>
                                <td>{{ $cardLabel }}</td>
                                <td>
                                    <span class="text-muted small">{{ $transactionId }}</span>
                                </td>
                                <td>
                                    <a class="btn btn-outline-primary btn-sm" href="{{ route('billing.invoice', $payment) }}">View invoice</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>
@endsection
