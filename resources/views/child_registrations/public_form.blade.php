<!doctype html>
<html lang="en-GB">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>{{ __('Register a new child') }} · {{ $nursery->name }}</title>
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link rel="stylesheet" href="https://fonts.bunny.net/css?family=inter:400,500,600,700,800&display=swap">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/css/bootstrap.min.css">
    <style>
        :root { --nf-brand: #106e69; --nf-brand-dark: #0b5551; --nf-ink: #14211f; --nf-muted: #66727a; --nf-line: #e4e8ec; }
        body { background: #f4f6f8; color: var(--nf-ink); font-family: "Inter", "Segoe UI", system-ui, sans-serif; }
        .rg-wrap { max-width: 720px; margin: 0 auto; padding: 28px 16px 48px; }
        .rg-brand { display: flex; align-items: center; gap: 12px; margin-bottom: 18px; }
        .rg-mark { width: 44px; height: 44px; border-radius: 12px; background: var(--nf-brand); color: #fff; display: grid; place-items: center; font-weight: 800; font-size: 18px; overflow: hidden; flex-shrink: 0; }
        .rg-mark img { width: 100%; height: 100%; object-fit: cover; background: #fff; }
        .rg-card { background: #fff; border: 1px solid var(--nf-line); border-radius: 18px; box-shadow: 0 6px 24px rgba(15, 23, 42, .05); overflow: hidden; }
        .rg-hero { background: linear-gradient(135deg, #0d5f5b, #138a82); color: #fff; padding: 24px; }
        .rg-hero h1 { font-size: 24px; font-weight: 800; margin: 0 0 6px; }
        .rg-hero p { margin: 0; opacity: .9; }
        .rg-steps { display: flex; gap: 8px; margin-top: 16px; flex-wrap: wrap; }
        .rg-step { background: rgba(255, 255, 255, .16); border-radius: 999px; padding: 4px 12px; font-size: 13px; font-weight: 600; }
        .rg-step.on { background: #fff; color: var(--nf-brand-dark); }
        .rg-body { padding: 24px; }
        .rg-section { font-size: 13px; font-weight: 700; text-transform: uppercase; letter-spacing: .05em; color: var(--nf-muted); margin: 0 0 12px; }
        .form-label { font-weight: 600; font-size: 14px; }
        .form-control { border-radius: 10px; padding: .6rem .8rem; border-color: #d9dfe4; }
        .form-control:focus, .form-check-input:focus { border-color: var(--nf-brand); box-shadow: 0 0 0 .2rem rgba(16, 110, 105, .15); }
        .form-check-input:checked { background-color: var(--nf-brand); border-color: var(--nf-brand); }
        .btn-primary { background: var(--nf-brand); border-color: var(--nf-brand); border-radius: 10px; padding: 11px 22px; font-weight: 700; }
        .btn-primary:hover, .btn-primary:focus { background: var(--nf-brand-dark); border-color: var(--nf-brand-dark); }
        .rg-hp { position: absolute; left: -9999px; }
        .rg-consent { background: #f6f8fa; border-radius: 12px; padding: 12px 14px 12px 40px; }
        .rg-note { color: var(--nf-muted); font-size: 13px; text-align: center; margin-top: 16px; }
        @media (max-width: 575.98px) { .rg-hero, .rg-body { padding: 18px; } .btn-primary { width: 100%; } }
    </style>
</head>
<body>
@php
    $logo = !empty($nursery->logo_path) ? \App\Support\Uploads::url($nursery->logo_path) : null;
    $initial = mb_strtoupper(mb_substr(trim((string) $nursery->name) ?: 'N', 0, 1));
@endphp
    <main class="rg-wrap">
        <header class="rg-brand">
            <span class="rg-mark" aria-hidden="true">@if ($logo)<img src="{{ $logo }}" alt="" onerror="this.replaceWith(this.dataset.initial)" data-initial="{{ $initial }}">@else{{ $initial }}@endif</span>
            <div>
                <div class="fw-bold fs-5 lh-sm">{{ $nursery->name }}</div>
                <div class="small text-muted">{{ __('New child registration') }}</div>
            </div>
        </header>

        <div class="rg-card">
            <div class="rg-hero">
                <h1>{{ __('Register your child') }}</h1>
                <p>{{ __('Start with the basics. Next you can add the full details: photo, who collects, medical needs and more.') }}</p>
                <div class="rg-steps" aria-hidden="true">
                    <span class="rg-step on">1. {{ __('The basics') }}</span>
                    <span class="rg-step">2. {{ __('Full details') }}</span>
                    <span class="rg-step">3. {{ __('Nursery approves') }}</span>
                </div>
            </div>

            <form method="POST" action="{{ route('child-registration.submit', $token) }}" class="rg-body">
                @csrf
                @if ($errors->any())
                    <div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>
                @endif
                <div class="rg-hp" aria-hidden="true">
                    {{-- Spam trap: people never see or fill this; simple bots do. A plain name, so browsers do not autofill it. --}}
                    <label for="rgTrap">Leave this empty</label>
                    <input id="rgTrap" name="nf_trap" value="" tabindex="-1" autocomplete="off" data-lpignore="true" data-1p-ignore data-form-type="other">
                </div>

                <h2 class="rg-section">{{ __('Your child') }}</h2>
                <div class="row g-3 mb-4">
                    <div class="col-12">
                        <label class="form-label" for="rgChild">{{ __('Child\'s full name') }}</label>
                        <input id="rgChild" name="child_name" class="form-control @error('child_name') is-invalid @enderror" value="{{ old('child_name') }}" required maxlength="120" autocomplete="off">
                    </div>
                    <div class="col-sm-6">
                        <label class="form-label" for="rgDob">{{ __('Date of birth') }}</label>
                        <input id="rgDob" type="date" name="date_of_birth" class="form-control @error('date_of_birth') is-invalid @enderror" value="{{ old('date_of_birth') }}" max="{{ now()->toDateString() }}" required>
                    </div>
                    <div class="col-sm-6">
                        <label class="form-label" for="rgStart">{{ __('Start date (if agreed)') }}</label>
                        <input id="rgStart" type="date" name="start_date" class="form-control @error('start_date') is-invalid @enderror" value="{{ old('start_date') }}">
                    </div>
                </div>

                <h2 class="rg-section">{{ __('You') }}</h2>
                <div class="row g-3 mb-4">
                    <div class="col-12">
                        <label class="form-label" for="rgParent">{{ __('Your full name') }}</label>
                        <input id="rgParent" name="parent_name" class="form-control @error('parent_name') is-invalid @enderror" value="{{ old('parent_name') }}" required maxlength="120" autocomplete="name">
                    </div>
                    <div class="col-sm-6">
                        <label class="form-label" for="rgEmail">{{ __('Email') }}</label>
                        <input id="rgEmail" type="email" name="parent_email" class="form-control @error('parent_email') is-invalid @enderror" value="{{ old('parent_email') }}" required maxlength="255" autocomplete="email">
                        <div class="form-text">{{ __('We email you a link to finish the form later.') }}</div>
                    </div>
                    <div class="col-sm-6">
                        <label class="form-label" for="rgPhone">{{ __('Mobile number') }}</label>
                        <input id="rgPhone" type="tel" name="parent_phone" class="form-control @error('parent_phone') is-invalid @enderror" value="{{ old('parent_phone') }}" required maxlength="50" autocomplete="tel">
                    </div>
                </div>

                <div class="form-check rg-consent mb-4">
                    <input class="form-check-input" type="checkbox" id="rgConsent" name="consent" value="1" @checked(old('consent')) required>
                    <label class="form-check-label small" for="rgConsent">{{ __(':name may keep these details to register my child and contact me.', ['name' => $nursery->name]) }}</label>
                </div>

                <button class="btn btn-primary" type="submit">{{ __('Continue to full details') }} →</button>
            </form>
        </div>
        <p class="rg-note">&#128274; {{ __('Your details go only to :name.', ['name' => $nursery->name]) }}</p>
    </main>
</body>
</html>
