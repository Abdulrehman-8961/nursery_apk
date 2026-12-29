@extends('layouts.app')

@section('page_heading', __('Fee settings'))

@section('content')
@php($pounds = fn ($p) => $p === null ? '' : number_format(((int) $p) / 100, 2, '.', ''))
<div class="container">
    @include('parent_fees._nav')

    <form method="POST" action="{{ route('parent-fees.settings.update') }}">
        @csrf @method('PUT')

        <div class="section-card mb-3">
            <div class="section-header">
                <div>
                    <h2 class="section-title">{{ __('Session prices') }}</h2>
                    <p class="section-subtitle mb-0">{{ __('Invoices charge each child for the sessions booked in Edit child > Bookings. Hours are used for funded hours.') }}</p>
                </div>
            </div>
            <div class="row g-3">
                @foreach (\App\Models\FeeSetting::SESSIONS as $key => $label)
                    <div class="col-md-4">
                        <div class="border rounded-3 p-3 h-100">
                            <div class="fw-semibold mb-2">{{ __($label) }}</div>
                            <label class="form-label" for="{{ $key }}_price">{{ __('Price per session (£)') }}</label>
                            <input id="{{ $key }}_price" name="{{ $key }}_price" type="number" step="0.01" min="0" class="form-control mb-2"
                                value="{{ old($key . '_price', $pounds($fees->{$key . '_price'} ?? 0)) }}">
                            <label class="form-label" for="{{ $key }}_hours">{{ __('Hours') }}</label>
                            <input id="{{ $key }}_hours" name="{{ $key }}_hours" type="number" step="0.25" min="0.5" max="24" class="form-control" required
                                value="{{ old($key . '_hours', $fees->{$key . '_hours'} ?? ($key === 'full_day' ? 10 : 5)) }}">
                        </div>
                    </div>
                @endforeach
            </div>
        </div>

        <div class="section-card mb-3">
            <div class="section-header">
                <div>
                    <h2 class="section-title">{{ __('Funding and invoices') }}</h2>
                    <p class="section-subtitle mb-0">{{ __('Set each child\'s funded hours per week in Edit child > About the child, next to the funding code.') }}</p>
                </div>
            </div>
            <div class="row g-3">
                <div class="col-md-4">
                    <label class="form-label" for="funded_hour_value">{{ __('Each funded hour takes off (£)') }}</label>
                    <input id="funded_hour_value" name="funded_hour_value" type="number" step="0.01" min="0" class="form-control"
                        value="{{ old('funded_hour_value', $pounds($fees->funded_hour_value)) }}" placeholder="{{ __('Blank: full day price ÷ hours') }}">
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label" for="due_days">{{ __('Due after (days)') }}</label>
                    <input id="due_days" name="due_days" type="number" min="0" max="90" class="form-control" required value="{{ old('due_days', $fees->due_days ?? 14) }}">
                </div>
                <div class="col-6 col-md-3">
                    <label class="form-label" for="reminder_every_days">{{ __('Overdue reminder every (days)') }}</label>
                    <input id="reminder_every_days" name="reminder_every_days" type="number" min="1" max="60" class="form-control" required value="{{ old('reminder_every_days', $fees->reminder_every_days ?? 7) }}">
                </div>
                <div class="col-md-3">
                    <label class="form-label" for="invoice_prefix">{{ __('Invoice number starts with') }}</label>
                    <input id="invoice_prefix" name="invoice_prefix" class="form-control" maxlength="12" required value="{{ old('invoice_prefix', $fees->invoice_prefix ?? 'INV') }}">
                </div>
                <div class="col-12">
                    <label class="form-label" for="payment_instructions">{{ __('How to pay (shown on every invoice)') }}</label>
                    <textarea id="payment_instructions" name="payment_instructions" rows="3" class="form-control" maxlength="2000"
                        placeholder="{{ __('e.g. Bank transfer to: Sort code 00-00-00, Account 00000000, reference: child\'s name') }}">{{ old('payment_instructions', $fees->payment_instructions) }}</textarea>
                </div>
            </div>
        </div>

        <div class="section-card mb-3">
            <div class="section-header">
                <div>
                    <h2 class="section-title d-flex align-items-center gap-2">
                        {{ __('Card payments (Square)') }}
                        <span class="badge {{ $fees->squareReady() ? 'bg-success' : 'bg-secondary' }}">{{ $fees->squareReady() ? __('On') : __('Off') }}</span>
                    </h2>
                    <p class="section-subtitle mb-0">{{ __('Use your nursery\'s own Square account, so parents\' payments go straight to you. In Square Developer, open your application and copy the production access token and location ID.') }}</p>
                </div>
            </div>
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label" for="square_access_token">{{ __('Access token') }}</label>
                    <input id="square_access_token" name="square_access_token" type="password" class="form-control" autocomplete="off"
                        placeholder="{{ $fees->square_access_token ? __('Saved. Leave blank to keep it.') : '' }}">
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="square_location_id">{{ __('Location ID') }}</label>
                    <input id="square_location_id" name="square_location_id" class="form-control" value="{{ old('square_location_id', $fees->square_location_id) }}">
                </div>
                <div class="col-md-2">
                    <label class="form-label" for="square_environment">{{ __('Mode') }}</label>
                    <select id="square_environment" name="square_environment" class="form-select">
                        <option value="production" @selected(($fees->square_environment ?? 'production') === 'production')>{{ __('Live') }}</option>
                        <option value="sandbox" @selected($fees->square_environment === 'sandbox')>{{ __('Test') }}</option>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="square_webhook_signature_key">{{ __('Webhook signature key') }}</label>
                    <input id="square_webhook_signature_key" name="square_webhook_signature_key" type="password" class="form-control" autocomplete="off"
                        placeholder="{{ $fees->square_webhook_signature_key ? __('Saved. Leave blank to keep it.') : '' }}">
                    <div class="field-hint">{{ __('Optional but recommended: in Square, add a webhook for "payment.updated" to this address, so payments show here straight away.') }}</div>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="webhookUrl">{{ __('Webhook address') }}</label>
                    <input id="webhookUrl" class="form-control" value="{{ $webhookUrl }}" readonly onclick="this.select()">
                </div>
                @if ($fees->squareReady())
                    <div class="col-12">
                        <label class="form-check">
                            <input class="form-check-input" type="checkbox" name="remove_square" value="1">
                            <span class="form-check-label">{{ __('Turn off card payments and remove the saved Square keys') }}</span>
                        </label>
                    </div>
                @endif
            </div>
        </div>

        <div class="section-card mb-3">
            <div class="section-header">
                <div>
                    <h2 class="section-title d-flex align-items-center gap-2">
                        {{ __('Direct Debit (GoCardless)') }}
                        <span class="badge {{ $fees->directDebitReady() ? 'bg-success' : 'bg-secondary' }}">{{ $fees->directDebitReady() ? __('On') : __('Off') }}</span>
                    </h2>
                    <p class="section-subtitle mb-0">{{ __('Use your nursery’s own GoCardless account. Parents set up a Direct Debit once (bank details go to GoCardless, not to NurseryFlow); invoices are then collected from it. In GoCardless, go to Developers > Create > Access token (read-write).') }}</p>
                </div>
            </div>
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label" for="gocardless_access_token">{{ __('Access token') }}</label>
                    <input id="gocardless_access_token" name="gocardless_access_token" type="password" class="form-control" autocomplete="off"
                        placeholder="{{ $fees->gocardless_access_token ? __('Saved. Leave blank to keep it.') : '' }}">
                </div>
                <div class="col-md-2">
                    <label class="form-label" for="gocardless_environment">{{ __('Mode') }}</label>
                    <select id="gocardless_environment" name="gocardless_environment" class="form-select">
                        <option value="live" @selected(($fees->gocardless_environment ?? 'live') === 'live')>{{ __('Live') }}</option>
                        <option value="sandbox" @selected($fees->gocardless_environment === 'sandbox')>{{ __('Test') }}</option>
                    </select>
                </div>
                <div class="col-md-4 d-flex align-items-end">
                    <input type="hidden" name="dd_auto_collect" value="0">
                    <label class="form-check mb-2">
                        <input class="form-check-input" type="checkbox" name="dd_auto_collect" value="1" @checked($fees->dd_auto_collect ?? true)>
                        <span class="form-check-label">{{ __('Collect sent invoices automatically') }}</span>
                    </label>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="gocardless_webhook_secret">{{ __('Webhook secret') }}</label>
                    <input id="gocardless_webhook_secret" name="gocardless_webhook_secret" type="password" class="form-control" autocomplete="off"
                        placeholder="{{ $fees->gocardless_webhook_secret ? __('Saved. Leave blank to keep it.') : '' }}">
                    <div class="field-hint">{{ __('In GoCardless, add a webhook endpoint with this address, so payments show here when they arrive.') }}</div>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="gcWebhookUrl">{{ __('Webhook address') }}</label>
                    <input id="gcWebhookUrl" class="form-control" value="{{ $gocardlessWebhookUrl }}" readonly onclick="this.select()">
                </div>
                @if ($fees->directDebitReady())
                    <div class="col-12">
                        <label class="form-check">
                            <input class="form-check-input" type="checkbox" name="remove_gocardless" value="1">
                            <span class="form-check-label">{{ __('Turn off Direct Debit and remove the saved GoCardless keys') }}</span>
                        </label>
                    </div>
                @endif
            </div>
        </div>

        <button class="btn btn-primary" type="submit">{{ __('Save fee settings') }}</button>
    </form>
</div>
@endsection
