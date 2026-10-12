@extends('layouts.auth')

@section('title', config('app.name', 'NurseryOS') . ' | Staff Invitation')
@section('page_title', 'Accept invitation')
@section('page_subtitle', 'Create your staff account to join ' . ($invitation->nursery->name ?? 'the nursery') . '.')

@section('content')
    @if ($errors->has('db'))
        <div class="alert alert-danger">
            {{ $errors->first('db') }}
        </div>
    @endif
    @if ($errors->any())
        <div class="alert alert-danger">
            <ul class="mb-0">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif
    <form method="POST" action="{{ route('staff.invite.store', ['token' => $token]) }}" class="auth-form">
        @csrf

        <div class="mb-3">
            <label class="form-label">Email</label>
            <input type="email" class="form-control form-control-lg" value="{{ $invitation->email }}" disabled>
        </div>

        <div class="mb-3">
            <label for="name" class="form-label">Full name</label>
            <input id="name" type="text" name="name" class="form-control form-control-lg @error('name') is-invalid @enderror" value="{{ old('name') }}" required>
            @error('name')
                <span class="invalid-feedback">{{ $message }}</span>
            @enderror
        </div>

        <div class="mb-3">
            <label for="password" class="form-label">Password</label>
            <input id="password" type="password" name="password" class="form-control form-control-lg @error('password') is-invalid @enderror" required>
            @error('password')
                <span class="invalid-feedback">{{ $message }}</span>
            @enderror
        </div>

        <div class="mb-4">
            <label for="password-confirm" class="form-label">Confirm password</label>
            <input id="password-confirm" type="password" name="password_confirmation" class="form-control form-control-lg" required>
        </div>

        <button type="submit" class="btn btn-primary btn-lg w-100">Create account</button>
    </form>
@endsection
