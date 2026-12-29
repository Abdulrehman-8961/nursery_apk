<!doctype html>
<html>
<head>
    <meta charset="utf-8">
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 12px; color: #111827; }
        .wrap { padding: 10px; }
        h2 { font-size: 15px; margin: 14px 0 4px; }
        .muted { color: #6b7280; }
        .amount { float: right; font-size: 15px; font-weight: 700; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        td { border: 1px solid #d1d5db; padding: 8px 6px; vertical-align: top; }
        td.label { width: 32%; font-weight: 700; background: #f3f4f6; }
    </style>
</head>
<body>
    {{-- The website's invoice page (billing.invoice) as a printable PDF. --}}
    @php
        $amount = $payment->amount ? number_format($payment->amount / 100, 2) : '0.00';
        $currency = strtoupper($payment->currency ?? config('services.square.currency', 'gbp'));
        $paidAt = $payment->paid_at ?? $payment->created_at;
        $cardBrand = $payment->card_brand ? ucwords(str_replace('_', ' ', $payment->card_brand)) : 'Card';
        $cardLabel = $payment->card_last4 ? ($cardBrand . ' ending ' . $payment->card_last4) : 'Card on file';
    @endphp
    <div class="wrap">
        @include('partials.nursery_print_header', [
            'nursery' => $nursery,
            'mode' => 'pdf',
            'title' => 'INVOICE ' . $invoiceNumber,
            'meta' => 'Payment record for ' . $nursery->name . '.',
        ])

        <span class="amount">{{ $amount }} {{ $currency }}</span>
        <h2>Invoice details</h2>
        <div class="muted">Keep this receipt for your records.</div>

        <table>
            <tr><td class="label">Invoice number</td><td>{{ $invoiceNumber }}</td></tr>
            <tr><td class="label">Status</td><td>{{ ucfirst($payment->status ?? 'succeeded') }}</td></tr>
            <tr><td class="label">Paid on</td><td>{{ $paidAt ? $paidAt->format('d/m/Y H:i') : '-' }}</td></tr>
            <tr><td class="label">Transaction ID</td><td>{{ $transactionId }}</td></tr>
            <tr><td class="label">Billed to</td><td>{{ $nursery->name }}</td></tr>
            <tr><td class="label">Contact email</td><td>{{ optional($nursery->owner)->email ?? '-' }}</td></tr>
            <tr><td class="label">Payment method</td><td>{{ $cardLabel }}</td></tr>
            <tr><td class="label">Description</td><td>{{ $payment->description ?? 'Nursery monthly subscription' }}</td></tr>
        </table>
    </div>
</body>
</html>
