@extends('layouts.app')

@section('page_heading', 'SMS Demo')

@section('content')
@php
    $oldNumber = old('number', '');
    $supportedPrefixes = collect(config('services.telnyx.supported_country_prefixes', []))
        ->filter()
        ->values()
        ->all();
@endphp
<div class="container py-4">
    <div class="row justify-content-center">
        <div class="col-lg-7">
            <div class="mb-4">
                <h1 class="h3 mb-2">SMS Demo</h1>
                <p class="text-muted mb-0">Send a test SMS through the configured Telnyx messaging service.</p>
            </div>

            @if (session('success'))
                <div class="alert alert-success" role="alert">
                    {{ session('success') }}
                </div>
            @endif

            @if (session('error'))
                <div class="alert alert-danger" role="alert">
                    {{ session('error') }}
                </div>
            @endif

            @if ($errors->any())
                <div class="alert alert-danger" role="alert">
                    Please fix the highlighted fields and try again.
                </div>
            @endif

            <div class="card shadow-sm border-0">
                <div class="card-body p-4">
                    <form method="POST" action="{{ route('sms-demo.store') }}" data-sms-form
                        data-supported-prefixes='@json($supportedPrefixes)'>
                        @csrf

                        <div class="mb-3">
                            <label for="number" class="form-label">Phone number</label>
                            <input
                                id="number"
                                type="tel"
                                name="number"
                                data-sms-number
                                class="form-control @error('number') is-invalid @enderror"
                                value="{{ $oldNumber }}"
                                maxlength="50"
                                placeholder="e.g. +441234567890"
                                required
                            >
                            @error('number')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @else
                                <div class="invalid-feedback d-none" data-sms-feedback></div>
                            @enderror
                            <div class="form-text" data-sms-help>
                                Enter an SMS-capable mobile number in international format.
                            </div>
                        </div>

                        <div class="mb-4">
                            <label for="message" class="form-label">Message</label>
                            <textarea
                                id="message"
                                name="message"
                                class="form-control @error('message') is-invalid @enderror"
                                rows="5"
                                maxlength="1000"
                                placeholder="Write your SMS message here"
                                required
                            >{{ old('message', '') }}</textarea>
                            @error('message')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="d-flex justify-content-end">
                            <button type="submit" class="btn btn-primary" data-sms-submit
                                @disabled(trim((string) $oldNumber) === '')>Send SMS</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const form = document.querySelector('[data-sms-form]');
    if (!form) {
        return;
    }

    const numberInput = form.querySelector('[data-sms-number]');
    const submitButton = form.querySelector('[data-sms-submit]');
    const feedback = form.querySelector('[data-sms-feedback]');
    const help = form.querySelector('[data-sms-help]');
    let supportedPrefixes = [];

    try {
        supportedPrefixes = JSON.parse(form.getAttribute('data-supported-prefixes') || '[]');
    } catch (error) {
        supportedPrefixes = [];
    }

    const normalizeNumber = (value) => {
        let normalized = String(value || '').trim().replace(/[^\d+]/g, '');
        if (normalized.startsWith('00')) {
            normalized = `+${normalized.slice(2)}`;
        }

        return normalized;
    };

    const unavailableReason = () => {
        const normalized = normalizeNumber(numberInput?.value || '');
        if (!normalized) {
            return 'SMS is unavailable until a parent phone number is entered.';
        }

        if (!/^\+[1-9]\d{7,14}$/.test(normalized)) {
            return 'SMS is unavailable because the phone number must be in international format, for example +441234567890.';
        }

        if (supportedPrefixes.length && !supportedPrefixes.some((prefix) => normalized.startsWith(prefix))) {
            return 'SMS is unavailable because this country code is not supported by the SMS provider.';
        }

        return '';
    };

    const syncSmsAvailability = () => {
        const reason = unavailableReason();
        const hasTypedNumber = (numberInput?.value || '').trim() !== '';

        if (submitButton) {
            submitButton.disabled = reason !== '';
        }

        if (numberInput) {
            numberInput.classList.toggle('is-invalid', reason !== '' && hasTypedNumber);
        }

        if (feedback) {
            feedback.textContent = reason;
            feedback.classList.toggle('d-none', reason === '' || !hasTypedNumber);
        }

        if (help) {
            help.textContent = reason || 'SMS is available for this number.';
            help.classList.toggle('text-success', reason === '');
            help.classList.toggle('text-muted', reason !== '');
        }
    };

    numberInput?.addEventListener('input', syncSmsAvailability);
    syncSmsAvailability();
});
</script>
@endpush
