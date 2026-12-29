<!doctype html>
<html lang="en-GB">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>{{ __('Invoice') }} {{ $invoice->number }} · {{ $invoice->nursery?->name }}</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css">
    <style>
        :root {
            --nf-brand: #106e69;
            --nf-brand-dark: #0b5f5a;
            --nf-ink: #13201e;
            --nf-muted: #6b7280;
            --nf-line: #e5e9ee;
            --nf-page: #f3f6f8;
        }
        body { background: var(--nf-page); color: var(--nf-ink); font-family: system-ui, -apple-system, "Segoe UI", Roboto, Arial, sans-serif; }
        .nf-wrap { max-width: 760px; margin: 0 auto; padding: 24px 16px 40px; }

        .nf-brand { display: flex; align-items: center; gap: 12px; margin-bottom: 18px; }
        .nf-brand-mark { width: 44px; height: 44px; border-radius: 12px; background: var(--nf-brand); color: #fff; display: grid; place-items: center; font-weight: 700; font-size: 18px; overflow: hidden; flex-shrink: 0; }
        .nf-brand-mark img { width: 100%; height: 100%; object-fit: cover; background: #fff; }
        .nf-brand-name { font-weight: 700; font-size: 18px; line-height: 1.2; }
        .nf-brand-sub { color: var(--nf-muted); font-size: 13px; }

        .nf-card { background: #fff; border: 1px solid var(--nf-line); border-radius: 16px; box-shadow: 0 6px 24px rgba(15, 23, 42, .05); }
        .nf-summary { padding: 24px; margin-bottom: 16px; }
        .nf-summary-top { display: flex; justify-content: space-between; align-items: flex-start; gap: 12px; flex-wrap: wrap; }
        .nf-label { color: var(--nf-muted); font-size: 13px; font-weight: 600; text-transform: uppercase; letter-spacing: .04em; }
        .nf-amount { font-size: 40px; font-weight: 800; line-height: 1.1; margin: 4px 0 6px; letter-spacing: -.01em; }
        .nf-meta { color: var(--nf-muted); font-size: 14px; }
        .nf-meta strong { color: var(--nf-ink); }

        .nf-pill { display: inline-flex; align-items: center; gap: 6px; padding: 5px 12px; border-radius: 999px; font-size: 13px; font-weight: 700; white-space: nowrap; }
        .nf-pill::before { content: ""; width: 8px; height: 8px; border-radius: 50%; background: currentColor; }
        .nf-pill-due { background: #e8f3f2; color: var(--nf-brand-dark); }
        .nf-pill-paid { background: #e7f6ee; color: #137a48; }
        .nf-pill-overdue { background: #fdecec; color: #c0392b; }
        .nf-pill-void { background: #eef0f3; color: #4b5563; }

        .nf-actions { display: flex; flex-wrap: wrap; gap: 10px; margin-top: 20px; }
        .nf-actions .btn { border-radius: 10px; padding: 11px 18px; font-weight: 600; }
        .nf-btn-pay { background: var(--nf-brand); border-color: var(--nf-brand); color: #fff; }
        .nf-btn-pay:hover, .nf-btn-pay:focus-visible { background: var(--nf-brand-dark); border-color: var(--nf-brand-dark); color: #fff; }
        .nf-btn-soft { background: #fff; border: 1px solid var(--nf-line); color: var(--nf-ink); }
        .nf-btn-soft:hover { background: #f6f8fa; border-color: #d5dbe1; color: var(--nf-ink); }
        @media (max-width: 575.98px) {
            .nf-actions .btn { flex: 1 1 100%; }
            .nf-amount { font-size: 34px; }
        }

        .nf-note { border-radius: 12px; padding: 12px 14px; font-size: 14px; margin-bottom: 16px; border: 1px solid transparent; }
        .nf-note-success { background: #e7f6ee; border-color: #c4ead5; color: #0f5d37; }
        .nf-note-info { background: #e8f1fb; border-color: #c9dcf3; color: #1d4f86; }
        .nf-note-warning { background: #fff5e6; border-color: #fde0b3; color: #8a5300; }
        .nf-note-danger { background: #fdecec; border-color: #f6c9c9; color: #9b2c2c; }

        .nf-details { padding: 24px; }
        .nf-secure { text-align: center; color: var(--nf-muted); font-size: 13px; margin-top: 18px; }

        @media print {
            body { background: #fff; }
            .nf-wrap { padding: 0; max-width: none; }
            .nf-card { border: 0; box-shadow: none; }
            .nf-details { padding: 0; }
            .no-print { display: none !important; }
        }
    </style>
</head>
<body>
@php
    $nursery = $invoice->nursery;
    $money = fn ($p) => \App\Models\Invoice::money((int) $p);
    $balance = $invoice->balance();
    $state = $invoice->displayStatus();
    [$pillClass, $pillText] = match ($state) {
        'paid' => ['nf-pill-paid', __('Paid')],
        'overdue' => ['nf-pill-overdue', __('Overdue')],
        'void' => ['nf-pill-void', __('Cancelled')],
        default => ['nf-pill-due', __('Due')],
    };
    $logoUrl = !empty($nursery?->logo_path) ? \App\Support\Uploads::url($nursery->logo_path) : null;
    $initial = mb_strtoupper(mb_substr(trim((string) $nursery?->name) ?: 'N', 0, 1));
@endphp
    <main class="nf-wrap">
        <header class="nf-brand no-print">
            <div class="nf-brand-mark" aria-hidden="true">
                @if ($logoUrl)<img src="{{ $logoUrl }}" alt="" onerror="this.replaceWith(this.dataset.initial)" data-initial="{{ $initial }}">@else{{ $initial }}@endif
            </div>
            <div>
                <div class="nf-brand-name">{{ $nursery?->name }}</div>
                <div class="nf-brand-sub">{{ __('Invoice for :child', ['child' => $invoice->child?->name]) }}</div>
            </div>
        </header>

        @if ($errors->has('pay'))
            <div class="nf-note nf-note-danger no-print" role="alert">{{ $errors->first('pay') }}</div>
        @endif
        @if ($invoice->status === 'paid')
            <div class="nf-note nf-note-success no-print" role="status">{{ __('This invoice is paid. Thank you.') }}</div>
        @elseif ($justPaid)
            <div class="nf-note nf-note-info no-print" role="status">{{ __('Thank you. Your payment is being confirmed and this page will show it shortly.') }}</div>
        @elseif ($collecting)
            <div class="nf-note nf-note-info no-print" role="status">{{ __('This invoice is being collected by Direct Debit.') }}</div>
        @elseif ($mandate && request()->boolean('dd'))
            <div class="nf-note nf-note-success no-print" role="status">{{ __('Thank you. Your Direct Debit is set up.') }}</div>
        @elseif ($invoice->isOverdue())
            <div class="nf-note nf-note-warning no-print" role="status">{{ __('This invoice is overdue. Please pay as soon as you can.') }}</div>
        @endif

        <section class="nf-card nf-summary no-print" aria-label="{{ __('Amount to pay') }}">
            <div class="nf-summary-top">
                <div>
                    <div class="nf-label">{{ $balance > 0 ? __('Amount to pay') : __('Invoice total') }}</div>
                    <div class="nf-amount">{{ $money($balance > 0 ? $balance : $invoice->total) }}</div>
                    <div class="nf-meta">
                        {{ __('Invoice') }} <strong>{{ $invoice->number }}</strong>
                        @if ($invoice->status !== 'paid')
                            · {{ __('Due') }} <strong>{{ $invoice->due_date->format('d/m/Y') }}</strong>
                        @endif
                    </div>
                </div>
                <span class="nf-pill {{ $pillClass }}">{{ $pillText }}</span>
            </div>

            <div class="nf-actions">
                @if ($canPayOnline)
                    {{-- A link, not a form: the site's form-action policy would block the redirect to Square. --}}
                    <a class="btn nf-btn-pay" href="{{ route('parent-invoices.pay', $invoice->public_token) }}" rel="nofollow">{{ __('Pay :amount by card', ['amount' => $money($balance)]) }}</a>
                @endif
                @if ($canPayByDirectDebit)
                    {{-- The parent already has a Direct Debit: this collects the invoice from it. --}}
                    <a class="btn nf-btn-soft" href="{{ route('parent-invoices.direct-debit', $invoice->public_token) }}" rel="nofollow"
                        onclick="return confirm(this.dataset.confirm)" data-confirm="{{ __('Collect :amount from your bank account by Direct Debit? It usually takes 3 to 5 working days.', ['amount' => $money($balance)]) }}">{{ __('Pay :amount by Direct Debit', ['amount' => $money($balance)]) }}</a>
                @elseif ($canSetUpDirectDebit)
                    <a class="btn nf-btn-soft" href="{{ route('parent-invoices.direct-debit', $invoice->public_token) }}" rel="nofollow">{{ __('Pay by Direct Debit') }}</a>
                @endif
                <button type="button" class="btn nf-btn-soft" onclick="window.print()">{{ __('Print or save as PDF') }}</button>
            </div>
        </section>

        <section class="nf-card nf-details" aria-label="{{ __('Invoice details') }}">
            @include('parent_fees._document')
        </section>

        @if ($canPayOnline || $canSetUpDirectDebit || $canPayByDirectDebit)
            <p class="nf-secure no-print">&#128274; {{ __('Payments are handled securely by our payment provider. Your card and bank details are never stored by the nursery.') }}</p>
        @endif
    </main>
</body>
</html>
