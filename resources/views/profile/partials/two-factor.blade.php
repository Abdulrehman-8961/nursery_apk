{{-- Section 8: two-step login with an authenticator app. --}}
@php
    $twoFactorOn = $user->hasTwoFactorEnabled();
    $twoFactorSettingUp = !$twoFactorOn && !empty($user->two_factor_secret);
    $newRecoveryCodes = session('two_factor_recovery_codes');
@endphp
<div class="section-card mt-4" id="two-factor">
    <div class="section-header">
        <div>
            <h2 class="section-title">{{ __('Two-step login') }}</h2>
            <p class="section-subtitle">
                {{ __('After your password, you also enter a 6-digit code from an authenticator app on your phone (for example Google Authenticator or Microsoft Authenticator). Someone who learns your password still cannot sign in.') }}
            </p>
        </div>
        <div>
            @if ($twoFactorOn)
                <span class="badge text-bg-success">{{ __('On') }}</span>
            @elseif ($twoFactorSettingUp)
                <span class="badge text-bg-warning">{{ __('Not finished') }}</span>
            @else
                <span class="badge text-bg-secondary">{{ __('Off') }}</span>
            @endif
        </div>
    </div>

    @if (is_array($newRecoveryCodes) && $newRecoveryCodes)
        <div class="alert alert-warning">
            <strong>{{ __('Save these backup codes now.') }}</strong>
            {{ __('If you lose your phone, each code lets you sign in once. They will not be shown again.') }}
            <ul class="two-factor-codes mt-2 mb-2">
                @foreach ($newRecoveryCodes as $code)
                    <li><code>{{ $code }}</code></li>
                @endforeach
            </ul>
            <button type="button" class="btn btn-outline-secondary btn-sm" data-copy-codes="{{ implode("\n", $newRecoveryCodes) }}">
                <i class="fa-regular fa-copy me-1" aria-hidden="true"></i>{{ __('Copy codes') }}
            </button>
        </div>
    @endif

    @if ($twoFactorOn)
        <p class="mb-3">
            {{ __('Turned on :date.', ['date' => $user->two_factor_confirmed_at->format('d/m/Y')]) }}
            {{ trans_choice(':count backup code left.|:count backup codes left.', \App\Support\TwoFactor::remainingRecoveryCodes($user)) }}
        </p>
        <div class="row g-3">
            <div class="col-md-6">
                <form method="POST" action="{{ route('two-factor.recovery-codes') }}" class="two-factor-box">
                    @csrf
                    <h3 class="h6">{{ __('New backup codes') }}</h3>
                    <p class="small text-muted">{{ __('Makes 8 new codes. The old ones stop working.') }}</p>
                    <label class="form-label" for="tf-password-codes">{{ __('Your password') }}</label>
                    <input id="tf-password-codes" type="password" name="current_password" class="form-control mb-2" autocomplete="current-password" required>
                    <button type="submit" class="btn btn-outline-primary btn-sm">{{ __('Make new backup codes') }}</button>
                </form>
            </div>
            <div class="col-md-6">
                <form method="POST" action="{{ route('two-factor.disable') }}" class="two-factor-box"
                    onsubmit="return confirm('{{ __('Turn off two-step login?') }}');">
                    @csrf
                    @method('DELETE')
                    <h3 class="h6">{{ __('Turn off') }}</h3>
                    <p class="small text-muted">{{ __('You will sign in with your password only.') }}</p>
                    <label class="form-label" for="tf-password-off">{{ __('Your password') }}</label>
                    <input id="tf-password-off" type="password" name="current_password" class="form-control mb-2" autocomplete="current-password" required>
                    <button type="submit" class="btn btn-outline-danger btn-sm">{{ __('Turn off two-step login') }}</button>
                </form>
            </div>
        </div>
    @elseif ($twoFactorSettingUp)
        <div class="row g-4 align-items-start">
            <div class="col-md-5 text-center">
                <div class="two-factor-qr" aria-label="{{ __('QR code for your authenticator app') }}">
                    {!! \App\Support\TwoFactor::qrSvg($user) !!}
                </div>
                <div class="small text-muted mt-2">{{ __('Can\'t scan? Enter this key in the app:') }}</div>
                <code class="two-factor-key">{{ \App\Support\TwoFactor::readableSecret($user) }}</code>
            </div>
            <div class="col-md-7">
                <ol class="ps-3">
                    <li>{{ __('Open your authenticator app and add an account (often a "+" button).') }}</li>
                    <li>{{ __('Scan the QR code, or type in the key.') }}</li>
                    <li>{{ __('Enter the 6-digit code the app shows for NurseryFlow.') }}</li>
                </ol>
                <form method="POST" action="{{ route('two-factor.confirm') }}" class="d-flex flex-wrap gap-2 align-items-start">
                    @csrf
                    <div>
                        <input type="text" name="code" inputmode="numeric" pattern="[0-9 ]*" maxlength="7" autocomplete="one-time-code"
                            class="form-control @error('code') is-invalid @enderror" placeholder="123456" aria-label="{{ __('6-digit code') }}" required>
                        @error('code')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    <button type="submit" class="btn btn-primary">{{ __('Turn on') }}</button>
                </form>
                <form method="POST" action="{{ route('two-factor.disable') }}" class="mt-3">
                    @csrf
                    @method('DELETE')
                    <details>
                        <summary class="small">{{ __('Cancel setting up') }}</summary>
                        <div class="d-flex flex-wrap gap-2 mt-2">
                            <input type="password" name="current_password" class="form-control form-control-sm w-auto" placeholder="{{ __('Your password') }}" autocomplete="current-password" required>
                            <button type="submit" class="btn btn-outline-secondary btn-sm">{{ __('Cancel') }}</button>
                        </div>
                    </details>
                </form>
            </div>
        </div>
    @else
        <form method="POST" action="{{ route('two-factor.enable') }}" class="d-flex flex-wrap gap-2 align-items-start">
            @csrf
            <div>
                <label class="visually-hidden" for="tf-password-on">{{ __('Your password') }}</label>
                <input id="tf-password-on" type="password" name="current_password" class="form-control @error('current_password') is-invalid @enderror"
                    placeholder="{{ __('Your password') }}" autocomplete="current-password" required>
                @error('current_password')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>
            <button type="submit" class="btn btn-primary">{{ __('Set up two-step login') }}</button>
        </form>
    @endif

    @if ($twoFactorOn && $errors->has('current_password'))
        <div class="text-danger small mt-2">{{ $errors->first('current_password') }}</div>
    @endif
</div>

@push('styles')
<style>
    .two-factor-qr { display: inline-block; padding: 10px; background: #fff; border: 1px solid #e5e7eb; border-radius: 12px; }
    .two-factor-qr svg { display: block; width: 200px; height: 200px; }
    .two-factor-key { display: inline-block; margin-top: 4px; font-size: 0.95rem; letter-spacing: 0.04em; word-break: break-all; }
    .two-factor-box { height: 100%; padding: 1rem; border: 1px solid #e5e7eb; border-radius: 12px; }
    .two-factor-codes { display: grid; grid-template-columns: repeat(auto-fill, minmax(130px, 1fr)); gap: 4px 12px; padding-left: 1.1rem; }
</style>
@endpush

@push('scripts')
<script>
    document.querySelectorAll('[data-copy-codes]').forEach((button) => {
        button.addEventListener('click', async () => {
            try {
                await navigator.clipboard.writeText(button.dataset.copyCodes);
                button.textContent = @json(__('Copied'));
            } catch (error) { /* clipboard blocked: the codes stay on screen to copy by hand */ }
        });
    });
</script>
@endpush
