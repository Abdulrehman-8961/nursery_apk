{{-- The invoice itself, shared by the print page and the parent's page. Needs $invoice, $fees. --}}
@php
    $money = fn ($p) => \App\Models\Invoice::money((int) $p);
    $nursery = $invoice->nursery;
    $address = collect([$nursery?->address, $nursery?->city, $nursery?->postal_code])->filter()->join(', ');
@endphp
<style>
    .nf-invoice-doc { color: #13201e; }
    .nf-invoice-doc .nf-doc-head { display: flex; flex-wrap: wrap; justify-content: space-between; gap: 16px; padding-bottom: 18px; margin-bottom: 18px; border-bottom: 1px solid #e5e9ee; }
    .nf-invoice-doc .nf-doc-title { font-size: 22px; font-weight: 800; margin: 0 0 2px; }
    .nf-invoice-doc .nf-doc-small { color: #6b7280; font-size: 13px; line-height: 1.5; }
    .nf-invoice-doc .nf-doc-dates { text-align: right; font-size: 14px; line-height: 1.7; }
    .nf-invoice-doc .nf-doc-dates span { color: #6b7280; display: inline-block; min-width: 46px; }
    .nf-invoice-doc .nf-doc-parties { display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 12px; margin-bottom: 20px; }
    .nf-invoice-doc .nf-doc-box { background: #f6f8fa; border-radius: 12px; padding: 12px 14px; }
    .nf-invoice-doc .nf-doc-box-label { color: #6b7280; font-size: 12px; font-weight: 600; text-transform: uppercase; letter-spacing: .04em; margin-bottom: 4px; }
    .nf-invoice-doc .nf-doc-box-main { font-weight: 700; }
    .nf-invoice-doc table { width: 100%; border-collapse: collapse; font-size: 15px; }
    .nf-invoice-doc thead th { color: #6b7280; font-size: 12px; font-weight: 600; text-transform: uppercase; letter-spacing: .04em; padding: 0 8px 8px; border-bottom: 1px solid #e5e9ee; }
    .nf-invoice-doc tbody td { padding: 12px 8px; border-bottom: 1px solid #eef1f4; }
    .nf-invoice-doc tbody tr.is-funding td { color: #137a48; }
    .nf-invoice-doc tfoot td, .nf-invoice-doc tfoot th { padding: 8px; }
    .nf-invoice-doc tfoot .nf-doc-total th { padding-top: 14px; }
    .nf-invoice-doc tfoot .nf-doc-paid td { color: #6b7280; font-size: 14px; }
    .nf-invoice-doc tfoot .nf-doc-due th { border-top: 2px solid #13201e; font-size: 18px; padding-top: 12px; }
    .nf-invoice-doc .nf-doc-num { text-align: right; white-space: nowrap; }
    .nf-invoice-doc .nf-doc-notes { margin-top: 18px; font-size: 14px; }
    .nf-invoice-doc .nf-doc-howto { margin-top: 12px; background: #f6f8fa; border-radius: 12px; padding: 12px 14px; font-size: 14px; white-space: pre-line; }
    @media (max-width: 575.98px) {
        .nf-invoice-doc .nf-doc-dates { text-align: left; }
        .nf-invoice-doc .nf-col-qty, .nf-invoice-doc .nf-col-price { display: none; }
    }
    @media print { .nf-invoice-doc .nf-doc-box, .nf-invoice-doc .nf-doc-howto { background: #fff; border: 1px solid #e5e9ee; } }
</style>
<div class="nf-invoice-doc">
    <div class="nf-doc-head">
        <div>
            <div class="nf-doc-title">{{ $nursery?->name }}</div>
            @if ($address)<div class="nf-doc-small">{{ $address }}</div>@endif
            @if ($nursery?->phone)<div class="nf-doc-small">{{ $nursery->phone }}</div>@endif
        </div>
        <div class="nf-doc-dates">
            <div class="nf-doc-title">{{ __('Invoice') }} {{ $invoice->number }}</div>
            <div><span>{{ __('Date') }}</span> {{ $invoice->issue_date->format('d/m/Y') }}</div>
            <div><span>{{ __('Due') }}</span> <strong>{{ $invoice->due_date->format('d/m/Y') }}</strong></div>
        </div>
    </div>

    <div class="nf-doc-parties">
        <div class="nf-doc-box">
            <div class="nf-doc-box-label">{{ __('Bill to') }}</div>
            <div class="nf-doc-box-main">{{ $invoice->child?->parent_name ?: __('Parent / carer') }}</div>
        </div>
        <div class="nf-doc-box">
            <div class="nf-doc-box-label">{{ __('Child') }}</div>
            <div class="nf-doc-box-main">{{ $invoice->child?->name }}</div>
            <div class="nf-doc-small">{{ $invoice->period_start->format('d/m/Y') }} – {{ $invoice->period_end->format('d/m/Y') }}</div>
        </div>
    </div>

    <table>
        <thead>
            <tr>
                <th>{{ __('Description') }}</th>
                <th class="nf-doc-num nf-col-qty">{{ __('Qty') }}</th>
                <th class="nf-doc-num nf-col-price">{{ __('Price') }}</th>
                <th class="nf-doc-num">{{ __('Amount') }}</th>
            </tr>
        </thead>
        <tbody>
            @foreach ($invoice->lines as $line)
                <tr class="{{ $line->amount < 0 ? 'is-funding' : '' }}">
                    <td>
                        {{ $line->description }}
                        <div class="nf-doc-small d-sm-none">{{ rtrim(rtrim(number_format($line->quantity, 2), '0'), '.') }} × {{ $money($line->unit_amount) }}</div>
                    </td>
                    <td class="nf-doc-num nf-col-qty">{{ rtrim(rtrim(number_format($line->quantity, 2), '0'), '.') }}</td>
                    <td class="nf-doc-num nf-col-price">{{ $money($line->unit_amount) }}</td>
                    <td class="nf-doc-num">{{ $money($line->amount) }}</td>
                </tr>
            @endforeach
        </tbody>
        <tfoot>
            <tr class="nf-doc-total">
                <th colspan="3" class="nf-doc-num d-none d-sm-table-cell">{{ __('Total') }}</th>
                <th class="nf-doc-num d-sm-none">{{ __('Total') }}</th>
                <th class="nf-doc-num">{{ $money($invoice->total) }}</th>
            </tr>
            @foreach ($invoice->payments as $payment)
                <tr class="nf-doc-paid">
                    <td colspan="3" class="nf-doc-num d-none d-sm-table-cell">{{ __('Paid') }} {{ $payment->paid_at->format('d/m/Y') }} ({{ $payment->methodLabel() }})</td>
                    <td class="nf-doc-num d-sm-none">{{ __('Paid') }} {{ $payment->paid_at->format('d/m/Y') }} ({{ $payment->methodLabel() }})</td>
                    <td class="nf-doc-num">-{{ $money($payment->amount) }}</td>
                </tr>
            @endforeach
            <tr class="nf-doc-due">
                <th colspan="3" class="nf-doc-num d-none d-sm-table-cell">{{ __('To pay') }}</th>
                <th class="nf-doc-num d-sm-none">{{ __('To pay') }}</th>
                <th class="nf-doc-num">{{ $money($invoice->balance()) }}</th>
            </tr>
        </tfoot>
    </table>

    @if ($invoice->notes)
        <p class="nf-doc-notes mb-0">{{ $invoice->notes }}</p>
    @endif
    @if ($fees->payment_instructions)
        <div class="nf-doc-howto"><strong>{{ __('How to pay') }}</strong>
{{ $fees->payment_instructions }}</div>
    @endif
</div>
