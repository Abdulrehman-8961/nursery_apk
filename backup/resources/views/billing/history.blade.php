@extends('layouts.app')

@section('page_heading', 'Billing History')

@section('content')
@php
    $formatAmount = function ($payment) {
        $amount = $payment->amount ? number_format($payment->amount / 100, 2) : '0.00';
        $currency = strtoupper($payment->currency ?? config('services.square.currency', 'gbp'));
        return $amount . ' ' . $currency;
    };
@endphp
<div class="container py-4">
    <div class="page-hero">
        <div>
            <span class="hero-tag">Billing</span>
            <h1 class="display-6 fw-bold mb-2">Transactions history</h1>
            <p class="text-muted mb-0">Review payments and invoices for {{ $nursery->name }}.</p>
        </div>
        <div class="d-flex gap-2">
            <a class="btn btn-outline-primary btn-lg" href="{{ route('billing.subscribe') }}">Back to billing</a>
        </div>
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
                                <td>{{ $paidAt ? $paidAt->format('M d, Y') : '-' }}</td>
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
