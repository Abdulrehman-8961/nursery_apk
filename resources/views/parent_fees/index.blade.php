@extends('layouts.app')

@section('page_heading', __('Parent invoices'))

@section('content')
@php($money = fn ($p) => \App\Models\Invoice::money((int) $p))
<div class="container">
    @include('parent_fees._nav')

    @unless ($fees->exists && $fees->hasPrices())
        <div class="alert alert-warning d-flex flex-wrap align-items-center gap-2">
            <span>{{ __('Set your session prices first, then make the month\'s invoices.') }}</span>
            <a class="btn btn-sm btn-warning ms-auto" href="{{ route('parent-fees.settings') }}">{{ __('Fee settings') }}</a>
        </div>
    @endunless

    <div class="row g-3 mb-3">
        @foreach ([
            [__('Owed by parents'), $money($stats['outstanding']), trans_choice(':count invoice|:count invoices', $stats['outstanding_count'], ['count' => $stats['outstanding_count']]), ''],
            [__('Overdue'), $money($stats['overdue']), trans_choice(':count invoice|:count invoices', $stats['overdue_count'], ['count' => $stats['overdue_count']]), $stats['overdue_count'] ? 'text-danger' : ''],
            [__('Paid this month'), $money($stats['paid_this_month']), today()->format('F Y'), 'text-success'],
            [__('Drafts to send'), $stats['drafts'], __('Check, then send'), ''],
        ] as [$label, $value, $hint, $class])
            <div class="col-6 col-lg-3">
                <div class="section-card h-100 mb-0">
                    <div class="text-muted small">{{ $label }}</div>
                    <div class="h4 mb-0 {{ $class }}">{{ $value }}</div>
                    <div class="text-muted small mt-1">{{ $hint }}</div>
                </div>
            </div>
        @endforeach
    </div>

    <div class="section-card mb-3">
        <div class="section-header align-items-start">
            <div>
                <h2 class="section-title">{{ __('Make invoices') }}</h2>
                <p class="section-subtitle mb-0">{{ __('One draft invoice per child from their booked sessions (Edit child > Bookings), less funded hours. Nothing is sent until you press Send.') }}</p>
            </div>
        </div>
        <div class="row g-3">
            <form method="POST" action="{{ route('parent-fees.generate') }}" class="col-lg-5 d-flex flex-wrap align-items-end gap-2">
                @csrf
                <div>
                    <label class="form-label" for="generateMonth">{{ __('Month') }}</label>
                    <input id="generateMonth" type="month" name="month" class="form-control" value="{{ $generateMonth }}" required>
                </div>
                <button type="submit" class="btn btn-primary">{{ __('Make month\'s invoices') }}</button>
            </form>
            <form method="POST" action="{{ route('parent-fees.store') }}" class="col-lg-7 d-flex flex-wrap align-items-end gap-2">
                @csrf
                <div class="flex-grow-1">
                    <label class="form-label" for="singleChild">{{ __('Or one invoice for') }}</label>
                    <select id="singleChild" name="child_id" class="form-select" required>
                        <option value="">{{ __('Choose a child') }}</option>
                        @foreach ($children as $child)
                            <option value="{{ $child->id }}">{{ $child->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="form-label" for="singleFrom">{{ __('From') }}</label>
                    <input id="singleFrom" type="date" name="period_start" class="form-control" value="{{ today()->startOfMonth()->toDateString() }}" required>
                </div>
                <div>
                    <label class="form-label" for="singleTo">{{ __('To') }}</label>
                    <input id="singleTo" type="date" name="period_end" class="form-control" value="{{ today()->endOfMonth()->toDateString() }}" required>
                </div>
                <button type="submit" class="btn btn-outline-primary">{{ __('Make invoice') }}</button>
            </form>
        </div>
    </div>

    <div class="section-card">
        <div class="section-header">
            <div>
                <h2 class="section-title">{{ __('Invoices') }}</h2>
            </div>
            <form method="GET" class="nf-filter-actions d-flex flex-wrap gap-2">
                <input type="month" name="month" class="form-control form-control-sm" value="{{ $month }}" aria-label="{{ __('Month') }}">
                <select name="status" class="form-select form-select-sm" aria-label="{{ __('Status') }}">
                    <option value="">{{ __('All statuses') }}</option>
                    @foreach (['draft' => __('Draft'), 'sent' => __('Sent'), 'overdue' => __('Overdue'), 'paid' => __('Paid'), 'void' => __('Cancelled')] as $key => $label)
                        <option value="{{ $key }}" @selected($status === $key)>{{ $label }}</option>
                    @endforeach
                </select>
                <button class="btn btn-sm btn-outline-primary" type="submit">{{ __('Filter') }}</button>
                @if ($month || $status)
                    <a class="btn btn-sm btn-link" href="{{ route('parent-fees.index') }}">{{ __('Clear') }}</a>
                @endif
            </form>
        </div>

        @if ($invoices->isEmpty())
            <div class="placeholder-box">
                <p class="mb-1">{{ __('No invoices yet.') }}</p>
                <span class="text-muted small">{{ __('Choose a month above and press "Make month\'s invoices".') }}</span>
            </div>
        @else
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>{{ __('Invoice') }}</th>
                            <th>{{ __('Child') }}</th>
                            <th>{{ __('Period') }}</th>
                            <th>{{ __('Due') }}</th>
                            <th class="text-end">{{ __('Total') }}</th>
                            <th class="text-end">{{ __('To pay') }}</th>
                            <th>{{ __('Status') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($invoices as $invoice)
                            <tr>
                                <td><a class="fw-semibold" href="{{ route('parent-fees.show', $invoice) }}">{{ $invoice->number }}</a></td>
                                <td data-label="{{ __('Child') }}">{{ $invoice->child?->name }}</td>
                                <td data-label="{{ __('Period') }}">{{ $invoice->period_start->format('d/m/Y') }} – {{ $invoice->period_end->format('d/m/Y') }}</td>
                                <td data-label="{{ __('Due') }}">{{ $invoice->due_date->format('d/m/Y') }}</td>
                                <td class="text-end">{{ $money($invoice->total) }}</td>
                                <td class="text-end fw-semibold">{{ $invoice->status === 'void' ? '–' : $money($invoice->balance()) }}</td>
                                <td><span class="badge {{ $invoice->statusBadge() }}">{{ $invoice->displayStatus() === 'void' ? __('Cancelled') : __(ucfirst($invoice->displayStatus())) }}</span></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="mt-3">{{ $invoices->links() }}</div>
        @endif
    </div>
</div>
@endsection
