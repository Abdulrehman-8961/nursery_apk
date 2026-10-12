@extends('layouts.app')

@section('page_heading', 'Invoices')

@section('content')
@php
    $formatAmount = function ($payment) {
        $amount = $payment->amount ? number_format($payment->amount / 100, 2) : '0.00';
        $currency = strtoupper($payment->currency ?? config('services.square.currency', 'gbp'));

        return $amount . ' ' . $currency;
    };
@endphp

<div class="container">
    <div class="section-card mb-3">
        <div class="section-header align-items-start">
            <div>
                <h2 class="section-title">Invoices</h2>
                <p class="section-subtitle mb-0">Invoice records and payment receipts for {{ $nursery->name }}.</p>
            </div>
            <div class="d-flex flex-wrap gap-2 phase-four-card-actions">
                <a class="btn btn-primary btn-sm" href="{{ route('billing.history') }}">Parent Payments</a>
                <a class="btn btn-outline-primary btn-sm" href="{{ route('billing.subscribe') }}">Billing</a>
                <a class="btn btn-outline-secondary btn-sm" href="{{ route('finance.index') }}">Finance Overview</a>
            </div>
        </div>

        <div class="row g-3">
            @foreach ($stats as $stat)
                <div class="col-6 col-lg-3">
                    <div class="border rounded-3 p-3 h-100">
                        <div class="text-muted small">{{ $stat['label'] }}</div>
                        <div class="h4 mb-0">{{ $stat['value'] }}</div>
                        <div class="text-muted small mt-1">{{ $stat['hint'] }}</div>
                    </div>
                </div>
            @endforeach
        </div>
    </div>

    <div class="section-card">
        <div class="section-header">
            <div>
                <h2 class="section-title">Invoice list</h2>
                <p class="section-subtitle mb-0">Open any invoice to view the receipt details.</p>
            </div>
        </div>

        @if ($payments->isEmpty())
            <div class="placeholder-box">
                <p class="mb-2">No invoices yet.</p>
                <span class="text-muted small">Completed payments will appear here as invoice records.</span>
            </div>
        @else
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Invoice</th>
                            <th>Date</th>
                            <th>Amount</th>
                            <th>Status</th>
                            <th class="text-end">Open</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($payments as $payment)
                            @php
                                $paidAt = $payment->paid_at ?? $payment->created_at;
                                $invoiceNumber = 'INV-' . str_pad((string) $payment->id, 6, '0', STR_PAD_LEFT);
                            @endphp
                            <tr>
                                <td class="fw-semibold">{{ $invoiceNumber }}</td>
                                <td>{{ $paidAt ? $paidAt->format('M d, Y') : '-' }}</td>
                                <td>{{ $formatAmount($payment) }}</td>
                                <td><span class="badge bg-success">{{ ucfirst($payment->status ?? 'succeeded') }}</span></td>
                                <td class="text-end">
                                    <a class="btn btn-outline-primary btn-sm" href="{{ route('billing.invoice', $payment) }}">View</a>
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
