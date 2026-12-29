@extends('layouts.auth')

@section('title', config('app.name', 'NurseryOS') . ' | Register')
@section('page_title', 'Create your nursery')
@section('page_subtitle', 'Start with a secure admin account for your nursery.')

@section('content')
    @php
        $pendingPaymentLinkToken = old('payment_link_token', $paymentLink->token ?? '');
    @endphp

    <form method="POST" action="{{ route('register') }}" class="auth-form">
        @csrf

        @if (!empty($paymentLink))
            @php
                $paymentAmount = number_format(((int) $paymentLink->payment_amount) / 100, 2);
                $paymentCurrency = strtoupper($paymentLink->resolvedCurrency());
            @endphp
            <div class="alert alert-info">
                <div class="fw-semibold mb-1">Payment link detected</div>
                <div class="small mb-1">After registration and nursery setup, subscription payment will be enabled automatically.</div>
                <div class="small">Amount: {{ $paymentAmount }} GBP | Valid till: {{ optional($paymentLink->valid_until)->format('d/m/Y') }}</div>
            </div>
        @endif

        @if ($errors->has('payment_link_token'))
            <div class="alert alert-danger">
                {{ $errors->first('payment_link_token') }}
            </div>
        @endif

        @if ($pendingPaymentLinkToken !== '')
            <input type="hidden" name="payment_link_token" value="{{ $pendingPaymentLinkToken }}">
        @endif

        <div class="mb-3">
            <label for="name" class="form-label">{{ __('Full name') }}</label>
            <input id="name" type="text" class="form-control form-control-lg @error('name') is-invalid @enderror" name="name" value="{{ old('name') }}" required autocomplete="name" autofocus>
            @error('name')
                <span class="invalid-feedback" role="alert">
                    <strong>{{ $message }}</strong>
                </span>
            @enderror
        </div>

        <div class="mb-3">
            <label for="email" class="form-label">{{ __('Email address') }}</label>
            <input id="email" type="email" class="form-control form-control-lg @error('email') is-invalid @enderror" name="email" value="{{ old('email') }}" required autocomplete="email">
            @error('email')
                <span class="invalid-feedback" role="alert">
                    <strong>{{ $message }}</strong>
                </span>
            @enderror
        </div>

        <div class="mb-3">
            <label for="password" class="form-label">{{ __('Password') }}</label>
            <input id="password" type="password" class="form-control form-control-lg @error('password') is-invalid @enderror" name="password" required autocomplete="new-password">
            @error('password')
                <span class="invalid-feedback" role="alert">
                    <strong>{{ $message }}</strong>
                </span>
            @enderror
        </div>

        <div class="mb-4">
            <label for="password-confirm" class="form-label">{{ __('Confirm password') }}</label>
            <input id="password-confirm" type="password" class="form-control form-control-lg" name="password_confirmation" required autocomplete="new-password">
        </div>

        @include('partials.bot_check')

        <button type="submit" class="btn btn-primary btn-lg w-100">
            {{ __('Create account') }}
        </button>

        <div class="auth-footer mt-3">
            {{ __('Already have an account?') }} <a href="{{ route('login') }}">{{ __('Sign in') }}</a>
        </div>
    </form>
@endsection

@section('auth_right_panel')
    <div class="auth-story">
        <div class="auth-story-header">
            <span class="auth-story-tag">Onboarding story</span>
            <h2>Parents. Child. Nursery.</h2>
            <p>A calm, real-world flow that keeps everyone informed.</p>
        </div>
        <div class="auth-story-stage">
            <svg class="auth-story-scene" viewBox="0 0 520 340" role="presentation" aria-hidden="true">
                <rect class="story-floor" x="40" y="190" width="440" height="24" rx="12"/>
                <rect class="story-wall" x="40" y="40" width="440" height="140" rx="16"/>
                <rect class="story-shelf" x="350" y="50" width="110" height="60" rx="8"/>
                <rect class="story-shelf-item" x="366" y="66" width="24" height="28" rx="5"/>
                <rect class="story-shelf-item" x="396" y="66" width="24" height="28" rx="5"/>
                <rect class="story-shelf-item" x="426" y="66" width="24" height="28" rx="5"/>
                <rect class="story-window" x="70" y="55" width="90" height="60" rx="10"/>
                <line class="story-window-line" x1="115" y1="55" x2="115" y2="115"/>
                <line class="story-window-line" x1="70" y1="85" x2="160" y2="85"/>

                <rect class="story-rug" x="180" y="176" width="120" height="20" rx="10"/>

                <g class="story-blocks">
                    <rect x="120" y="170" width="24" height="24" rx="6"/>
                    <rect x="148" y="170" width="24" height="24" rx="6"/>
                    <rect x="134" y="142" width="24" height="24" rx="6"/>
                </g>

                <g class="story-toy-car" transform="translate(240 170)">
                    <rect width="38" height="16" rx="6"/>
                    <circle cx="10" cy="18" r="6"/>
                    <circle cx="28" cy="18" r="6"/>
                </g>

                <g class="story-books" transform="translate(210 10)">
                    <rect x="0" y="0" width="60" height="30" rx="6"/>
                    <rect x="6" y="6" width="22" height="18" rx="3"/>
                    <rect x="32" y="6" width="22" height="18" rx="3"/>
                </g>

                <g class="story-cubes" transform="translate(300 20)">
                    <rect width="24" height="24" rx="6"/>
                    <rect x="28" width="24" height="24" rx="6"/>
                    <rect x="14" y="26" width="24" height="24" rx="6"/>
                </g>

                <g class="story-paint" transform="translate(320 210)">
                    <ellipse cx="34" cy="24" rx="34" ry="20"/>
                    <circle cx="18" cy="20" r="4"/>
                    <circle cx="30" cy="16" r="4"/>
                    <circle cx="42" cy="22" r="4"/>
                    <rect x="48" y="30" width="24" height="6" rx="3"/>
                </g>

                <g class="story-parent">
                    <circle cx="110" cy="120" r="16"/>
                    <rect x="96" y="136" width="28" height="44" rx="12"/>
                    <rect x="88" y="156" width="18" height="26" rx="8"/>
                    <rect x="118" y="156" width="18" height="26" rx="8"/>
                </g>

                <g class="story-parent-two">
                    <circle cx="70" cy="132" r="14"/>
                    <rect x="58" y="146" width="24" height="36" rx="10"/>
                    <rect x="52" y="162" width="14" height="20" rx="7"/>
                    <rect x="74" y="162" width="14" height="20" rx="7"/>
                </g>

                <g class="story-child">
                    <circle cx="170" cy="132" r="12"/>
                    <rect x="158" y="146" width="24" height="34" rx="10"/>
                    <rect x="150" y="164" width="14" height="20" rx="7"/>
                    <rect x="176" y="164" width="14" height="20" rx="7"/>
                </g>

                <g class="story-teacher">
                    <circle cx="290" cy="118" r="16"/>
                    <rect x="276" y="134" width="28" height="44" rx="12"/>
                    <rect x="266" y="154" width="18" height="26" rx="8"/>
                    <rect x="296" y="154" width="18" height="26" rx="8"/>
                    <rect class="story-wave" x="312" y="140" width="14" height="8" rx="4"/>
                </g>

                <g class="story-home" transform="translate(392 132)">
                    <rect x="6" y="24" width="56" height="44" rx="10"/>
                    <path d="M8 26 L34 8 L60 26" />
                    <rect x="26" y="44" width="16" height="24" rx="4"/>
                    <rect x="42" y="38" width="12" height="12" rx="3"/>
                </g>

                <g class="story-tree" transform="translate(330 150)">
                    <rect x="16" y="30" width="16" height="26" rx="6"/>
                    <circle cx="24" cy="20" r="20"/>
                    <circle cx="10" cy="20" r="12"/>
                    <circle cx="38" cy="18" r="14"/>
                </g>

                <path class="story-path" d="M130 130 C170 110, 220 120, 260 130 C300 140, 340 150, 380 150"/>
                <circle class="story-path-dot" cx="130" cy="130" r="5"/>
                <circle class="story-path-dot" cx="260" cy="130" r="5"/>
                <circle class="story-path-dot" cx="380" cy="150" r="5"/>

                <g class="story-plant" transform="translate(70 160)">
                    <rect x="12" y="16" width="26" height="20" rx="6"/>
                    <path d="M25 0 C10 10, 10 24, 25 32 C40 24, 40 10, 25 0Z"/>
                </g>
                <g class="story-tree" transform="translate(420 160)">
                    <rect x="16" y="30" width="16" height="26" rx="6"/>
                    <circle cx="24" cy="20" r="20"/>
                    <circle cx="10" cy="20" r="12"/>
                    <circle cx="38" cy="18" r="14"/>
                </g>

                <path class="story-route" d="M70 40 C130 20, 210 70, 260 90 C310 110, 360 140, 420 150 C470 160, 480 220, 430 260 C380 300, 300 300, 240 280 C180 260, 120 240, 80 220"/>
                <circle class="story-route-dot" cx="70" cy="40" r="4"/>
                <circle class="story-route-dot" cx="260" cy="90" r="4"/>
                <circle class="story-route-dot" cx="420" cy="150" r="4"/>
                <circle class="story-route-dot" cx="430" cy="260" r="4"/>
                <circle class="story-route-dot" cx="80" cy="220" r="4"/>
            </svg>
        </div>
        <div class="auth-story-steps">
            <div class="auth-story-step">Drop-off</div>
            <div class="auth-story-step">Welcome</div>
            <div class="auth-story-step">Playtime</div>
            <div class="auth-story-step">Update</div>
        </div>
    </div>
@endsection
