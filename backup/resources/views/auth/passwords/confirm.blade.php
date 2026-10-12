@extends('layouts.auth')

@section('title', config('app.name', 'NurseryOS') . ' | Confirm Password')
@section('page_title', 'Confirm your password')
@section('page_subtitle', 'One more check before continuing.')

@section('content')
    <p class="text-muted mb-4">{{ __('Please confirm your password before continuing.') }}</p>

    <form method="POST" action="{{ route('password.confirm') }}" class="auth-form">
        @csrf

        <div class="mb-4">
            <label for="password" class="form-label">{{ __('Password') }}</label>
            <input id="password" type="password" class="form-control form-control-lg @error('password') is-invalid @enderror" name="password" required autocomplete="current-password">
            @error('password')
                <span class="invalid-feedback" role="alert">
                    <strong>{{ $message }}</strong>
                </span>
            @enderror
        </div>

        <button type="submit" class="btn btn-primary btn-lg w-100">
            {{ __('Confirm password') }}
        </button>

        @if (Route::has('password.request'))
            <div class="auth-footer mt-3">
                <a href="{{ route('password.request') }}">{{ __('Forgot password?') }}</a>
            </div>
        @endif
    </form>
@endsection
