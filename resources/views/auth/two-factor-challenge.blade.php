@extends('layouts.auth')

{{-- Section 8: two-step login, the code step after a correct password. --}}
@section('title', config('app.name', 'NurseryOS') . ' | Two-step login')
@section('page_title', 'Two-step login')
@section('page_subtitle', 'Open your authenticator app and enter the 6-digit code for NurseryFlow.')
@section('auth_body_class', '')

@section('content')
    @php
        $useRecovery = $errors->has('recovery_code') || old('recovery_code');
    @endphp

    <form method="POST" action="{{ route('two-factor.challenge.store') }}" class="auth-form {{ $useRecovery ? 'd-none' : '' }}" data-two-factor-form="code">
        @csrf
        <div class="mb-3">
            <label for="code" class="form-label">{{ __('Code from your app') }}</label>
            <input id="code" type="text" name="code" inputmode="numeric" pattern="[0-9 ]*" maxlength="7" autocomplete="one-time-code"
                class="form-control form-control-lg @error('code') is-invalid @enderror" {{ $useRecovery ? '' : 'autofocus' }} required>
            @error('code')
                <span class="invalid-feedback" role="alert"><strong>{{ $message }}</strong></span>
            @enderror
        </div>
        <button type="submit" class="btn btn-primary btn-lg w-100">{{ __('Continue') }}</button>
        <div class="auth-footer mt-3">
            <button type="button" class="btn btn-link p-0 auth-link" data-two-factor-switch="recovery">{{ __('Lost your phone? Use a backup code') }}</button>
        </div>
    </form>

    <form method="POST" action="{{ route('two-factor.challenge.store') }}" class="auth-form {{ $useRecovery ? '' : 'd-none' }}" data-two-factor-form="recovery">
        @csrf
        <div class="mb-3">
            <label for="recovery_code" class="form-label">{{ __('Backup code') }}</label>
            <input id="recovery_code" type="text" name="recovery_code" maxlength="20" autocomplete="off" autocapitalize="characters"
                placeholder="XXXXX-XXXXX" class="form-control form-control-lg @error('recovery_code') is-invalid @enderror" {{ $useRecovery ? 'autofocus' : '' }}>
            @error('recovery_code')
                <span class="invalid-feedback" role="alert"><strong>{{ $message }}</strong></span>
            @enderror
            <div class="field-hint mt-1">{{ __('Each backup code works once.') }}</div>
        </div>
        <button type="submit" class="btn btn-primary btn-lg w-100">{{ __('Continue') }}</button>
        <div class="auth-footer mt-3">
            <button type="button" class="btn btn-link p-0 auth-link" data-two-factor-switch="code">{{ __('Use the code from your app') }}</button>
        </div>
    </form>

    <div class="auth-footer mt-3">
        <a class="auth-link" href="{{ route('login') }}">{{ __('Back to sign in') }}</a>
    </div>

    <script>
        document.querySelectorAll('[data-two-factor-switch]').forEach((button) => {
            button.addEventListener('click', () => {
                const show = button.dataset.twoFactorSwitch;
                document.querySelectorAll('[data-two-factor-form]').forEach((form) => {
                    const visible = form.dataset.twoFactorForm === show;
                    form.classList.toggle('d-none', !visible);
                    const input = form.querySelector('input:not([type="hidden"])');
                    if (input) input.required = visible;
                    if (visible) input?.focus();
                });
            });
        });
    </script>
@endsection
