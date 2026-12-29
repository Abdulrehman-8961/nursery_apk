@extends('layouts.app')

@section('page_heading', 'Add Staff')

@section('content')
<div class="container">
    <div class="page-hero"><div><span class="hero-tag">Staff</span><h1 class="display-6 fw-bold mb-2">Add staff in the office</h1><p class="text-muted mb-0">Create the account directly instead of sending an invitation.</p></div></div>
    {{-- Visible page buttons (the page hero is hidden site-wide). --}}
    <div class="d-flex flex-wrap justify-content-end gap-2 mb-3"><a class="btn btn-outline-secondary" href="{{ route('staff.blank-form') }}"><i class="fa-solid fa-print me-1"></i> Print blank form</a><a class="btn btn-outline-secondary" href="{{ route('staff.index') }}">Back to staff</a></div>
    <div class="section-card">
        <form method="POST" action="{{ route('staff.store') }}">@csrf
            <div class="row g-3">
                <div class="col-md-6"><label class="form-label">Full name</label><input class="form-control @error('name') is-invalid @enderror" name="name" value="{{ old('name') }}" required>@error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
                <div class="col-md-6"><label class="form-label">Email</label><input class="form-control @error('email') is-invalid @enderror" type="email" name="email" value="{{ old('email') }}" required>@error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
                <div class="col-md-6"><label class="form-label">Phone</label><input class="form-control" name="staff_profile_details[phone]" value="{{ old('staff_profile_details.phone') }}"></div>
                <div class="col-md-6"><label class="form-label">Job title</label><input class="form-control" name="staff_profile_details[job_title]" value="{{ old('staff_profile_details.job_title') }}"></div>
                <div class="col-md-6"><label class="form-label">Start date</label><input class="form-control" type="date" name="staff_profile_details[start_date]" value="{{ old('staff_profile_details.start_date') }}"></div>
                <div class="col-md-6"><label class="form-label">Rooms</label><select class="form-select" name="rooms[]" multiple>@foreach($rooms as $room)<option value="{{ $room->id }}" @selected(collect(old('rooms', []))->contains($room->id))>{{ $room->name }}</option>@endforeach</select><div class="field-hint">Choose one or more visible rooms.</div></div>
                <div class="col-md-6"><label class="form-label">Temporary password</label><input class="form-control @error('password') is-invalid @enderror" type="password" name="password" required>@error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
                <div class="col-md-6"><label class="form-label">Confirm password</label><input class="form-control" type="password" name="password_confirmation" required></div>
            </div>
            <div class="alert alert-info mt-3 mb-0">Give the temporary password to the staff member securely. They can change it from their profile.</div>
            <button class="btn btn-primary mt-3" type="submit">Create staff member</button>
        </form>
    </div>
</div>
@endsection
