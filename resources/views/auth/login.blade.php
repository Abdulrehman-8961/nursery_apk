@extends('layouts.auth')

@section('title', config('app.name', 'NurseryOS') . ' | Login')
@section('page_title', 'Login to continue')
@section('page_subtitle', 'Super Admin and Nursery teams access their Nursery.')
@section('auth_body_class', '')

@section('content')
    @if (session('status'))
        <div class="alert alert-success" role="alert">
            {{ session('status') }}
        </div>
    @endif
    <form method="POST" action="{{ route('login') }}" class="auth-form">
        @csrf
        
        <div class="mb-3">
            <label for="email" class="form-label">{{ __('Email address') }}</label>
            <input id="email" type="email" class="form-control form-control-lg @error('email') is-invalid @enderror" name="email" value="{{ old('email') }}" required autocomplete="email" autofocus>
            @error('email')
                <span class="invalid-feedback" role="alert">
                    <strong>{{ $message }}</strong>
                </span>
            @enderror
        </div>

        <div class="mb-3">
            <label for="password" class="form-label">{{ __('Password') }}</label>
            <input id="password" type="password" class="form-control form-control-lg @error('password') is-invalid @enderror" name="password" required autocomplete="current-password">
            @error('password')
                <span class="invalid-feedback" role="alert">
                    <strong>{{ $message }}</strong>
                </span>
            @enderror
        </div>

        <div class="d-flex flex-wrap justify-content-between align-items-center mb-4">
            <div class="form-check">
                <input class="form-check-input" type="checkbox" name="remember" id="remember" {{ old('remember') ? 'checked' : '' }}>
                <label class="form-check-label" for="remember">
                    {{ __('Remember me') }}
                </label>
            </div>
            @if (Route::has('password.request'))
                <a class="auth-link" href="{{ route('password.request') }}">
                    {{ __('Forgot password?') }}
                </a>
            @endif
        </div>

        @include('partials.bot_check')

        <button type="submit" class="btn btn-primary btn-lg w-100">
            {{ __('Sign in') }}
        </button>

        <div class="auth-footer mt-3">
            {{ __('No account?') }} <a href="{{ route('register') }}">{{ __('Create one') }}</a>
        </div>
    </form>

@endsection

@section('auth_right_panel')
    <div class="login-story">
        <div class="login-story-scene" role="presentation" aria-hidden="true">
            <svg class="login-story-route" viewBox="0 0 520 520" aria-hidden="true">
                <path
                    class="login-story-route-path"
                    d="M117 106
                        C230 120, 330 140, 408 174
                        C455 210, 360 260, 320 300
                        C270 340, 210 350, 158 355
                        C240 380, 300 420, 360 415
                        C370 422, 382 430, 396 438" />
            </svg>
            <img class="login-story-item login-story-tree" src="{{ asset('public/icons/behave/tree.svg') }}" alt="">
            <img class="login-story-item login-story-books" src="{{ asset('public/icons/behave/book.svg') }}" alt="">
            <img class="login-story-item login-story-kids" src="{{ asset('public/icons/behave/kids-playing.svg') }}" alt="">
            <img class="login-story-item login-story-mother" src="{{ asset('public/icons/behave/mother-care.svg') }}" alt="">
            <img class="login-story-item login-story-toy" src="{{ asset('public/icons/behave/toy.svg') }}" alt="">
        </div>
    </div>
@endsection
