@extends('layouts.auth')

@section('title', config('app.name', 'NurseryOS') . ' | Invitation')
@section('page_title', 'Invitation expired')
@section('page_subtitle', 'This invite link is no longer valid.')

@section('content')
    <div class="auth-form">
        <p class="text-muted">Please ask your nursery admin to send a new invite.</p>
        <a class="btn btn-primary btn-lg w-100 mt-3" href="{{ route('login') }}">Back to login</a>
    </div>
@endsection
