@extends('layouts.auth')

@section('title', config('app.name', 'NurseryOS') . ' | Reset Password')
@section('page_title', 'Reset your password')
@section('page_subtitle', 'We will send a secure link to reset your password.')

@section('content')
    @if (session('status'))
        <div class="alert alert-success" role="alert">
            {{ session('status') }}
        </div>
    @endif

    <form method="POST" action="{{ route('password.email') }}" class="auth-form">
        @csrf

        <div class="mb-4">
            <label for="email" class="form-label">{{ __('Email address') }}</label>
            <input id="email" type="email" class="form-control form-control-lg @error('email') is-invalid @enderror" name="email" value="{{ old('email') }}" required autocomplete="email" autofocus>
            @error('email')
                <span class="invalid-feedback" role="alert">
                    <strong>{{ $message }}</strong>
                </span>
            @enderror
        </div>

        @include('partials.bot_check')

        <button type="submit" class="btn btn-primary btn-lg w-100">
            {{ __('Send reset link') }}
        </button>

        <div class="auth-footer mt-3">
            <a href="{{ route('login') }}">{{ __('Back to login') }}</a>
        </div>
    </form>
@endsection
