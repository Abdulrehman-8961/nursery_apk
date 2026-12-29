@extends('layouts.family')

@section('title', __('My account'))

@section('content')
    <div class="fam-section-head">
        <div>
            <h2 class="fam-title">{{ __('My account') }}</h2>
            <p class="fam-subtitle">{{ __('Your name and password for the family area and the app.') }}</p>
        </div>
    </div>

    <form method="POST" action="{{ route('family.account.update') }}">
        @csrf @method('PUT')
        <div class="row g-3">
            <div class="col-md-6">
                <div class="fam-card h-100 mb-0">
                    <h3 class="h6 fw-bold mb-3"><i class="fa-regular fa-user me-2 text-muted" aria-hidden="true"></i>{{ __('Your details') }}</h3>
                    <div class="mb-3">
                        <label class="form-label" for="accName">{{ __('Your name') }}</label>
                        <input id="accName" name="name" class="form-control" value="{{ old('name', $parent->name) }}" required maxlength="120" autocomplete="name">
                    </div>
                    <div>
                        <label class="form-label" for="accEmail">{{ __('Email') }}</label>
                        <input id="accEmail" class="form-control" value="{{ $parent->email }}" disabled>
                        <div class="form-text">{{ __('To change your email, please ask the nursery.') }}</div>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="fam-card h-100 mb-0">
                    <h3 class="h6 fw-bold mb-3"><i class="fa-solid fa-lock me-2 text-muted" aria-hidden="true"></i>{{ __('Change password') }}</h3>
                    <div class="mb-3">
                        <label class="form-label" for="accCurrent">{{ __('Current password') }}</label>
                        <input id="accCurrent" type="password" name="current_password" class="form-control" autocomplete="current-password">
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="accNew">{{ __('New password') }}</label>
                        <input id="accNew" type="password" name="password" class="form-control" autocomplete="new-password">
                    </div>
                    <div>
                        <label class="form-label" for="accConfirm">{{ __('Confirm new password') }}</label>
                        <input id="accConfirm" type="password" name="password_confirmation" class="form-control" autocomplete="new-password">
                        <div class="form-text">{{ __('Leave these blank to keep your current password.') }}</div>
                    </div>
                </div>
            </div>
        </div>
        <button class="btn btn-primary px-4 mt-3" type="submit">{{ __('Save changes') }}</button>
    </form>
@endsection
