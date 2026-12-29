@extends('layouts.family')

@section('title', __('Invoices'))

@php
    $money = fn ($p) => \App\Models\Invoice::money((int) $p);
    $ddActive = $mandate && in_array($mandate->status, ['active', 'submitted', 'pending_submission'], true);
    $owing = collect($invoices)->filter(fn ($i) => in_array($i->displayStatus(), ['sent', 'overdue'], true));
    $owed = $owing->sum(fn ($i) => $i->balance());
    $overdue = $owing->filter(fn ($i) => $i->displayStatus() === 'overdue')->count();
    $pill = fn ($state) => match ($state) {
        'paid' => ['fam-pill-paid', __('Paid')],
        'overdue' => ['fam-pill-overdue', __('Overdue')],
        'void' => ['fam-pill-void', __('Cancelled')],
        default => ['fam-pill-due', __('Due')],
    };
@endphp

@section('content')
    <div class="fam-section-head">
        <div>
            <h2 class="fam-title">{{ __('Invoices') }}</h2>
            <p class="fam-subtitle">{{ __('Fees for :name. Open an invoice to see the details or pay.', ['name' => $child->name]) }}</p>
        </div>
    </div>

    @if (collect($invoices)->isNotEmpty())
        <div class="fam-stats">
            <div class="fam-stat">
                <div class="fam-stat-label">{{ __('To pay') }}</div>
                <div class="fam-stat-value">{{ $money($owed) }}</div>
            </div>
            <div class="fam-stat">
                <div class="fam-stat-label">{{ __('Overdue') }}</div>
                <div class="fam-stat-value {{ $overdue ? 'text-danger' : '' }}">{{ $overdue }}</div>
            </div>
        </div>
    @endif

    @if ($directDebitReady || $mandate)
        <div class="fam-card fam-dd">
            <span class="fam-dd-icon" aria-hidden="true"><i class="fa-solid fa-building-columns"></i></span>
            <div class="flex-grow-1 min-w-0">
                <div class="fw-bold d-flex align-items-center gap-2 flex-wrap">
                    {{ __('Direct Debit') }}
                    @if ($ddActive)<span class="fam-pill fam-pill-paid">{{ __($mandate->statusLabel()) }}</span>@endif
                </div>
                <div class="small text-muted">
                    @if ($ddActive)
                        {{ __('Set up. You can pay invoices from your bank account.') }}
                    @elseif ($mandate)
                        {{ __('Your Direct Debit is :status. You can set up a new one.', ['status' => strtolower(__($mandate->statusLabel()))]) }}
                    @else
                        {{ __('Pay invoices from your bank account. Your bank details are entered securely with GoCardless.') }}
                    @endif
                </div>
            </div>
            @if ($directDebitReady && !$ddActive)
                {{-- A link, not a form: the site's form-action policy would block the redirect to GoCardless. --}}
                <a class="btn btn-primary" href="{{ route('family.direct-debit', ['child' => $child->id]) }}" rel="nofollow">{{ __('Set up Direct Debit') }}</a>
            @endif
        </div>
    @endif

    @if (collect($invoices)->isEmpty())
        <div class="fam-card fam-empty">
            <div class="fam-empty-icon"><i class="fa-regular fa-file-lines" aria-hidden="true"></i></div>
            <strong>{{ __('No invoices yet') }}</strong>
            {{ __('Invoices from the nursery appear here when they are sent.') }}
        </div>
    @else
        <div class="fam-card fam-list">
            @foreach ($invoices as $invoice)
                @php
                    [$pillClass, $pillText] = $pill($invoice->displayStatus());
                @endphp
                <a class="fam-invoice" href="{{ $invoice->publicUrl() }}">
                    <span class="fam-invoice-icon" aria-hidden="true"><i class="fa-regular fa-file-lines"></i></span>
                    <div class="flex-grow-1 min-w-0">
                        <div class="fw-bold">{{ $invoice->period_start->format('F Y') }}</div>
                        <div class="small text-muted text-truncate">{{ $invoice->number }} · {{ __('Due :date', ['date' => $invoice->due_date->format('d/m/Y')]) }}</div>
                    </div>
                    <div class="text-end">
                        <div class="fw-bold">{{ $money($invoice->displayStatus() === 'paid' ? $invoice->total : $invoice->balance()) }}</div>
                        <span class="fam-pill {{ $pillClass }}">{{ $pillText }}</span>
                    </div>
                    <i class="fa-solid fa-chevron-right text-muted small" aria-hidden="true"></i>
                </a>
            @endforeach
        </div>
    @endif
@endsection
