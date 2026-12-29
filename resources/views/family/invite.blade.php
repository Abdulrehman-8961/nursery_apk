@extends('layouts.auth')

@php
    $nursery = $invitation->nursery;
    $nurseryName = $nursery?->name ?: config('app.name');
    $nurseryLogo = !empty($nursery?->logo_path) ? \App\Support\Uploads::url($nursery->logo_path) : null;
    $nurseryInitial = mb_strtoupper(mb_substr(trim($nurseryName) ?: 'N', 0, 1));
    $childName = $invitation->child?->name ?: __('your child');
    $signInUrl = route('login');
    $signedIn = $signedInParent || $signedInOther;
    $homeLabel = $signedInParent ? __('Go to the family area') : __('Back to the dashboard');

    // Which version of the page to show.
    $state = match (true) {
        (bool) $invitation->accepted_at => 'used',
        !$invitation->isUsable() => 'expired',
        $signedInOther => 'staff',
        (bool) $signedInParent => 'parent',
        default => 'form',
    };
    [$heading, $intro] = match ($state) {
        'used' => [__('This invitation has already been used'), $signedInParent
            ? __('You can see the children linked to your account in the family area.')
            : __('If you created your account with it, sign in to see :name\'s day.', ['name' => $childName])],
        'expired' => [__('This invitation has expired'), __('Ask :nursery to send you a new one. It only takes them a moment.', ['nursery' => $nurseryName])],
        'staff' => [__('You\'re signed in as nursery staff'), __('This invitation is for a parent. Sign out to continue, and we\'ll bring you straight back here.')],
        'parent' => [__('Add :name to your account', ['name' => $childName]), __(':nursery has invited you to follow their day.', ['nursery' => $nurseryName])],
        default => [__('Create your parent account'), __(':nursery has invited you to follow :name\'s day.', ['nursery' => $nurseryName, 'name' => $childName])],
    };
@endphp

@section('title', $heading . ' | ' . $nurseryName)
@section('page_title', $heading)
@section('page_subtitle', $intro)
@section('auth_body_class', 'invite-body')

@push('head')
    <meta name="robots" content="noindex">
    <link rel="stylesheet" href="{{ asset('public/vendor/fontawesome/css/all.min.css') }}">
    <link rel="stylesheet" href="{{ asset('public/css/family-invite.css') }}?v={{ @filemtime(public_path('css/family-invite.css')) }}">
@endpush

@section('auth_brand')
    <div class="auth-brand">
        <div class="auth-mark invite-mark" aria-hidden="true">
            @if ($nurseryLogo)<img src="{{ $nurseryLogo }}" alt="" onerror="this.replaceWith(this.dataset.initial)" data-initial="{{ $nurseryInitial }}">@else{{ $nurseryInitial }}@endif
        </div>
        <div class="auth-brand-text">
            <strong>{{ $nurseryName }}</strong>
            <span>{{ __('Family area') }}</span>
        </div>
    </div>
@endsection

@section('content')
    {{-- The used and expired versions already say what is wrong in the heading. --}}
    @if ($errors->has('invite') && !in_array($state, ['used', 'expired'], true))
        <div class="invite-notice invite-notice-danger" role="alert">
            <i class="fa-solid fa-circle-exclamation" aria-hidden="true"></i>
            <span>{{ $errors->first('invite') }} @if ($state === 'form')<a href="{{ $signInUrl }}">{{ __('Sign in to add :name', ['name' => $childName]) }}</a>@endif</span>
        </div>
    @endif

    @if ($state === 'form')
        <form method="POST" action="{{ route('family.invite.accept', $invitation->token) }}" class="auth-form" id="inviteForm">
            @csrf
            <div class="mb-3">
                <label class="form-label" for="invEmail">{{ __('Email address') }}</label>
                <div class="invite-field">
                    <input id="invEmail" type="email" class="form-control form-control-lg" value="{{ $invitation->email }}" readonly autocomplete="username" aria-describedby="invEmailHelp">
                    <i class="fa-solid fa-lock invite-field-icon" aria-hidden="true"></i>
                </div>
                <div class="form-text" id="invEmailHelp">{{ __('You\'ll sign in with this email, here and in the app.') }}</div>
            </div>
            <div class="mb-3">
                <label class="form-label" for="invName">{{ __('Your name') }}</label>
                <input id="invName" name="name" class="form-control form-control-lg @error('name') is-invalid @enderror" value="{{ old('name', $invitation->child?->parent_name) }}" required maxlength="120" autocomplete="name" @error('name') aria-describedby="invNameError" @enderror>
                @error('name')<div class="invalid-feedback d-block" id="invNameError">{{ $message }}</div>@enderror
            </div>
            <div class="mb-3">
                <label class="form-label" for="invPassword">{{ __('Password') }}</label>
                <div class="invite-field">
                    <input id="invPassword" type="password" name="password" class="form-control form-control-lg @error('password') is-invalid @enderror" required minlength="8" autocomplete="new-password" aria-describedby="invPasswordHelp">
                    <button type="button" class="invite-toggle" data-toggle-password="invPassword" aria-pressed="false" aria-label="{{ __('Show password') }}"><i class="fa-regular fa-eye" aria-hidden="true"></i></button>
                </div>
                <div class="{{ $errors->has('password') ? 'invalid-feedback d-block' : 'form-text' }}" id="invPasswordHelp">{{ $errors->first('password') ?: __('Use at least 8 characters.') }}</div>
            </div>
            <div class="mb-4">
                <label class="form-label" for="invConfirm">{{ __('Confirm password') }}</label>
                <div class="invite-field">
                    <input id="invConfirm" type="password" name="password_confirmation" class="form-control form-control-lg @error('password_confirmation') is-invalid @enderror" required minlength="8" autocomplete="new-password" aria-describedby="invConfirmError">
                    <button type="button" class="invite-toggle" data-toggle-password="invConfirm" aria-pressed="false" aria-label="{{ __('Show password') }}"><i class="fa-regular fa-eye" aria-hidden="true"></i></button>
                </div>
                <div class="invalid-feedback d-block" id="invConfirmError" aria-live="polite" data-mismatch="{{ __('The passwords don\'t match.') }}">{{ $errors->first('password_confirmation') }}</div>
            </div>
            <button class="btn btn-primary btn-lg w-100" type="submit">{{ __('Create my account') }}</button>
            <div class="auth-footer mt-3">{{ __('Already have an account?') }} <a href="{{ $signInUrl }}">{{ __('Sign in to add :name', ['name' => $childName]) }}</a></div>
        </form>
    @elseif ($state === 'parent')
        <div class="auth-form">
            <div class="invite-account">
                <span class="invite-account-avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr(trim((string) $signedInParent->name) ?: 'P', 0, 1)) }}</span>
                <span class="invite-account-text"><strong>{{ $signedInParent->name }}</strong><span>{{ $signedInParent->email }}</span></span>
            </div>
            <form method="POST" action="{{ route('family.invite.accept', $invitation->token) }}">
                @csrf
                <button class="btn btn-primary btn-lg w-100" type="submit">{{ __('Add :name', ['name' => $childName]) }}</button>
            </form>
            <form method="POST" action="{{ route('family.invite.sign-out', $invitation->token) }}" class="auth-footer mt-3">
                @csrf
                {{ __('Not your account?') }} <button class="invite-link" type="submit">{{ __('Sign out') }}</button>
            </form>
        </div>
    @elseif ($state === 'staff')
        <form method="POST" action="{{ route('family.invite.sign-out', $invitation->token) }}" class="auth-form">
            @csrf
            <button class="btn btn-primary btn-lg w-100" type="submit">{{ __('Sign out and continue') }}</button>
            <div class="auth-footer mt-3"><a href="{{ url('/home') }}">{{ $homeLabel }}</a></div>
        </form>
    @else
        <div class="auth-form">
            @if ($nursery?->phone)
                <a class="invite-account invite-contact" href="tel:{{ preg_replace('/[^0-9+]/', '', $nursery->phone) }}">
                    <span class="invite-account-avatar" aria-hidden="true"><i class="fa-solid fa-phone"></i></span>
                    <span class="invite-account-text"><strong>{{ __('Call :nursery', ['nursery' => $nurseryName]) }}</strong><span>{{ $nursery->phone }}</span></span>
                </a>
            @endif
            @if ($signedIn)
                <a class="btn btn-primary btn-lg w-100" href="{{ url('/home') }}">{{ $homeLabel }}</a>
            @elseif ($state === 'used')
                <a class="btn btn-primary btn-lg w-100" href="{{ $signInUrl }}">{{ __('Sign in') }}</a>
                <div class="auth-footer mt-3">{{ __('Not you? Ask the nursery to send a new invitation.') }}</div>
            @else
                <div class="auth-footer text-start">{{ __('Already have an account?') }} <a href="{{ $signInUrl }}">{{ __('Sign in') }}</a></div>
            @endif
        </div>
    @endif

    @if ($state === 'form')
        <script>
            (function () {
                document.querySelectorAll('[data-toggle-password]').forEach(function (button) {
                    button.addEventListener('click', function () {
                        var input = document.getElementById(button.dataset.togglePassword);
                        var show = input.type === 'password';
                        input.type = show ? 'text' : 'password';
                        button.setAttribute('aria-pressed', show ? 'true' : 'false');
                        button.firstElementChild.className = show ? 'fa-regular fa-eye-slash' : 'fa-regular fa-eye';
                    });
                });
                var password = document.getElementById('invPassword');
                var confirm = document.getElementById('invConfirm');
                var error = document.getElementById('invConfirmError');
                function check() {
                    var mismatch = confirm.value !== '' && confirm.value !== password.value;
                    confirm.classList.toggle('is-invalid', mismatch);
                    error.textContent = mismatch ? error.dataset.mismatch : '';
                    return !mismatch;
                }
                confirm.addEventListener('blur', function () { if (confirm.value) check(); });
                [password, confirm].forEach(function (input) {
                    input.addEventListener('input', function () { if (confirm.classList.contains('is-invalid')) check(); });
                });
                document.getElementById('inviteForm').addEventListener('submit', function (event) {
                    if (!check()) { event.preventDefault(); confirm.focus(); }
                });
            })();
        </script>
    @endif
@endsection

@section('auth_right_panel')
    <aside class="invite-panel">
        <img class="invite-panel-art" src="{{ asset('public/icons/behave/kids-playing.svg') }}" alt="">
        <h2>{{ __('What you\'ll see in the family area') }}</h2>
        <ul class="invite-list">
            @foreach ([
                ['fa-regular fa-sun', __('Their day'), __('Meals, sleep, nappies and activities')],
                ['fa-regular fa-images', __('Photos'), __('Moments shared by the nursery')],
                ['fa-regular fa-comment-dots', __('Messages'), __('Write to the nursery directly')],
                ['fa-regular fa-file-lines', __('Permissions and invoices'), __('Everything to approve or pay, in one place')],
            ] as [$icon, $label, $text])
                <li><i class="{{ $icon }}" aria-hidden="true"></i><span><strong>{{ $label }}</strong><span>{{ $text }}</span></span></li>
            @endforeach
        </ul>
    </aside>
@endsection
