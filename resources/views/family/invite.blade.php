<!doctype html>
<html lang="en-GB">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>{{ __('Invitation') }} · {{ $invitation->nursery?->name }}</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/css/bootstrap.min.css">
    <style>
        body { background: #f3f5f7; }
        .inv-card { max-width: 460px; margin: 40px auto; background: #fff; border: 1px solid #e3e6e8; border-radius: 16px; padding: 24px; }
        .btn-primary { background: #106e69; border-color: #106e69; }
    </style>
</head>
<body>
    <main class="px-3">
        <div class="inv-card">
            <div class="text-muted small mb-1">{{ $invitation->nursery?->name }}</div>
            <h1 class="h4 mb-3">{{ __('Follow :name\'s day', ['name' => $invitation->child?->name]) }}</h1>

            @if ($errors->any())
                <div class="alert alert-danger">{{ $errors->first() }}</div>
            @endif

            @if (!$invitation->isUsable())
                <div class="alert alert-warning mb-0">{{ __('This invitation has expired or was already used. Ask the nursery to send a new one, or sign in if you already have an account.') }}</div>
                <a class="btn btn-outline-secondary mt-3" href="{{ route('login') }}">{{ __('Sign in') }}</a>
            @elseif ($signedInOther)
                <div class="alert alert-warning mb-0">{{ __('You are signed in with a nursery account. Sign out first, then open this link again.') }}</div>
            @elseif ($signedInParent)
                <p>{{ __('Add :name to your account (:email)?', ['name' => $invitation->child?->name, 'email' => $signedInParent->email]) }}</p>
                <form method="POST" action="{{ route('family.invite.accept', $invitation->token) }}">
                    @csrf
                    <button class="btn btn-primary w-100" type="submit">{{ __('Add child') }}</button>
                </form>
            @else
                <p class="text-muted">{{ __('Set a password for :email. You will use it on this website and in the NurseryFlow app.', ['email' => $invitation->email]) }}</p>
                <form method="POST" action="{{ route('family.invite.accept', $invitation->token) }}">
                    @csrf
                    <div class="mb-3">
                        <label class="form-label" for="invName">{{ __('Your name') }}</label>
                        <input id="invName" name="name" class="form-control" value="{{ old('name', $invitation->child?->parent_name) }}" required maxlength="120" autocomplete="name">
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="invPassword">{{ __('Password (at least 8 characters)') }}</label>
                        <input id="invPassword" type="password" name="password" class="form-control" required minlength="8" autocomplete="new-password">
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="invConfirm">{{ __('Confirm password') }}</label>
                        <input id="invConfirm" type="password" name="password_confirmation" class="form-control" required minlength="8" autocomplete="new-password">
                    </div>
                    <button class="btn btn-primary w-100" type="submit">{{ __('Create my account') }}</button>
                </form>
                <p class="small text-muted mt-3 mb-0">{{ __('Already have an account?') }} <a href="{{ route('login') }}">{{ __('Sign in') }}</a>{{ __(', then open this link again.') }}</p>
            @endif
        </div>
    </main>
</body>
</html>
