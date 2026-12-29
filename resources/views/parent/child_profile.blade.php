<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Child Enrolment Form - {{ config('app.name', 'NurseryOS') }}</title>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/css/bootstrap.min.css" crossorigin="anonymous">
    <link rel="stylesheet" href="{{ asset('public/css/app.css') }}">
    <style>
        body { background: #f6f8fb; }
        .parent-form-shell { max-width: 1120px; margin: 0 auto; padding: 28px 16px 48px; }
        .parent-form-header { background: #fff; border: 1px solid #e7ebf2; border-radius: 8px; padding: 24px; margin-bottom: 20px; }
        .parent-form-section { background: #fff; border: 1px solid #e7ebf2; border-radius: 8px; padding: 24px; margin-bottom: 20px; }
        .parent-form-actions { position: sticky; bottom: 0; background: rgba(246, 248, 251, .96); padding: 14px 0 0; }
        .doctor-row { border: 1px solid #e7ebf2; border-radius: 8px; padding: 16px; margin-bottom: 12px; }
    </style>
</head>
<body>
@php
    $photoUrl = $child->photoUrl();
    $collectionPhotoUrl = $child->collection_photo_path ? \App\Support\Uploads::url($child->collection_photo_path) : null;
    $selectedCollectionWeekdays = collect(old('collection_weekdays', $child->collection_weekdays ?? []));
    $doctorRows = collect(old('doctors', $child->doctors->toArray() ?? []));
    if ($doctorRows->isEmpty()) {
        $doctorRows = collect([['name' => '', 'phone' => '', 'address' => '']]);
    }
    $primaryRequired = $child->requiredItems->firstWhere('is_primary', true);
    $otherRequiredItems = $child->requiredItems->where('is_primary', false)->values();
    $attachmentUrl = fn (?string $path) => $path ? \App\Support\Uploads::url($path) : null;
@endphp

<main class="parent-form-shell">
    <div class="parent-form-header">
        <div class="d-flex flex-column flex-md-row justify-content-between gap-3">
            <div>
                <span class="hero-tag">Parent form</span>
                <h1 class="display-6 fw-bold mb-2">Child enrolment form</h1>
                @if ($child->isPendingRegistration())
                    <p class="text-muted mb-2">Please complete {{ $child->name }}'s details for {{ $nursery->name ?? 'the nursery' }}. Fill in as much as you can and press Submit; you can come back with the same link to change anything.</p>
                    <span class="badge rounded-pill text-bg-warning">Registration waiting for the nursery's approval</span>
                @else
                    <p class="text-muted mb-0">{{ $nursery->name ?? 'Nursery' }} has asked you to review and complete this child profile.</p>
                @endif
            </div>
            @if ($child->parent_form_submitted_at)
                <div class="text-md-end small text-muted">Last submitted<br><strong>{{ $child->parent_form_submitted_at->format('d/m/Y g:i A') }}</strong></div>
            @endif
        </div>
    </div>

    @if (session('status'))
        <div class="alert alert-success">{{ session('status') }}</div>
    @endif

    @if ($errors->any())
        <div class="alert alert-danger">
            Please check the highlighted fields and try again.
        </div>
    @endif

    <form method="POST" action="{{ route('parent.children.update', $child->parent_form_token) }}" enctype="multipart/form-data">
        @csrf
        @method('PUT')

        <section class="parent-form-section">
            <div class="section-header">
                <div>
                    <h2 class="section-title">About The Child</h2>
                    <p class="section-subtitle">Basic child details and identity information.</p>
                </div>
            </div>
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label">Name *</label>
                    <input type="text" name="name" class="form-control @error('name') is-invalid @enderror" value="{{ old('name', $child->name) }}" required>
                    @error('name')<span class="invalid-feedback">{{ $message }}</span>@enderror
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="date_of_birth">Date of birth *</label>
                    <input type="date" name="date_of_birth" id="date_of_birth" required max="{{ now()->toDateString() }}" class="form-control @error('date_of_birth') is-invalid @enderror" value="{{ old('date_of_birth', optional($child->date_of_birth)->format('Y-m-d')) }}">
                    @error('date_of_birth')<span class="invalid-feedback">{{ $message }}</span>@enderror
                </div>
                <div class="col-md-6">
                    <label class="form-label">Age</label>
                    <input type="text" name="age" id="age" class="form-control" value="{{ old('age', $child->age ?? '') }}" readonly>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Country of birth</label>
                    <input type="text" name="country_of_birth" class="form-control" value="{{ old('country_of_birth', $child->country_of_birth) }}">
                </div>
                <div class="col-md-6">
                    <label class="form-label">Gender</label>
                    <select name="gender" class="form-select">
                        <option value="">Select gender</option>
                        <option value="male" @selected(old('gender', $child->gender) === 'male')>Male</option>
                        <option value="female" @selected(old('gender', $child->gender) === 'female')>Female</option>
                        <option value="other" @selected(old('gender', $child->gender) === 'other')>Other</option>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Photo</label>
                    <input type="file" name="photo" class="form-control" accept="image/*,.heic,.heif" data-photo-input data-preview-target="child-photo-preview">
                    @if ($photoUrl)
                        <a class="d-inline-flex mt-2 small" href="{{ $photoUrl }}" target="_blank" rel="noopener">Open current photo</a>
                    @endif
                </div>
                <div class="col-md-6">
                    <label class="form-label">Photo preview</label>
                    <div class="child-photo-preview" id="child-photo-preview">
                        @if ($photoUrl)
                            <img src="{{ $photoUrl }}" alt="Child photo preview" class="child-photo-preview-image">
                            <span class="d-none">Upload a photo</span>
                        @else
                            <img src="" alt="Child photo preview" class="d-none">
                            <span>Upload a photo</span>
                        @endif
                    </div>
                </div>
                <div class="col-md-6">
                    <label class="form-label">First language</label>
                    <input type="text" name="first_language" class="form-control" value="{{ old('first_language', $child->first_language) }}">
                </div>
                <div class="col-md-6">
                    <label class="form-label">Second language</label>
                    <input type="text" name="second_language" class="form-control" value="{{ old('second_language', $child->second_language) }}">
                </div>
                <div class="col-12">
                    @include('children.partials.about_child_details')
                </div>
                @include('children.partials.parent_guardian_details')
            </div>
        </section>

        <section class="parent-form-section">
            <div class="section-header">
                <div>
                    <h2 class="section-title">Parents Or Guardians</h2>
                    <p class="section-subtitle">Primary parent, guardian, and emergency contact details.</p>
                </div>
            </div>
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label">Parent name</label>
                    <input type="text" name="parent_name" class="form-control" value="{{ old('parent_name', $child->parent_name) }}">
                </div>
                <div class="col-md-6">
                    <label class="form-label">Title</label>
                    <input type="text" name="parent_title" class="form-control" value="{{ old('parent_title', $child->parent_title) }}">
                </div>
                <div class="col-md-6">
                    <label class="form-label">Email</label>
                    <input type="email" name="parent_email" class="form-control @error('parent_email') is-invalid @enderror" value="{{ old('parent_email', $child->parent_email) }}">
                    @error('parent_email')<span class="invalid-feedback">{{ $message }}</span>@enderror
                </div>
                <div class="col-md-6">
                    <label class="form-label">Street address</label>
                    <input type="text" name="parent_address" class="form-control" value="{{ old('parent_address', $child->parent_address) }}">
                </div>
                <div class="col-md-6">
                    <label class="form-label">Relationship to child</label>
                    <select name="parent_relationship" class="form-select">
                        <option value="">Select relationship</option>
                        <option value="mother" @selected(old('parent_relationship', $child->parent_relationship) === 'mother')>Mother</option>
                        <option value="father" @selected(old('parent_relationship', $child->parent_relationship) === 'father')>Father</option>
                        <option value="guardian" @selected(old('parent_relationship', $child->parent_relationship) === 'guardian')>Guardian</option>
                        <option value="other" @selected(old('parent_relationship', $child->parent_relationship) === 'other')>Other</option>
                    </select>
                </div>
                <div class="col-md-6 phone-section">
                    <label class="form-label">Parent phone</label>
                    <div class="input-group">
                        <select name="parent_phone_prefix" class="form-select" style="max-width: 110px;" id="parent_prefix">
                            @foreach ($countries as $country)
                                <option value="+{{ $country->phonecode }}" @selected(old('parent_phone_prefix', $child->parent_phone_prefix ?? '+44') === '+' . $country->phonecode)>+{{ $country->phonecode }}</option>
                            @endforeach
                        </select>
                        <input type="text" name="parent_phone" id="parent_phone" class="form-control" value="{{ old('parent_phone', $child->parent_phone ?? '') }}">
                    </div>
                    <input type="hidden" name="parent_receives_text_messages" value="0">
                    <div class="form-check mt-2">
                        <input class="form-check-input" type="checkbox" id="parentReceivesTextMessages"
                            name="parent_receives_text_messages" value="1"
                            @checked(old('parent_receives_text_messages', $child->parent_receives_text_messages))>
                        <label class="form-check-label" for="parentReceivesTextMessages">I can receive text messages on this number</label>
                    </div>
                </div>
                <div class="col-12">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" id="parentEmergency" name="parent_is_emergency_contact" value="1" @checked(old('parent_is_emergency_contact', $child->parent_is_emergency_contact))>
                        <label class="form-check-label" for="parentEmergency">Primary parent or guardian is an emergency contact</label>
                    </div>
                </div>
            </div>
        </section>

        <section class="parent-form-section">
            <div class="section-header">
                <div>
                    <h2 class="section-title">Collection</h2>
                    <p class="section-subtitle">Adults authorised to collect the child.</p>
                </div>
            </div>
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label">Collector name</label>
                    <input type="text" name="collection_name" class="form-control" value="{{ old('collection_name', $child->collection_name) }}">
                </div>
                <div class="col-md-6">
                    <label class="form-label">Relationship to child</label>
                    <input type="text" name="collection_relationship" class="form-control" value="{{ old('collection_relationship', $child->collection_relationship) }}">
                </div>
                <div class="col-md-6">
                    <label class="form-label">Phone number</label>
                    <input type="text" name="collection_phone" class="form-control" value="{{ old('collection_phone', $child->collection_phone) }}">
                </div>
                <div class="col-md-6">
                    <label class="form-label">Street address</label>
                    <input type="text" name="collection_address" class="form-control" value="{{ old('collection_address', $child->collection_address) }}">
                </div>
                <div class="col-md-6">
                    <label class="form-label">Collector photo</label>
                    <input type="file" name="collection_photo" class="form-control" accept="image/*,.heic,.heif" data-photo-input data-preview-target="collection-photo-preview">
                    @if ($collectionPhotoUrl)
                        <a class="d-inline-flex mt-2 small" href="{{ $collectionPhotoUrl }}" target="_blank" rel="noopener">Open current collector photo</a>
                    @endif
                </div>
                <div class="col-md-6">
                    <label class="form-label">Collector photo preview</label>
                    <div class="child-photo-preview" id="collection-photo-preview">
                        @if ($collectionPhotoUrl)
                            <img src="{{ $collectionPhotoUrl }}" alt="Collection photo preview" class="child-photo-preview-image">
                            <span class="d-none">Upload a photo</span>
                        @else
                            <img src="" alt="Collection photo preview" class="d-none">
                            <span>Upload a photo</span>
                        @endif
                    </div>
                </div>
                <div class="col-12">
                    <div class="form-check mb-2">
                        <input class="form-check-input" type="checkbox" id="collectionUseWeekdays" name="collection_use_weekdays" value="1" @checked(old('collection_use_weekdays', $child->collection_use_weekdays))>
                        <label class="form-check-label" for="collectionUseWeekdays">Collection permission applies on selected weekdays</label>
                    </div>
                    <div class="day-grid">
                        @foreach (['mon' => 'Mon', 'tue' => 'Tue', 'wed' => 'Wed', 'thu' => 'Thu', 'fri' => 'Fri', 'sat' => 'Sat', 'sun' => 'Sun'] as $dayValue => $dayLabel)
                            <label class="day-chip">
                                <input type="checkbox" name="collection_weekdays[]" value="{{ $dayValue }}" @checked($selectedCollectionWeekdays->contains($dayValue))>
                                <span>{{ $dayLabel }}</span>
                            </label>
                        @endforeach
                    </div>
                </div>
                <div class="col-md-4">
                    <label class="form-label">From date</label>
                    <input type="date" name="collection_from_date" class="form-control" value="{{ old('collection_from_date', optional($child->collection_from_date)->format('Y-m-d')) }}">
                </div>
                <div class="col-md-4">
                    <label class="form-label">To date</label>
                    <input type="date" name="collection_to_date" class="form-control" value="{{ old('collection_to_date', optional($child->collection_to_date)->format('Y-m-d')) }}">
                </div>
                <div class="col-md-4">
                    <label class="form-label">Other date</label>
                    <input type="date" name="collection_other_date" class="form-control" value="{{ old('collection_other_date', data_get($child->collection_other_dates ?? [], 0)) }}">
                </div>
                <div class="col-12">
                    <label class="form-label">Notes</label>
                    <textarea name="collection_notes" class="form-control" rows="3">{{ old('collection_notes', $child->collection_notes) }}</textarea>
                </div>
            </div>
        </section>

        <section class="parent-form-section">
            @include('children.partials.consent_permissions')
        </section>

        <section class="parent-form-section">
            @include('children.partials.getting_to_know')
        </section>

        <section class="parent-form-section">
            <div class="section-header">
                <div>
                    <h2 class="section-title">Doctor Details</h2>
                    <p class="section-subtitle">Primary medical contacts for the child.</p>
                </div>
            </div>
            <div data-doctor-list>
                @foreach ($doctorRows as $index => $doctor)
                    <div class="doctor-row row g-3">
                        <div class="col-md-6">
                            <label class="form-label">Name</label>
                            <input type="text" name="doctors[{{ $index }}][name]" class="form-control" value="{{ $doctor['name'] ?? '' }}">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Phone</label>
                            <input type="text" name="doctors[{{ $index }}][phone]" class="form-control" value="{{ $doctor['phone'] ?? '' }}">
                        </div>
                        <div class="col-12">
                            <label class="form-label">Street address</label>
                            <input type="text" name="doctors[{{ $index }}][address]" class="form-control" value="{{ $doctor['address'] ?? '' }}">
                        </div>
                        <div class="col-12">
                            <button type="button" class="btn btn-link text-danger p-0 doctor-remove {{ $index === 0 ? 'd-none' : '' }}">Remove doctor</button>
                        </div>
                    </div>
                @endforeach
            </div>
            <button type="button" class="btn btn-outline-primary btn-sm" data-add-doctor>Add another doctor</button>
        </section>

        <section class="parent-form-section">
            @include('children.partials.medical_health_details')
        </section>

        <section class="parent-form-section">
            <div class="section-header">
                <div>
                    <h2 class="section-title">Required ID And Documents</h2>
                    <p class="section-subtitle">Upload passport, birth certificate, and any other requested evidence.</p>
                </div>
            </div>
            <div class="mb-4">
                <label class="form-label">Child's passport or birth certificate</label>
                <input type="file" name="required_primary[]" class="form-control" multiple accept="image/*,.heic,.heif,application/pdf">
                @if ($primaryRequired && $primaryRequired->files->isNotEmpty())
                    <div class="attachment-grid mt-3">
                        @foreach ($primaryRequired->files as $file)
                            @php
                                $fileUrl = $attachmentUrl($file->file_path);
                                $extension = strtolower(pathinfo($file->file_path, PATHINFO_EXTENSION));
                                $isImage = in_array($extension, ['jpg', 'jpeg', 'png', 'gif', 'webp'], true);
                            @endphp
                            <a class="attachment-box" href="{{ $fileUrl }}" target="_blank" rel="noopener">
                                @if ($isImage)
                                    <img src="{{ $fileUrl }}" alt="Attachment preview">
                                @else
                                    <div class="attachment-icon">PDF</div>
                                @endif
                                <span class="attachment-name">{{ $file->original_name ?? basename($file->file_path) }}</span>
                            </a>
                        @endforeach
                    </div>
                @endif
            </div>

            @foreach ($otherRequiredItems as $index => $item)
                <div class="mb-4">
                    <input type="hidden" name="required_items[{{ $index }}][id]" value="{{ $item->id }}">
                    <input type="hidden" name="required_items[{{ $index }}][name]" value="{{ $item->name }}">
                    <label class="form-label">{{ $item->name }}</label>
                    <input type="file" name="required_items[{{ $index }}][files][]" class="form-control" multiple accept="image/*,.heic,.heif,application/pdf">
                    @if ($item->files->isNotEmpty())
                        <div class="attachment-grid mt-3">
                            @foreach ($item->files as $file)
                                @php
                                    $fileUrl = $attachmentUrl($file->file_path);
                                    $extension = strtolower(pathinfo($file->file_path, PATHINFO_EXTENSION));
                                    $isImage = in_array($extension, ['jpg', 'jpeg', 'png', 'gif', 'webp'], true);
                                @endphp
                                <a class="attachment-box" href="{{ $fileUrl }}" target="_blank" rel="noopener">
                                    @if ($isImage)
                                        <img src="{{ $fileUrl }}" alt="Attachment preview">
                                    @else
                                        <div class="attachment-icon">PDF</div>
                                    @endif
                                    <span class="attachment-name">{{ $file->original_name ?? basename($file->file_path) }}</span>
                                </a>
                            @endforeach
                        </div>
                    @endif
                </div>
            @endforeach

            <div class="row g-3">
                @for ($slot = 0; $slot < 3; $slot++)
                    @php $index = $otherRequiredItems->count() + $slot; @endphp
                    <div class="col-md-4">
                        <label class="form-label">Additional document name</label>
                        <input type="text" name="required_items[{{ $index }}][name]" class="form-control" placeholder="e.g. Visa, consent form">
                        <input type="file" name="required_items[{{ $index }}][files][]" class="form-control mt-2" multiple accept="image/*,.heic,.heif,application/pdf">
                    </div>
                @endfor
            </div>
        </section>

        <section class="parent-form-section">
            <div class="section-header">
                <div>
                    <h2 class="section-title">Booking</h2>
                    <p class="section-subtitle">Expected attendance pattern and booking period.</p>
                </div>
            </div>
            <div class="booking-grid">
                @foreach ([
                    ['booking_full_day', 'booking_full_day_days', 'Full Day Care'],
                    ['booking_morning', 'booking_morning_days', 'Mornings Only'],
                    ['booking_afternoon', 'booking_afternoon_days', 'Afternoons Only'],
                ] as [$flag, $daysName, $label])
                    <div class="booking-row">
                        <div class="form-check booking-label">
                            <input class="form-check-input" type="checkbox" id="{{ $flag }}" name="{{ $flag }}" value="1" @checked(old($flag, $child->{$flag}))>
                            <label class="form-check-label" for="{{ $flag }}">{{ $label }}</label>
                        </div>
                        <div class="booking-days">
                            @foreach (['mon' => 'Mon', 'tue' => 'Tue', 'wed' => 'Wed', 'thu' => 'Thu', 'fri' => 'Fri'] as $dayValue => $dayLabel)
                                <label class="form-check booking-day">
                                    <input class="form-check-input" type="checkbox" name="{{ $daysName }}[]" value="{{ $dayValue }}" @checked(in_array($dayValue, old($daysName, $child->{$daysName} ?? []), true))>
                                    <span class="form-check-label">{{ $dayLabel }}</span>
                                </label>
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </div>
            <div class="row g-3 mt-3">
                <div class="col-md-6">
                    <label class="form-label">Anticipated booking period from</label>
                    <input type="date" name="booking_period_from" class="form-control" value="{{ old('booking_period_from', optional($child->booking_period_from)->format('Y-m-d')) }}">
                </div>
                <div class="col-md-6">
                    <label class="form-label">Anticipated booking period to</label>
                    <input type="date" name="booking_period_to" class="form-control" value="{{ old('booking_period_to', optional($child->booking_period_to)->format('Y-m-d')) }}">
                </div>
            </div>
        </section>

        <div class="parent-form-actions">
            <button type="submit" class="btn btn-primary btn-lg">Submit profile</button>
        </div>
    </form>
</main>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/js/bootstrap.bundle.min.js" crossorigin="anonymous"></script>
<script>
document.addEventListener('DOMContentLoaded', () => {
    const calculateAge = (dateOfBirth) => {
        if (!dateOfBirth) return '';
        const today = new Date();
        const birthDate = new Date(dateOfBirth);
        let years = today.getFullYear() - birthDate.getFullYear();
        let months = today.getMonth() - birthDate.getMonth();
        if (months < 0) { years--; months += 12; }
        let value = '';
        if (years > 0) value += years + ' year' + (years > 1 ? 's' : '');
        if (months > 0) value += (value ? ', ' : '') + months + ' month' + (months > 1 ? 's' : '');
        if (!value && today >= birthDate) {
            const days = Math.floor((today - birthDate) / 86400000);
            value = days + ' day' + (days === 1 ? '' : 's');
        }
        return value;
    };

    const dobInput = document.getElementById('date_of_birth');
    const ageInput = document.getElementById('age');
    if (dobInput && ageInput) {
        const syncAge = () => { ageInput.value = calculateAge(dobInput.value); };
        dobInput.addEventListener('change', syncAge);
        if (dobInput.value) syncAge();
    }

    document.querySelectorAll('[data-photo-input]').forEach((input) => {
        input.addEventListener('change', () => {
            const target = document.getElementById(input.dataset.previewTarget || '');
            if (!target || !input.files || !input.files[0]) return;
            const img = target.querySelector('img');
            const placeholder = target.querySelector('span');
            const url = URL.createObjectURL(input.files[0]);
            img.src = url;
            img.classList.remove('d-none');
            placeholder?.classList.add('d-none');
            img.onload = () => URL.revokeObjectURL(url);
        });
    });

    const bindDoctorRemove = (row) => {
        row.querySelector('.doctor-remove')?.addEventListener('click', () => row.remove());
    };

    const doctorList = document.querySelector('[data-doctor-list]');
    document.querySelectorAll('.doctor-row').forEach(bindDoctorRemove);
    document.querySelector('[data-add-doctor]')?.addEventListener('click', () => {
        if (!doctorList) return;
        const index = doctorList.querySelectorAll('.doctor-row').length;
        const row = document.createElement('div');
        row.className = 'doctor-row row g-3';
        row.innerHTML = `
            <div class="col-md-6"><label class="form-label">Name</label><input type="text" name="doctors[${index}][name]" class="form-control"></div>
            <div class="col-md-6"><label class="form-label">Phone</label><input type="text" name="doctors[${index}][phone]" class="form-control"></div>
            <div class="col-12"><label class="form-label">Street address</label><input type="text" name="doctors[${index}][address]" class="form-control"></div>
            <div class="col-12"><button type="button" class="btn btn-link text-danger p-0 doctor-remove">Remove doctor</button></div>`;
        doctorList.appendChild(row);
        bindDoctorRemove(row);
    });

    const bindRepeatRemove = (row) => {
        row.querySelector('[data-repeat-remove]')?.addEventListener('click', () => row.remove());
    };
    document.querySelectorAll('[data-repeat-row]').forEach(bindRepeatRemove);

    const addRepeatRow = (listSelector, template) => {
        const list = document.querySelector(listSelector);
        if (!list) return;
        const index = list.querySelectorAll('[data-repeat-row]').length;
        const wrapper = document.createElement('div');
        wrapper.innerHTML = template(index).trim();
        const row = wrapper.firstElementChild;
        list.appendChild(row);
        bindRepeatRemove(row);
    };

    const allergyTemplate = (index) => `
        <div class="repeat-card" data-repeat-row>
            <div class="repeat-card-header"><strong>Allergy</strong><button type="button" class="btn btn-link text-danger p-0" data-repeat-remove>Remove</button></div>
            <div class="row g-3">
                <div class="col-md-6"><label class="form-label">Allergy name</label><input type="text" name="allergies[${index}][name]" class="form-control"></div>
                <div class="col-md-3"><label class="form-label">Type</label><select name="allergies[${index}][type]" class="form-select"><option value="">Select</option><option value="food">Food</option><option value="medication">Medication</option><option value="environmental">Environmental</option><option value="other">Other</option></select></div>
                <div class="col-md-3"><label class="form-label">Severity</label><select name="allergies[${index}][severity]" class="form-select"><option value="">Select</option><option value="mild">Mild</option><option value="moderate">Moderate</option><option value="severe">Severe</option></select></div>
                <div class="col-12"><label class="form-label">Symptoms</label><textarea name="allergies[${index}][symptoms]" class="form-control" rows="2"></textarea></div>
                <div class="col-md-6 d-flex flex-column gap-2"><div class="form-check"><input class="form-check-input" type="checkbox" name="allergies[${index}][emergency_treatment_required]" value="1"><label class="form-check-label">Emergency treatment required</label></div><div class="form-check"><input class="form-check-input" type="checkbox" name="allergies[${index}][epipen_required]" value="1"><label class="form-check-label">EpiPen required</label></div></div>
                <div class="col-md-6"><label class="form-label">Allergy action plan upload</label><input type="hidden" name="allergies[${index}][action_plan_path]"><input type="file" name="allergies[${index}][action_plan_upload]" class="form-control" accept="image/*,.heic,.heif,application/pdf"></div>
            </div>
        </div>`;

    const conditionTemplate = (index) => `
        <div class="repeat-card" data-repeat-row>
            <div class="repeat-card-header"><strong>Medical condition</strong><button type="button" class="btn btn-link text-danger p-0" data-repeat-remove>Remove</button></div>
            <div class="row g-3">
                <div class="col-md-6"><label class="form-label">Condition name</label><input type="text" name="medical_conditions[${index}][name]" class="form-control"></div>
                <div class="col-md-6"><label class="form-label">Date diagnosed</label><input type="date" name="medical_conditions[${index}][date_diagnosed]" class="form-control"></div>
                <div class="col-12"><div class="form-check"><input class="form-check-input" type="checkbox" name="medical_conditions[${index}][medication_required]" value="1"><label class="form-check-label">Medication required</label></div></div>
                <div class="col-md-6"><label class="form-label">Medication details</label><textarea name="medical_conditions[${index}][medication_details]" class="form-control" rows="3"></textarea></div>
                <div class="col-md-6"><label class="form-label">Emergency care plan upload</label><input type="hidden" name="medical_conditions[${index}][emergency_care_plan_path]"><input type="file" name="medical_conditions[${index}][emergency_care_plan_upload]" class="form-control" accept="image/*,.heic,.heif,application/pdf"></div>
            </div>
        </div>`;

    const medicationTemplate = (index) => `
        <div class="repeat-card" data-repeat-row>
            <div class="repeat-card-header"><strong>Medication</strong><button type="button" class="btn btn-link text-danger p-0" data-repeat-remove>Remove</button></div>
            <div class="row g-3">
                <div class="col-md-6"><label class="form-label">Medication name</label><input type="text" name="medications[${index}][name]" class="form-control"></div>
                <div class="col-md-6"><label class="form-label">Dosage</label><input type="text" name="medications[${index}][dosage]" class="form-control"></div>
                <div class="col-md-6"><label class="form-label">Frequency</label><input type="text" name="medications[${index}][frequency]" class="form-control"></div>
                <div class="col-md-6"><label class="form-label">Administration instructions</label><textarea name="medications[${index}][instructions]" class="form-control" rows="3"></textarea></div>
            </div>
        </div>`;

    const professionalTemplate = (index) => `
        <div class="repeat-card" data-repeat-row>
            <div class="repeat-card-header"><strong>Professional</strong><button type="button" class="btn btn-link text-danger p-0" data-repeat-remove>Remove</button></div>
            <div class="row g-3">
                <div class="col-md-6"><label class="form-label">Professional type</label><select name="healthcare_professionals[${index}][role]" class="form-select"><option value="">Select</option><option value="GP">GP</option><option value="Speech and Language Therapist">Speech and Language Therapist</option><option value="Occupational Therapist">Occupational Therapist</option><option value="Health Visitor">Health Visitor</option><option value="Social Worker">Social Worker</option><option value="Other">Other</option></select></div>
                <div class="col-md-6"><label class="form-label">Name</label><input type="text" name="healthcare_professionals[${index}][name]" class="form-control"></div>
                <div class="col-md-6"><label class="form-label">Phone</label><input type="text" name="healthcare_professionals[${index}][phone]" class="form-control"></div>
                <div class="col-md-6"><label class="form-label">Email</label><input type="email" name="healthcare_professionals[${index}][email]" class="form-control"></div>
                <div class="col-12"><label class="form-label">Notes</label><textarea name="healthcare_professionals[${index}][notes]" class="form-control" rows="2"></textarea></div>
            </div>
        </div>`;

    document.querySelector('[data-add-allergy]')?.addEventListener('click', () => addRepeatRow('[data-allergy-list]', allergyTemplate));
    document.querySelector('[data-add-condition]')?.addEventListener('click', () => addRepeatRow('[data-condition-list]', conditionTemplate));
    document.querySelector('[data-add-medication]')?.addEventListener('click', () => addRepeatRow('[data-medication-list]', medicationTemplate));
    document.querySelector('[data-add-professional]')?.addEventListener('click', () => addRepeatRow('[data-professional-list]', professionalTemplate));

    document.querySelector('form')?.addEventListener('submit', () => {
        ['parent_phone', 'emergency_phone'].forEach((id) => {
            const input = document.getElementById(id);
            if (input) input.value = input.value.replace(/\s/g, '');
        });
    });
});
</script>
</body>
</html>
