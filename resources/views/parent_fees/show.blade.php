@extends('layouts.app')

@section('page_heading', __('Invoice :number', ['number' => $invoice->number]))

@section('content')
@php($money = fn ($p) => \App\Models\Invoice::money((int) $p))
<div class="container">
    @include('parent_fees._nav')

    <div class="section-card mb-3">
        <div class="section-header align-items-start">
            <div>
                <h2 class="section-title d-flex flex-wrap align-items-center gap-2">
                    {{ __('Invoice :number', ['number' => $invoice->number]) }}
                    <span class="badge {{ $invoice->statusBadge() }}">{{ $invoice->displayStatus() === 'void' ? __('Cancelled') : __(ucfirst($invoice->displayStatus())) }}</span>
                </h2>
                <p class="section-subtitle mb-0">
                    {{ $invoice->child?->name }} · {{ $invoice->period_start->format('d/m/Y') }} – {{ $invoice->period_end->format('d/m/Y') }}
                    · {{ __('Due :date', ['date' => $invoice->due_date->format('d/m/Y')]) }}
                </p>
                <p class="small text-muted mb-0">
                    {{ __('Parent') }}: {{ $invoice->child?->parent_name ?: '–' }} · {{ $invoice->parentEmail() ?: __('no parent email') }}
                    @if ($invoice->sent_at) · {{ __('Sent :date', ['date' => $invoice->sent_at->format('d/m/Y')]) }} @endif
                    @if ($invoice->reminder_count) · {{ trans_choice(':count reminder sent|:count reminders sent', $invoice->reminder_count, ['count' => $invoice->reminder_count]) }} @endif
                </p>
            </div>
            <div class="d-flex flex-wrap gap-2">
                @if ($invoice->status === 'draft')
                    <form method="POST" action="{{ route('parent-fees.send', $invoice) }}">
                        @csrf
                        <button class="btn btn-primary btn-sm" type="submit">{{ $invoice->parentEmail() ? __('Send to parent') : __('Mark as sent') }}</button>
                    </form>
                @endif
                @if ($invoice->status === 'sent')
                    <form method="POST" action="{{ route('parent-fees.remind', $invoice) }}">
                        @csrf
                        <button class="btn btn-outline-primary btn-sm" type="submit" @disabled(!$invoice->parentEmail())>{{ __('Email reminder') }}</button>
                    </form>
                    @if ($invoice->square_order_id)
                        <form method="POST" action="{{ route('parent-fees.sync', $invoice) }}">
                            @csrf
                            <button class="btn btn-outline-secondary btn-sm" type="submit">{{ __('Check card payment') }}</button>
                        </form>
                    @endif
                @endif
                <a class="btn btn-outline-secondary btn-sm" href="{{ route('parent-fees.print', $invoice) }}" target="_blank" rel="noopener">{{ __('Print / PDF') }}</a>
                @if ($invoice->status === 'draft')
                    <form method="POST" action="{{ route('parent-fees.destroy', $invoice) }}" data-confirm="{{ __('Delete this draft invoice?') }}" onsubmit="return confirm(this.dataset.confirm)">
                        @csrf @method('DELETE')
                        <button class="btn btn-outline-danger btn-sm" type="submit">{{ __('Delete draft') }}</button>
                    </form>
                @elseif ($invoice->status !== 'void' && $invoice->amount_paid === 0)
                    <form method="POST" action="{{ route('parent-fees.void', $invoice) }}" data-confirm="{{ __('Cancel this invoice? The parent link will stop working.') }}" onsubmit="return confirm(this.dataset.confirm)">
                        @csrf
                        <button class="btn btn-outline-danger btn-sm" type="submit">{{ __('Cancel invoice') }}</button>
                    </form>
                @endif
            </div>
        </div>

        @if (!in_array($invoice->status, ['draft', 'void'], true))
            <div class="input-group input-group-sm mb-3">
                <span class="input-group-text">{{ __('Parent link') }}</span>
                <input type="text" class="form-control" value="{{ $invoice->publicUrl() }}" readonly onclick="this.select()" aria-label="{{ __('Parent link') }}">
            </div>
        @endif

        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>{{ __('Description') }}</th>
                        <th class="text-end">{{ __('Qty') }}</th>
                        <th class="text-end">{{ __('Price') }}</th>
                        <th class="text-end">{{ __('Amount') }}</th>
                        @if ($invoice->isEditable())<th></th>@endif
                    </tr>
                </thead>
                <tbody>
                    @forelse ($invoice->lines as $line)
                        <tr>
                            <td>{{ $line->description }}</td>
                            <td class="text-end">{{ rtrim(rtrim(number_format($line->quantity, 2), '0'), '.') }}</td>
                            <td class="text-end">{{ $money($line->unit_amount) }}</td>
                            <td class="text-end {{ $line->amount < 0 ? 'text-success' : '' }}">{{ $money($line->amount) }}</td>
                            @if ($invoice->isEditable())
                                <td class="text-end">
                                    <form method="POST" action="{{ route('parent-fees.lines.destroy', [$invoice, $line]) }}">
                                        @csrf @method('DELETE')
                                        <button class="btn btn-sm btn-link text-danger p-0" type="submit" aria-label="{{ __('Remove line') }}" title="{{ __('Remove line') }}"><i class="fa-solid fa-xmark"></i></button>
                                    </form>
                                </td>
                            @endif
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-muted">{{ __('No lines yet. Add sessions or extras below.') }}</td></tr>
                    @endforelse
                </tbody>
                <tfoot>
                    <tr><th colspan="3" class="text-end">{{ __('Fees') }}</th><th class="text-end">{{ $money($invoice->subtotal) }}</th>@if ($invoice->isEditable())<th></th>@endif</tr>
                    @if ($invoice->funding)
                        <tr><th colspan="3" class="text-end">{{ __('Funding and discounts') }}</th><th class="text-end text-success">-{{ $money($invoice->funding) }}</th>@if ($invoice->isEditable())<th></th>@endif</tr>
                    @endif
                    <tr><th colspan="3" class="text-end">{{ __('Total') }}</th><th class="text-end">{{ $money($invoice->total) }}</th>@if ($invoice->isEditable())<th></th>@endif</tr>
                    @if ($invoice->amount_paid)
                        <tr><th colspan="3" class="text-end">{{ __('Paid') }}</th><th class="text-end">{{ $money($invoice->amount_paid) }}</th>@if ($invoice->isEditable())<th></th>@endif</tr>
                    @endif
                    <tr><th colspan="3" class="text-end">{{ __('To pay') }}</th><th class="text-end fs-5">{{ $money($invoice->balance()) }}</th>@if ($invoice->isEditable())<th></th>@endif</tr>
                </tfoot>
            </table>
        </div>
    </div>

    <div class="row g-3">
        @if ($invoice->isEditable())
            <div class="col-lg-6">
                <div class="section-card h-100">
                    <h3 class="section-title h6">{{ __('Add a line') }}</h3>
                    <form method="POST" action="{{ route('parent-fees.lines.store', $invoice) }}" class="row g-2">
                        @csrf
                        <div class="col-sm-4">
                            <label class="form-label" for="lineKind">{{ __('Type') }}</label>
                            <select id="lineKind" name="kind" class="form-select">
                                <option value="extra">{{ __('Extra (meals, nappies, late pick-up)') }}</option>
                                <option value="session">{{ __('Session') }}</option>
                                <option value="discount">{{ __('Discount (taken off)') }}</option>
                                <option value="funding">{{ __('Funding (taken off)') }}</option>
                            </select>
                        </div>
                        <div class="col-sm-8">
                            <label class="form-label" for="lineDescription">{{ __('Description') }}</label>
                            <input id="lineDescription" name="description" class="form-control" required maxlength="255" placeholder="{{ __('e.g. Late pick-up 12/11') }}">
                        </div>
                        <div class="col-6 col-sm-4">
                            <label class="form-label" for="lineQty">{{ __('Quantity') }}</label>
                            <input id="lineQty" name="quantity" type="number" step="0.25" min="0.25" value="1" class="form-control" required>
                        </div>
                        <div class="col-6 col-sm-4">
                            <label class="form-label" for="linePrice">{{ __('Price each (£)') }}</label>
                            <input id="linePrice" name="unit_price" type="number" step="0.01" min="0" class="form-control" required>
                        </div>
                        <div class="col-sm-4 d-flex align-items-end">
                            <button class="btn btn-outline-primary w-100" type="submit">{{ __('Add line') }}</button>
                        </div>
                    </form>
                </div>
            </div>
            <div class="col-lg-6">
                <div class="section-card h-100">
                    <h3 class="section-title h6">{{ __('Due date and note') }}</h3>
                    <form method="POST" action="{{ route('parent-fees.update', $invoice) }}" class="row g-2">
                        @csrf @method('PUT')
                        <div class="col-sm-5">
                            <label class="form-label" for="dueDate">{{ __('Due date') }}</label>
                            <input id="dueDate" type="date" name="due_date" class="form-control" value="{{ $invoice->due_date->toDateString() }}" required>
                        </div>
                        <div class="col-12">
                            <label class="form-label" for="invoiceNotes">{{ __('Note for the parent') }}</label>
                            <textarea id="invoiceNotes" name="notes" rows="2" class="form-control" maxlength="2000">{{ $invoice->notes }}</textarea>
                        </div>
                        <div class="col-12"><button class="btn btn-outline-primary" type="submit">{{ __('Save') }}</button></div>
                    </form>
                </div>
            </div>
        @endif

        @if ($fees->directDebitReady() && !in_array($invoice->status, ['draft', 'void'], true))
            @php($mandate = $invoice->child?->activeMandate())
            <div class="col-12">
                <div class="section-card d-flex flex-wrap align-items-center gap-2">
                    <div class="flex-grow-1">
                        <div class="fw-semibold">{{ __('Direct Debit (GoCardless)') }}</div>
                        <div class="small text-muted">
                            @if ($invoice->dd_status)
                                {{ __('Collection: :status', ['status' => str_replace('_', ' ', $invoice->dd_status)]) }}
                            @elseif ($mandate)
                                {{ __('The parents have a Direct Debit (:status).', ['status' => strtolower(__($mandate->statusLabel()))]) }}
                            @else
                                {{ __('No Direct Debit yet. Parents set it up from their invoice link or the family area.') }}
                            @endif
                        </div>
                    </div>
                    @if ($mandate && $invoice->balance() > 0 && (!$invoice->dd_status || in_array($invoice->dd_status, ['failed', 'cancelled', 'charged_back'], true)))
                        <form method="POST" action="{{ route('parent-fees.direct-debit.collect', $invoice) }}">
                            @csrf
                            <button class="btn btn-primary btn-sm" type="submit">{{ __('Collect by Direct Debit') }}</button>
                        </form>
                    @endif
                    <form method="POST" action="{{ route('parent-fees.direct-debit.sync', $invoice) }}">
                        @csrf
                        <button class="btn btn-outline-secondary btn-sm" type="submit">{{ __('Check Direct Debit') }}</button>
                    </form>
                </div>
            </div>
        @endif

        @if (!in_array($invoice->status, ['draft', 'void'], true))
            <div class="col-lg-6">
                <div class="section-card h-100">
                    <h3 class="section-title h6">{{ __('Payments') }}</h3>
                    @forelse ($invoice->payments as $payment)
                        <div class="d-flex align-items-center gap-2 border-bottom py-2">
                            <div>
                                <div class="fw-semibold">{{ $money($payment->amount) }} · {{ $payment->methodLabel() }}</div>
                                <div class="small text-muted">{{ $payment->paid_at->format('d/m/Y') }}@if ($payment->reference) · {{ $payment->reference }}@endif</div>
                            </div>
                            <form method="POST" action="{{ route('parent-fees.payments.destroy', [$invoice, $payment]) }}" class="ms-auto" data-confirm="{{ __('Remove this payment?') }}" onsubmit="return confirm(this.dataset.confirm)">
                                @csrf @method('DELETE')
                                <button class="btn btn-sm btn-link text-danger" type="submit">{{ __('Remove') }}</button>
                            </form>
                        </div>
                    @empty
                        <p class="text-muted small mb-0">{{ __('No payments yet.') }}</p>
                    @endforelse
                </div>
            </div>
            @if ($invoice->balance() > 0)
                <div class="col-lg-6">
                    <div class="section-card h-100">
                        <h3 class="section-title h6">{{ __('Record a payment') }}</h3>
                        <form method="POST" action="{{ route('parent-fees.payments.store', $invoice) }}" class="row g-2">
                            @csrf
                            <div class="col-6">
                                <label class="form-label" for="payAmount">{{ __('Amount (£)') }}</label>
                                <input id="payAmount" name="amount" type="number" step="0.01" min="0.01" class="form-control" value="{{ number_format($invoice->balance() / 100, 2, '.', '') }}" required>
                            </div>
                            <div class="col-6">
                                <label class="form-label" for="payDate">{{ __('Date paid') }}</label>
                                <input id="payDate" name="paid_at" type="date" class="form-control" value="{{ today()->toDateString() }}" max="{{ today()->toDateString() }}" required>
                            </div>
                            <div class="col-sm-6">
                                <label class="form-label" for="payMethod">{{ __('How') }}</label>
                                <select id="payMethod" name="method" class="form-select">
                                    @foreach (\App\Models\Invoice::METHODS as $key => $label)
                                        <option value="{{ $key }}" @selected($key === 'bank_transfer')>{{ __($label) }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-sm-6">
                                <label class="form-label" for="payRef">{{ __('Reference') }}</label>
                                <input id="payRef" name="reference" class="form-control" maxlength="255">
                            </div>
                            <div class="col-12"><button class="btn btn-primary" type="submit">{{ __('Record payment') }}</button></div>
                        </form>
                    </div>
                </div>
            @endif
        @endif
    </div>
</div>
@endsection
