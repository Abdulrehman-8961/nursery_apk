<!doctype html>
<html lang="en-GB">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('Enquire about a place') }} · {{ $nursery->name }}</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/css/bootstrap.min.css">
    <style>
        body { background: #f3f5f7; }
        .eq-card { max-width: 760px; margin: 32px auto; background: #fff; border: 1px solid #e3e6e8; border-radius: 16px; padding: 24px 16px; }
        @media (min-width: 576px) { .eq-card { padding: 32px; } }
        .btn-primary { background: #106e69; border-color: #106e69; }
        .eq-hp { position: absolute; left: -9999px; }
    </style>
</head>
<body>
    <main class="px-2">
        <div class="eq-card">
            @if ($nursery->logo_path)
                <img src="{{ \App\Support\Uploads::url($nursery->logo_path) }}" alt="{{ $nursery->name }}" style="max-height: 56px; max-width: 200px" class="mb-3">
            @endif
            <h1 class="h4">{{ __('Enquire about a place at :name', ['name' => $nursery->name]) }}</h1>

            @if ($sent)
                <div class="alert alert-success mt-3 mb-0">{{ __('Thank you. Your enquiry has been sent and the nursery will be in touch soon.') }}</div>
            @else
                <p class="text-muted">{{ __('Tell us a little about your child and the sessions you are looking for.') }}</p>
                @if ($errors->any())
                    <div class="alert alert-danger">{{ $errors->first() }}</div>
                @endif
                <form method="POST" action="{{ route('enquiry-form.submit', $token) }}">
                    @csrf
                    <div class="eq-hp" aria-hidden="true">
                        {{-- Spam trap: people never see or fill this; simple bots do. A plain name, so browsers do not autofill it. --}}
                        <label for="eqTrap">Leave this empty</label>
                        <input id="eqTrap" name="nf_trap" value="" tabindex="-1" autocomplete="off" data-lpignore="true" data-1p-ignore data-form-type="other">
                    </div>
                    @include('enquiries._fields', ['e' => null, 'public' => true, 'rooms' => collect()])
                    <div class="form-check my-3">
                        <input class="form-check-input" type="checkbox" id="eqConsent" name="consent" value="1" required>
                        <label class="form-check-label small" for="eqConsent">{{ __(':name may keep these details to contact me about my enquiry and the waiting list.', ['name' => $nursery->name]) }}</label>
                    </div>
                    <button class="btn btn-primary" type="submit">{{ __('Send enquiry') }}</button>
                </form>
            @endif
        </div>
    </main>
</body>
</html>
