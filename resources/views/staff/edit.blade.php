@extends('layouts.app')

@section('page_heading', ($selfService ?? false) ? 'My Profile' : 'Edit Staff')

@section('content')
@php
    // $selfService: a staff member editing their own file ("My Profile"). Rooms, job title,
    // employment type, start date and notes stay with the owner.
    $selfService = $selfService ?? false;
    $selectedRooms = collect(old('rooms', $staff->rooms->pluck('id')->all()));
    $staffProfile = old('staff_profile_details', $staff->staff_profile_details ?? []);
    $employmentType = old('staff_profile_details.employment_type', data_get($staffProfile, 'employment_type'));
@endphp
<div class="container">
    <div class="page-hero">
        <div>
            <span class="hero-tag">Staff</span>
            <h1 class="display-6 fw-bold mb-2">{{ $selfService ? 'My profile' : 'Edit staff member' }}</h1>
            <p class="text-muted mb-0">{{ $selfService ? 'Fill in your own staff details.' : 'Update staff details and room assignments.' }}</p>
        </div>
    </div>
    @if ($selfService)
        @include('staff.partials.tabs', ['active' => 'profile'])
        @if (session('status'))
            <div class="alert alert-success">{{ session('status') }}</div>
        @endif
        <div class="d-flex flex-wrap justify-content-end gap-2 mb-3">
            {{-- Section 8: two-step login is set up on the account profile page. --}}
            <a class="btn btn-outline-secondary" href="{{ route('profile.edit') }}#two-factor">
                <i class="fa-solid fa-shield-halved me-1" aria-hidden="true"></i>Two-step login: {{ $staff->hasTwoFactorEnabled() ? 'On' : 'Off' }}
            </a>
            <a class="btn btn-outline-secondary" href="{{ route('staff.profile.download', $staff) }}">Print profile</a>
            <a class="btn btn-outline-primary" href="{{ $selfService ? route('home') : route('staff.index') }}">{{ $selfService ? 'Back to dashboard' : 'Back to staff' }}</a>
        </div>
    @else
        @include('staff.partials.tabs', ['active' => 'profile'])
        @if (session('status'))
            <div class="alert alert-success">{{ session('status') }}</div>
        @endif
        {{-- Visible page buttons (the page hero is hidden site-wide). --}}
        <div class="d-flex flex-wrap justify-content-end gap-2 mb-3">
            {{-- Section 8: the owner can turn two-step login off for staff who lost their phone. --}}
            @if ($staff->hasTwoFactorEnabled())
                <form method="POST" action="{{ route('two-factor.reset', $staff) }}"
                    onsubmit="return confirm('Turn off two-step login for {{ e($staff->name) }}? Use this if they lost their phone.');">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="btn btn-outline-warning">
                        <i class="fa-solid fa-shield-halved me-1" aria-hidden="true"></i>Two-step login: On &middot; Turn off
                    </button>
                </form>
            @else
                <span class="btn btn-outline-secondary disabled" aria-disabled="true">
                    <i class="fa-solid fa-shield-halved me-1" aria-hidden="true"></i>Two-step login: Off
                </span>
            @endif
            <a class="btn btn-outline-secondary" href="{{ route('staff.profile.download', $staff) }}">Print profile</a>
            <a class="btn btn-outline-primary" href="{{ route('staff.index') }}">Back to staff</a>
        </div>
    @endif

    <div class="section-card">
        <div class="section-header">
            <div>
                <h2 class="section-title">Staff profile</h2>
                <p class="section-subtitle">{{ $selfService ? 'Keep your details, checks and emergency contact up to date. Your manager sets your job details and rooms.' : 'Keep staff file details, checks, emergency contacts, and room assignments up to date.' }}</p>
            </div>
        </div>

        <form method="POST" action="{{ $selfService ? route('staff.my-profile.update') : route('staff.update', $staff) }}">
            @csrf
            @method('PUT')
            <div class="row g-3">
                <div class="col-12">
                    <div class="section-header mb-2">
                        <div>
                            <h3 class="section-title">Personal details</h3>
                            <p class="section-subtitle">Core identity and contact details for this staff member.</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Full name</label>
                    <input type="text" name="name" class="form-control @error('name') is-invalid @enderror" value="{{ old('name', $staff->name) }}" required>
                    @error('name')
                        <span class="invalid-feedback">{{ $message }}</span>
                    @enderror
                </div>
                <div class="col-md-6">
                    <label class="form-label">Email</label>
                    <input type="email" class="form-control" value="{{ $staff->email }}" readonly>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Preferred name</label>
                    <input type="text" name="staff_profile_details[preferred_name]" class="form-control @error('staff_profile_details.preferred_name') is-invalid @enderror"
                        value="{{ old('staff_profile_details.preferred_name', data_get($staffProfile, 'preferred_name')) }}">
                    @error('staff_profile_details.preferred_name')
                        <span class="invalid-feedback">{{ $message }}</span>
                    @enderror
                </div>
                <div class="col-md-6">
                    <label class="form-label">Date of birth</label>
                    <input type="date" name="staff_profile_details[date_of_birth]" class="form-control @error('staff_profile_details.date_of_birth') is-invalid @enderror"
                        value="{{ old('staff_profile_details.date_of_birth', data_get($staffProfile, 'date_of_birth')) }}">
                    @error('staff_profile_details.date_of_birth')
                        <span class="invalid-feedback">{{ $message }}</span>
                    @enderror
                </div>
                <div class="col-md-6">
                    <label class="form-label">Phone number</label>
                    <input type="text" name="staff_profile_details[phone]" class="form-control @error('staff_profile_details.phone') is-invalid @enderror"
                        value="{{ old('staff_profile_details.phone', data_get($staffProfile, 'phone')) }}">
                    @error('staff_profile_details.phone')
                        <span class="invalid-feedback">{{ $message }}</span>
                    @enderror
                </div>
                <div class="col-md-6">
                    <label class="form-label">National Insurance number</label>
                    <input type="text" name="staff_profile_details[national_insurance_number]" class="form-control @error('staff_profile_details.national_insurance_number') is-invalid @enderror"
                        value="{{ old('staff_profile_details.national_insurance_number', data_get($staffProfile, 'national_insurance_number')) }}">
                    @error('staff_profile_details.national_insurance_number')
                        <span class="invalid-feedback">{{ $message }}</span>
                    @enderror
                </div>
                <div class="col-12">
                    <label class="form-label">Home address</label>
                    <textarea name="staff_profile_details[address]" class="form-control @error('staff_profile_details.address') is-invalid @enderror" rows="2">{{ old('staff_profile_details.address', data_get($staffProfile, 'address')) }}</textarea>
                    @error('staff_profile_details.address')
                        <span class="invalid-feedback">{{ $message }}</span>
                    @enderror
                </div>

                <div class="col-12 mt-4">
                    <hr>
                    <div class="section-header mb-2">
                        <div>
                            <h3 class="section-title">Employment details</h3>
                            <p class="section-subtitle">Role, start date, qualification, and assigned rooms.</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Job title</label>
                    <input type="text" name="staff_profile_details[job_title]" @disabled($selfService) class="form-control @error('staff_profile_details.job_title') is-invalid @enderror"
                        value="{{ old('staff_profile_details.job_title', data_get($staffProfile, 'job_title')) }}">
                    @error('staff_profile_details.job_title')
                        <span class="invalid-feedback">{{ $message }}</span>
                    @enderror
                </div>
                <div class="col-md-6">
                    <label class="form-label">Employment type</label>
                    <select name="staff_profile_details[employment_type]" @disabled($selfService) class="form-select @error('staff_profile_details.employment_type') is-invalid @enderror">
                        <option value="">Select type</option>
                        <option value="full_time" @selected($employmentType === 'full_time')>Full time</option>
                        <option value="part_time" @selected($employmentType === 'part_time')>Part time</option>
                        <option value="bank" @selected($employmentType === 'bank')>Bank</option>
                        <option value="volunteer" @selected($employmentType === 'volunteer')>Volunteer</option>
                        <option value="agency" @selected($employmentType === 'agency')>Agency</option>
                    </select>
                    @error('staff_profile_details.employment_type')
                        <span class="invalid-feedback">{{ $message }}</span>
                    @enderror
                </div>
                <div class="col-md-6">
                    <label class="form-label">Start date</label>
                    <input type="date" name="staff_profile_details[start_date]" @disabled($selfService) class="form-control @error('staff_profile_details.start_date') is-invalid @enderror"
                        value="{{ old('staff_profile_details.start_date', data_get($staffProfile, 'start_date')) }}">
                    @error('staff_profile_details.start_date')
                        <span class="invalid-feedback">{{ $message }}</span>
                    @enderror
                </div>
                <div class="col-md-6">
                    <label class="form-label">Qualification</label>
                    <input type="text" name="staff_profile_details[qualification]" class="form-control @error('staff_profile_details.qualification') is-invalid @enderror"
                        value="{{ old('staff_profile_details.qualification', data_get($staffProfile, 'qualification')) }}">
                    @error('staff_profile_details.qualification')
                        <span class="invalid-feedback">{{ $message }}</span>
                    @enderror
                </div>
                <div class="col-12">
                    <label class="form-label">Rooms</label>
                    @if ($selfService)
                        <input type="text" class="form-control" value="{{ $rooms->pluck('name')->implode(', ') ?: 'No rooms assigned' }}" disabled>
                        <div class="field-hint">Your manager sets your job title, employment type, start date and rooms.</div>
                    @else
                        <select name="rooms[]" class="form-select room-select @error('rooms') is-invalid @enderror" multiple>
                            @foreach ($rooms as $room)
                                <option value="{{ $room->id }}" @selected($selectedRooms->contains($room->id))>{{ $room->name }}</option>
                            @endforeach
                        </select>
                        <div class="field-hint">Select the rooms this staff member can access.</div>
                        @error('rooms')
                            <span class="invalid-feedback">{{ $message }}</span>
                        @enderror
                    @endif
                </div>

                <div class="col-12 mt-4">
                    <hr>
                    <div class="section-header mb-2">
                        <div>
                            <h3 class="section-title">Compliance checks</h3>
                            <p class="section-subtitle">DBS, training, and first aid dates.</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-6">
                    <label class="form-label">DBS number</label>
                    <input type="text" name="staff_profile_details[dbs_number]" class="form-control @error('staff_profile_details.dbs_number') is-invalid @enderror"
                        value="{{ old('staff_profile_details.dbs_number', data_get($staffProfile, 'dbs_number')) }}">
                    @error('staff_profile_details.dbs_number')
                        <span class="invalid-feedback">{{ $message }}</span>
                    @enderror
                </div>
                <div class="col-md-6">
                    <label class="form-label">DBS expiry date</label>
                    <input type="date" name="dbs_expiry_date" class="form-control @error('dbs_expiry_date') is-invalid @enderror"
                        value="{{ old('dbs_expiry_date', optional($staff->dbs_expiry_date)->format('Y-m-d')) }}">
                    @error('dbs_expiry_date')
                        <span class="invalid-feedback">{{ $message }}</span>
                    @enderror
                </div>
                <div class="col-md-6">
                    <label class="form-label">Training certificate expiry date</label>
                    <input type="date" name="training_certificate_expiry_date" class="form-control @error('training_certificate_expiry_date') is-invalid @enderror"
                        value="{{ old('training_certificate_expiry_date', optional($staff->training_certificate_expiry_date)->format('Y-m-d')) }}">
                    @error('training_certificate_expiry_date')
                        <span class="invalid-feedback">{{ $message }}</span>
                    @enderror
                </div>
                <div class="col-md-6">
                    <label class="form-label">Paediatric first aid expiry date</label>
                    <input type="date" name="staff_profile_details[paediatric_first_aid_expiry]" class="form-control @error('staff_profile_details.paediatric_first_aid_expiry') is-invalid @enderror"
                        value="{{ old('staff_profile_details.paediatric_first_aid_expiry', data_get($staffProfile, 'paediatric_first_aid_expiry')) }}">
                    @error('staff_profile_details.paediatric_first_aid_expiry')
                        <span class="invalid-feedback">{{ $message }}</span>
                    @enderror
                </div>

                <div class="col-12 mt-4">
                    <hr>
                    <div class="section-header mb-2">
                        <div>
                            <h3 class="section-title">Emergency contact</h3>
                            <p class="section-subtitle">A named contact for urgent staff matters.</p>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Contact name</label>
                    <input type="text" name="staff_profile_details[emergency_contact_name]" class="form-control @error('staff_profile_details.emergency_contact_name') is-invalid @enderror"
                        value="{{ old('staff_profile_details.emergency_contact_name', data_get($staffProfile, 'emergency_contact_name')) }}">
                    @error('staff_profile_details.emergency_contact_name')
                        <span class="invalid-feedback">{{ $message }}</span>
                    @enderror
                </div>
                <div class="col-md-4">
                    <label class="form-label">Relationship</label>
                    <input type="text" name="staff_profile_details[emergency_contact_relationship]" class="form-control @error('staff_profile_details.emergency_contact_relationship') is-invalid @enderror"
                        value="{{ old('staff_profile_details.emergency_contact_relationship', data_get($staffProfile, 'emergency_contact_relationship')) }}">
                    @error('staff_profile_details.emergency_contact_relationship')
                        <span class="invalid-feedback">{{ $message }}</span>
                    @enderror
                </div>
                <div class="col-md-4">
                    <label class="form-label">Contact phone</label>
                    <input type="text" name="staff_profile_details[emergency_contact_phone]" class="form-control @error('staff_profile_details.emergency_contact_phone') is-invalid @enderror"
                        value="{{ old('staff_profile_details.emergency_contact_phone', data_get($staffProfile, 'emergency_contact_phone')) }}">
                    @error('staff_profile_details.emergency_contact_phone')
                        <span class="invalid-feedback">{{ $message }}</span>
                    @enderror
                </div>
                @unless ($selfService)
                <div class="col-12">
                    <label class="form-label">Staff notes</label>
                    <textarea name="staff_profile_details[notes]" class="form-control @error('staff_profile_details.notes') is-invalid @enderror" rows="3">{{ old('staff_profile_details.notes', data_get($staffProfile, 'notes')) }}</textarea>
                    @error('staff_profile_details.notes')
                        <span class="invalid-feedback">{{ $message }}</span>
                    @enderror
                </div>
                @endunless
            </div>
            <div class="mt-4 d-flex gap-2">
                <button type="submit" class="btn btn-primary btn-lg">Save changes</button>
                <a class="btn btn-outline-secondary btn-lg" href="{{ $selfService ? route('home') : route('staff.index') }}">Cancel</a>
            </div>
        </form>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', () => {
        if (window.jQuery && jQuery.fn.select2) {
            const $roomSelect = jQuery('.room-select');
            if ($roomSelect.length) {
                $roomSelect.select2({
                    width: '100%',
                    placeholder: 'Select rooms',
                });
            }
        }
    });
</script>
@endsection
