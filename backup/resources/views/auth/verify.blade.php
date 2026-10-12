@extends('layouts.auth')

@section('page_title', 'Verify your email')
@section('page_subtitle', 'Check your inbox to continue to NurseryOS.')

@section('content')
<div class="auth-card mt-4">
    <div class="alert alert-success mb-3" role="alert">
        Thanks for signing up! Before getting started, please verify your email address by clicking the link we just emailed to you.
        If you didn’t receive the email, we can send another.
    </div>

    @if (session('resent'))
        <div class="alert alert-success" role="alert">
            A fresh verification link has been sent to your email address.
        </div>
    @endif

    <form method="POST" action="{{ route('verification.resend') }}">
        @csrf
        <button type="submit" class="btn btn-primary w-100">Resend verification email</button>
    </form>

    <form method="POST" action="{{ route('logout') }}" class="mt-3">
        @csrf
        <button type="submit" class="btn btn-outline-secondary w-100">Logout</button>
    </form>
</div>
@endsection
