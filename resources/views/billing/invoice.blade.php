@extends('layouts.app')

@section('page_heading', 'Invoice')

@section('content')
@php
    $amount = $payment->amount ? number_format($payment->amount / 100, 2) : '0.00';
    $currency = strtoupper($payment->currency ?? config('services.square.currency', 'gbp'));
    $paidAt = $payment->paid_at ?? $payment->created_at;
    $cardBrand = $payment->card_brand
        ? ucwords(str_replace('_', ' ', $payment->card_brand))
        : 'Card';
    $cardLabel = $payment->card_last4
        ? ($cardBrand . ' ending ' . $payment->card_last4)
        : 'Card on file';
@endphp
<div class="container">
    <div class="page-hero">
        <div>
            <span class="hero-tag">Billing</span>
            <h1 class="display-6 fw-bold mb-2">Invoice {{ $invoiceNumber }}</h1>
            <p class="text-muted mb-0">Payment record for {{ $nursery->name }}.</p>
        </div>
        <div class="d-flex gap-2">
            <button class="btn btn-primary btn-lg" type="button" onclick="window.print()">Print invoice</button>
            <a class="btn btn-outline-primary btn-lg" href="{{ route('billing.history') }}">Back to history</a>
        </div>
    </div>

    <div class="section-card">
        <div class="section-header">
            <div>
                <h2 class="section-title">Invoice details</h2>
                <p class="section-subtitle">Keep this receipt for your records.</p>
            </div>
            <span class="badge-soft">{{ $amount }} {{ $currency }}</span>
        </div>

        <div class="row g-4">
            <div class="col-lg-6">
                <div class="info-list">
                    <div>
                        <strong>Invoice number</strong>
                        <span>{{ $invoiceNumber }}</span>
                    </div>
                    <div>
                        <strong>Status</strong>
                        <span>{{ ucfirst($payment->status ?? 'succeeded') }}</span>
                    </div>
                    <div>
                        <strong>Paid on</strong>
                        <span>{{ $paidAt ? $paidAt->format('M d, Y H:i') : '-' }}</span>
                    </div>
                    <div>
                        <strong>Transaction ID</strong>
                        <span>{{ $transactionId }}</span>
                    </div>
                </div>
            </div>
            <div class="col-lg-6">
                <div class="info-list">
                    <div>
                        <strong>Billed to</strong>
                        <span>{{ $nursery->name }}</span>
                    </div>
                    <div>
                        <strong>Contact email</strong>
                        <span>{{ optional($nursery->owner)->email ?? '-' }}</span>
                    </div>
                    <div>
                        <strong>Payment method</strong>
                        <span>{{ $cardLabel }}</span>
                    </div>
                    <div>
                        <strong>Description</strong>
                        <span>{{ $payment->description ?? 'Nursery monthly subscription' }}</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<style>@media print {.dashboard-sidebar,.dashboard-topbar,.page-hero .d-flex,.toast-stack{display:none!important}.dashboard-main{margin:0!important}.section-card{box-shadow:none!important;border:1px solid #bbb!important}}</style>
@endsection
