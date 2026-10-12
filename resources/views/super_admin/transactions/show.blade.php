@extends('layouts.app')

@section('page_heading', 'Super Admin • Transaction Details')

@section('content')
    <div class="container-fluid">
        <div class="row g-3">
            <div class="col-12 col-lg-5">
                <div class="section-card">
                    <div class="section-header">
                        <div>
                            <h2 class="section-title mb-1">Transaction #{{ $payment->id }}</h2>
                            <p class="section-subtitle mb-0">{{ $invoiceNumber }}</p>
                        </div>
                        @if ($nursery)
                            <a class="btn btn-sm btn-outline-primary" href="{{ route('super_admin.nurseries.show', $nursery) }}">Nursery</a>
                        @endif
                    </div>

                    <div class="row g-3">
                        <div class="col-6">
                            <div class="text-muted small">Status</div>
                            <div class="fw-semibold">
                                <span class="badge bg-secondary">{{ $payment->status }}</span>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="text-muted small">Paid At</div>
                            <div class="fw-semibold">{{ $payment->paid_at?->format('M d, Y g:i A') ?? '-' }}</div>
                        </div>
                        <div class="col-6">
                            <div class="text-muted small">Amount</div>
                            <div class="fw-semibold">
                                @php
                                    $currency = strtoupper((string) ($payment->currency ?? ''));
                                    $amount = $payment->amount !== null ? number_format(((int) $payment->amount) / 100, 2) : null;
                                @endphp
                                {{ $amount ? $amount . ($currency ? ' ' . $currency : '') : '-' }}
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="text-muted small">Method</div>
                            <div class="fw-semibold">
                                @php
                                    $method = trim((string) ($payment->card_brand ?? ''));
                                    if ($method !== '' && $payment->card_last4) {
                                        $method .= ' •••• ' . $payment->card_last4;
                                    } elseif ($method === '' && $payment->card_last4) {
                                        $method = '•••• ' . $payment->card_last4;
                                    }
                                @endphp
                                {{ $method !== '' ? $method : '-' }}
                            </div>
                        </div>
                    </div>

                    <hr>

                    <div class="text-muted small">Transaction ID</div>
                    <div class="fw-semibold">{{ $transactionId }}</div>

                    <div class="text-muted small mt-3">Gateway</div>
                    <div class="fw-semibold">{{ ucfirst($payment->gateway ?? 'square') }}</div>

                    <div class="text-muted small mt-3">Payment ID</div>
                    <div class="fw-semibold">{{ $payment->gateway_payment_id ?? $payment->payment_intent_id ?? '-' }}</div>

                    <div class="text-muted small mt-3">Reference ID</div>
                    <div class="fw-semibold">{{ $payment->gateway_transaction_id ?? $payment->charge_id ?? '-' }}</div>

                    <div class="text-muted small mt-3">Description</div>
                    <div class="fw-semibold">{{ $payment->description ?? '-' }}</div>
                </div>
            </div>

            <div class="col-12 col-lg-7">
                <div class="section-card">
                    <div class="section-header">
                        <div>
                            <h2 class="section-title mb-1">Nursery</h2>
                            <p class="section-subtitle mb-0">Who paid and where it belongs.</p>
                        </div>
                    </div>

                    <div class="row g-3">
                        <div class="col-12">
                            <div class="text-muted small">Nursery Name</div>
                            <div class="fw-semibold">{{ $nursery?->name ?? '-' }}</div>
                        </div>
                        <div class="col-12 col-md-6">
                            <div class="text-muted small">Nursery ID</div>
                            <div class="fw-semibold">{{ $nursery ? '#' . $nursery->id : '-' }}</div>
                        </div>
                        <div class="col-12 col-md-6">
                            <div class="text-muted small">Owner</div>
                            <div class="fw-semibold">{{ $owner?->name ?? '-' }}</div>
                            <div class="text-muted small">{{ $owner?->email ?? '' }}</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
