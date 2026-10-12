@extends('layouts.app')

@section('page_heading', 'Edit Child')

@section('content')
<style>
    .phone-section .input-group {
    border-radius: 0px !important;
    overflow: hidden;
    box-shadow: none !important;
}
</style>
    @php
        $selectedRoomId = old('room_id', $child->room_id);
        $photoUrl = $child->photo_path ? asset('public/' . $child->photo_path) : null;
        $collectionPhotoUrl = $child->collection_photo_path ? asset('public/' . $child->collection_photo_path) : null;
        $selectedCollectionWeekdays = collect(old('collection_weekdays', $child->collection_weekdays ?? []));
    @endphp
    <div class="container py-4">
        <div class="page-hero">
            <div>
                <span class="hero-tag">Children</span>
                <h1 class="display-6 fw-bold mb-2">Edit child</h1>
                <p class="text-muted mb-0">Update the child profile and room assignment.</p>
            </div>
        </div>

        <div class="section-card">
            <div class="section-header">
                <div>
                    <h2 class="section-title">Child profile</h2>
                    <p class="section-subtitle">Keep contact details up to date.</p>
                </div>
            </div>

            <form method="POST" action="{{ route('children.update', $child) }}" enctype="multipart/form-data">
                @csrf
                @method('PUT')
                <ul class="nav child-tabs" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active" id="tab-about" data-bs-toggle="tab" data-bs-target="#pane-about"
                            type="button" role="tab" aria-controls="pane-about" aria-selected="true">About the
                            child</button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="tab-parents" data-bs-toggle="tab" data-bs-target="#pane-parents"
                            type="button" role="tab" aria-controls="pane-parents" aria-selected="false">Parents or
                            guardians</button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="tab-collection" data-bs-toggle="tab" data-bs-target="#pane-collection"
                            type="button" role="tab" aria-controls="pane-collection"
                            aria-selected="false">Collection</button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="tab-getting-to-know" data-bs-toggle="tab"
                            data-bs-target="#pane-getting-to-know" type="button" role="tab"
                            aria-controls="pane-getting-to-know" aria-selected="false">Getting to know your child</button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="tab-medical" data-bs-toggle="tab" data-bs-target="#pane-medical"
                            type="button" role="tab" aria-controls="pane-medical" aria-selected="false">Medical &amp;
                            health</button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="tab-required" data-bs-toggle="tab" data-bs-target="#pane-required"
                            type="button" role="tab" aria-controls="pane-required" aria-selected="false">Required
                            items</button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="tab-booking" data-bs-toggle="tab" data-bs-target="#pane-booking"
                            type="button" role="tab" aria-controls="pane-booking"
                            aria-selected="false">Booking</button>
                    </li>
                </ul>

                <div class="tab-content child-tab-content">
                    <div class="tab-pane fade show active" id="pane-about" role="tabpanel" aria-labelledby="tab-about">
                        <div class="mb-4">
                            <div class="section-header">
                                <div>
                                    <h3 class="section-title">General details</h3>
                                    <p class="section-subtitle">Fill out the required fields. If not relevant, use “N/A”.
                                    </p>
                                </div>
                            </div>
                            <div class="row g-3">
                                <div class="col-lg-8">
                                    <div class="row g-3">
                                        <div class="col-md-6">
                                            <label class="form-label">Name *</label>
                                            <input type="text" name="name"
                                                class="form-control @error('name') is-invalid @enderror"
                                                value="{{ old('name', $child->name) }}" required>
                                            @error('name')
                                                <span class="invalid-feedback">{{ $message }}</span>
                                            @enderror
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label">Date of birth *</label>
                                            <input type="date" name="date_of_birth" id="date_of_birth"
                                                class="form-control @error('date_of_birth') is-invalid @enderror"
                                                value="{{ old('date_of_birth', optional($child->date_of_birth)->format('Y-m-d')) }}">
                                            @error('date_of_birth')
                                                <span class="invalid-feedback">{{ $message }}</span>
                                            @enderror
                                        </div>
                                        <!-- ✅ YEH NAYA FIELD ADD KAREIN (Age Field) -->
                                        <div class="col-md-6">
                                            <label class="form-label">Age</label>
                                            <input type="text" name="age" id="age"
                                                class="form-control @error('age') is-invalid @enderror"
                                                value="{{ old('age', $child->age ?? '') }}" readonly>
                                            @error('age')
                                                <span class="invalid-feedback">{{ $message }}</span>
                                            @enderror
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label">Country of birth *</label>
                                            <input type="text" name="country_of_birth" class="form-control"
                                                value="{{ old('country_of_birth', $child->country_of_birth) }}">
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
                                            <label class="form-label">Chick / Other ID</label>
                                            <input type="text" name="chick_other_id" class="form-control"
                                                value="{{ old('chick_other_id', $child->chick_other_id) }}">
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label">Chick / Other ID start date</label>
                                            <input type="date" name="chick_other_id_start" class="form-control"
                                                value="{{ old('chick_other_id_start', optional($child->chick_other_id_start)->format('Y-m-d')) }}">
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label">Chick / Other ID end date</label>
                                            <input type="date" name="chick_other_id_end" class="form-control"
                                                value="{{ old('chick_other_id_end', optional($child->chick_other_id_end)->format('Y-m-d')) }}">
                                        </div>
                                        <div class="col-md-6 d-flex align-items-end">
                                            <div class="form-check">
                                                <input class="form-check-input" type="checkbox" id="remindExpiry"
                                                    name="remind_chick_expiry" value="1"
                                                    @checked(old('remind_chick_expiry', $child->remind_chick_expiry))>
                                                <label class="form-check-label" for="remindExpiry">Remind me 30 days
                                                    before the expiry date.</label>
                                            </div>
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label">First language *</label>
                                            <input type="text" name="first_language" class="form-control"
                                                value="{{ old('first_language', $child->first_language) }}">
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label">Second language</label>
                                            <input type="text" name="second_language" class="form-control"
                                                value="{{ old('second_language', $child->second_language) }}">
                                        </div>
                                    </div>
                                </div>
                                <div class="col-lg-4">
                                    <div class="child-photo-panel">
                                        <div class="child-photo-preview" data-photo-preview>
                                            @if ($photoUrl)
                                                <img src="{{ $photoUrl }}" alt="Child photo"
                                                    class="child-photo-preview-image">
                                                <span class="d-none">Upload a photo</span>
                                            @else
                                                <img src="" alt="Child photo preview" class="d-none">
                                                <span>Upload a photo</span>
                                            @endif
                                        </div>
                                        <div class="mt-3">
                                            <input type="file" name="photo"
                                                class="form-control @error('photo') is-invalid @enderror"
                                                accept="image/*,.heic,.heif" data-photo-input>
                                            @error('photo')
                                                <span class="invalid-feedback">{{ $message }}</span>
                                            @enderror
                                            <div class="field-hint">JPG, PNG, or HEIC/HEIF up to 10MB.</div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <hr class="my-4">

                        <div class="mb-4">
                            <div class="section-header">
                                <div>
                                    <h3 class="section-title">Assign room</h3>
                                    <p class="section-subtitle">Choose where this child will be placed.</p>
                                </div>
                            </div>
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label">Select room *</label>
                                    <select name="room_id" class="form-select @error('room_id') is-invalid @enderror"
                                        required>
                                        <option value="" disabled @selected(!$selectedRoomId)>Select room</option>
                                        @foreach ($rooms as $room)
                                            <option value="{{ $room->id }}" @selected($selectedRoomId == $room->id)>
                                                {{ $room->name }}</option>
                                        @endforeach
                                    </select>
                                    @error('room_id')
                                        <span class="invalid-feedback">{{ $message }}</span>
                                    @enderror
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="tab-pane fade" id="pane-parents" role="tabpanel" aria-labelledby="tab-parents">
                        <div class="mb-4">
                            <div class="section-header">
                                <div>
                                    <h3 class="section-title">Parents or guardians</h3>
                                    <p class="section-subtitle">Invite parents and keep guardian details up to date.</p>
                                </div>
                            </div>
                            <p class="small text-muted mb-3">
                                When inviting parents/guardians, ensure the email is correct to avoid unintended access.
                                Save changes before moving to the next section.
                            </p>
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label">Name</label>
                                    <input type="text" name="parent_name"
                                        class="form-control @error('parent_name') is-invalid @enderror"
                                        value="{{ old('parent_name', $child->parent_name) }}">
                                    @error('parent_name')
                                        <span class="invalid-feedback">{{ $message }}</span>
                                    @enderror
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Title</label>
                                    <input type="text" name="parent_title"
                                        class="form-control @error('parent_title') is-invalid @enderror"
                                        value="{{ old('parent_title', $child->parent_title) }}">
                                    @error('parent_title')
                                        <span class="invalid-feedback">{{ $message }}</span>
                                    @enderror
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Email</label>
                                    <input type="email" name="parent_email"
                                        class="form-control @error('parent_email') is-invalid @enderror"
                                        value="{{ old('parent_email', $child->parent_email) }}">
                                    @error('parent_email')
                                        <span class="invalid-feedback">{{ $message }}</span>
                                    @enderror
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Street address</label>
                                    <input type="text" name="parent_address"
                                        class="form-control @error('parent_address') is-invalid @enderror"
                                        value="{{ old('parent_address', $child->parent_address) }}">
                                    @error('parent_address')
                                        <span class="invalid-feedback">{{ $message }}</span>
                                    @enderror
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Relationship to child</label>
                                    <select name="parent_relationship"
                                        class="form-select @error('parent_relationship') is-invalid @enderror">
                                        <option value="">Select relationship</option>
                                        <option value="mother" @selected(old('parent_relationship', $child->parent_relationship) === 'mother')>Mother</option>
                                        <option value="father" @selected(old('parent_relationship', $child->parent_relationship) === 'father')>Father</option>
                                        <option value="guardian" @selected(old('parent_relationship', $child->parent_relationship) === 'guardian')>Guardian</option>
                                        <option value="other" @selected(old('parent_relationship', $child->parent_relationship) === 'other')>Other</option>
                                    </select>
                                    @error('parent_relationship')
                                        <span class="invalid-feedback">{{ $message }}</span>
                                    @enderror
                                </div>
                                <div class="col-md-6 phone-section">
                                    <label class="form-label">Parent phone</label>
                                    <div class="input-group">
                                        <select name="parent_phone_prefix" class="form-select" style="max-width: 100px;"
                                            id="parent_prefix">
                                            @foreach ($countries as $country)
                                                <option value="+{{ $country->phonecode }}"
                                                    {{ old('parent_phone_prefix', $child->parent_phone_prefix ?? '') == '+' . $country->phonecode ? 'selected' : '' }}>
                                               +{{ $country->phonecode }}  - {{ $country->nicename }}
                                                </option>
                                            @endforeach
                                        </select>
                                        <input type="text" name="parent_phone" id="parent_phone"
                                            class="form-control @error('parent_phone') is-invalid @enderror"
                                            value="{{ old('parent_phone', $child->parent_phone ?? '') }}">
                                    </div>
                                    @error('parent_phone')
                                        <span class="invalid-feedback">{{ $message }}</span>
                                    @enderror
                                </div>
                                {{-- <div class="col-md-6 ">
                                    <label class="form-label">Emergency contact name</label>
                                    <input type="text" name="emergency_contact_name"
                                        class="form-control @error('emergency_contact_name') is-invalid @enderror"
                                        value="{{ old('emergency_contact_name', $child->emergency_contact_name ?? '') }}">
                                    @error('emergency_contact_name')
                                        <span class="invalid-feedback">{{ $message }}</span>
                                    @enderror
                                </div>
                                <div class="col-md-6 phone-section">
                                    <label class="form-label">Emergency contact phone</label>
                                    <div class="input-group">
                                        <select name="emergency_contact_phone_prefix" class="form-select"
                                            style="max-width: 100px;" id="emergency_prefix">
                                            @foreach ($countries as $country)
                                                <option value="+{{ $country->phonecode }}"
                                                    {{ old('emergency_contact_phone_prefix', $child->emergency_contact_phone_prefix ?? '') == '+' . $country->phonecode ? 'selected' : '' }}>
                                                  +{{ $country->phonecode }}  - {{ $country->nicename }}
                                                </option>
                                            @endforeach
                                        </select>
                                        <input type="text" name="emergency_contact_phone" id="emergency_phone"
                                            class="form-control @error('emergency_contact_phone') is-invalid @enderror"
                                            value="{{ old('emergency_contact_phone', $child->emergency_contact_phone ?? '') }}">
                                    </div>
                                    @error('emergency_contact_phone')
                                        <span class="invalid-feedback">{{ $message }}</span>
                                    @enderror
                                </div> --}}
                                <div class="col-12 d-flex flex-wrap gap-3 mt-2">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" id="inviteParent"
                                            name="invite_parent_app" value="1" @checked(old('invite_parent_app', $child->invite_parent_app))>
                                        <label class="form-check-label" for="inviteParent">Invite this parent/guardian to
                                            use the parents app</label>
                                    </div>
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" id="allowParentEdit"
                                            name="allow_parent_edit" value="1" @checked(old('allow_parent_edit', $child->allow_parent_edit))>
                                        <label class="form-check-label" for="allowParentEdit">Allow this parent/guardian
                                            to edit enrolment form</label>
                                    </div>
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" id="parentEmergency"
                                            name="parent_is_emergency_contact" value="1"
                                            @checked(old('parent_is_emergency_contact', $child->parent_is_emergency_contact))>
                                        <label class="form-check-label" for="parentEmergency">Set as emergency
                                            contact</label>
                                    </div>
                                </div>
                                <div class="col-12">
                                    <button type="button" class="btn btn-outline-primary btn-sm">Add another parent or
                                        guardian</button>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="tab-pane fade" id="pane-collection" role="tabpanel" aria-labelledby="tab-collection">
                        <div class="mb-4">
                            <div class="section-header">
                                <div>
                                    <h3 class="section-title">Collection details</h3>
                                    <p class="section-subtitle">Add trusted adults who can collect the child.</p>
                                </div>
                            </div>
                            <p class="small text-muted mb-3">
                                Parents consent is required for other people to collect your child. Save changes before
                                moving to the next section.
                            </p>
                            <div class="row g-3">
                                <div class="col-lg-8">
                                    <div class="row g-3">
                                        <div class="col-md-6">
                                            <label class="form-label">Name *</label>
                                            <input type="text" name="collection_name"
                                                class="form-control @error('collection_name') is-invalid @enderror"
                                                value="{{ old('collection_name', $child->collection_name) }}">
                                            @error('collection_name')
                                                <span class="invalid-feedback">{{ $message }}</span>
                                            @enderror
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label">Relationship to child *</label>
                                            <input type="text" name="collection_relationship"
                                                class="form-control @error('collection_relationship') is-invalid @enderror"
                                                value="{{ old('collection_relationship', $child->collection_relationship) }}">
                                            @error('collection_relationship')
                                                <span class="invalid-feedback">{{ $message }}</span>
                                            @enderror
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label">Phone number</label>
                                            <input type="text" name="collection_phone"
                                                class="form-control @error('collection_phone') is-invalid @enderror"
                                                value="{{ old('collection_phone', $child->collection_phone) }}">
                                            @error('collection_phone')
                                                <span class="invalid-feedback">{{ $message }}</span>
                                            @enderror
                                        </div>
                                        <div class="col-md-12">
                                            <label class="form-label">Street address *</label>
                                            <input type="text" name="collection_address"
                                                class="form-control @error('collection_address') is-invalid @enderror"
                                                value="{{ old('collection_address', $child->collection_address) }}">
                                            @error('collection_address')
                                                <span class="invalid-feedback">{{ $message }}</span>
                                            @enderror
                                        </div>
                                    </div>
                                </div>
                                <div class="col-lg-4">
                                    <div class="child-photo-panel">
                                        <div class="child-photo-preview" data-collection-preview>
                                            @if ($collectionPhotoUrl)
                                                <img src="{{ $collectionPhotoUrl }}" alt="Collection photo"
                                                    class="child-photo-preview-image">
                                                <span class="d-none">Upload image</span>
                                            @else
                                                <img src="" alt="Collection photo preview" class="d-none">
                                                <span>Upload image</span>
                                            @endif
                                        </div>
                                        <div class="mt-3">
                                            <input type="file" name="collection_photo"
                                                class="form-control @error('collection_photo') is-invalid @enderror"
                                                accept="image/*,.heic,.heif" data-collection-input>
                                            @error('collection_photo')
                                                <span class="invalid-feedback">{{ $message }}</span>
                                            @enderror
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="row g-3 mt-2">
                                <div class="col-12">
                                    <div class="form-check form-check-inline">
                                        <input class="form-check-input" type="radio" name="collection_use_weekdays"
                                            id="collectionWeekdays" value="1" @checked(old('collection_use_weekdays', $child->collection_use_weekdays ?? true))>
                                        <label class="form-check-label" for="collectionWeekdays">Weekdays</label>
                                    </div>
                                    <div class="form-check form-check-inline">
                                        <input class="form-check-input" type="radio" name="collection_use_weekdays"
                                            id="collectionDateRange" value="0" @checked(!old('collection_use_weekdays', $child->collection_use_weekdays ?? true))>
                                        <label class="form-check-label" for="collectionDateRange">From - To dates</label>
                                    </div>
                                </div>
                                <div class="col-12" data-collection-weekdays>
                                    <label class="form-label">Select days *</label>
                                    <div class="day-grid">
                                        @foreach ([['mon', 'M'], ['tue', 'T'], ['wed', 'W'], ['thu', 'T'], ['fri', 'F'], ['sat', 'S'], ['sun', 'S']] as [$value, $label])
                                            <label class="day-chip">
                                                <input type="checkbox" name="collection_weekdays[]"
                                                    value="{{ $value }}" @checked($selectedCollectionWeekdays->contains($value))>
                                                <span>{{ $label }}</span>
                                            </label>
                                        @endforeach
                                    </div>
                                </div>
                                <div class="col-md-6" data-collection-range>
                                    <label class="form-label">From date</label>
                                    <input type="date" name="collection_from_date"
                                        class="form-control @error('collection_from_date') is-invalid @enderror"
                                        value="{{ old('collection_from_date', optional($child->collection_from_date)->format('Y-m-d')) }}">
                                    @error('collection_from_date')
                                        <span class="invalid-feedback">{{ $message }}</span>
                                    @enderror
                                </div>
                                <div class="col-md-6" data-collection-range>
                                    <label class="form-label">To date</label>
                                    <input type="date" name="collection_to_date"
                                        class="form-control @error('collection_to_date') is-invalid @enderror"
                                        value="{{ old('collection_to_date', optional($child->collection_to_date)->format('Y-m-d')) }}">
                                    @error('collection_to_date')
                                        <span class="invalid-feedback">{{ $message }}</span>
                                    @enderror
                                </div>
                                <div class="col-md-6" data-collection-other-date>
                                    <label class="form-label">Select other dates</label>
                                    <input type="date" name="collection_other_date"
                                        class="form-control @error('collection_other_date') is-invalid @enderror"
                                        value="{{ old('collection_other_date', is_array($child->collection_other_dates) ? $child->collection_other_dates[0] ?? '' : '') }}">
                                    @error('collection_other_date')
                                        <span class="invalid-feedback">{{ $message }}</span>
                                    @enderror
                                </div>
                                <div class="col-md-12">
                                    <label class="form-label">Notes *</label>
                                    <input type="text" name="collection_notes"
                                        class="form-control @error('collection_notes') is-invalid @enderror"
                                        value="{{ old('collection_notes', $child->collection_notes) }}">
                                    @error('collection_notes')
                                        <span class="invalid-feedback">{{ $message }}</span>
                                    @enderror
                                </div>
                                <div class="col-12">
                                    <button type="button" class="btn btn-outline-primary btn-sm">Add another
                                        person</button>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="tab-pane fade" id="pane-getting-to-know" role="tabpanel"
                        aria-labelledby="tab-getting-to-know">
                        @php
                            $selectedFears = collect(old('child_fears', $child->child_fears ?? []));
                            $selectedEnjoys = collect(old('child_enjoys', $child->child_enjoys ?? []));
                            $defaultQuestions = [
                                'TV show',
                                'TV character',
                                'Video',
                                'Story book',
                                'Story book character',
                                'Nursery rhyme',
                                'Game',
                                'Song',
                                'Foods my child likes',
                                'Foods my child dislikes/will not eat',
                            ];
                            $existingQuestions = collect(
                                old('child_questions', $child->child_questions ?? []),
                            )->values();
                            $questionRows = $existingQuestions->isNotEmpty()
                                ? $existingQuestions
                                : collect($defaultQuestions)->map(function ($label) {
                                    return ['label' => $label, 'answer' => ''];
                                });
                        @endphp
                        <div class="mb-4">
                            <div class="section-header">
                                <div>
                                    <h3 class="section-title">Getting to know your child</h3>
                                    <p class="section-subtitle">Help educators understand preferences, routines, and
                                        comforts.</p>
                                </div>
                            </div>
                            <p class="small text-muted mb-3">
                                This section helps support staff plan activities and respond to your child's needs.
                            </p>

                            <div class="row g-3">
                                <div class="col-12">
                                    <label class="form-label">Is your child toilet trained?</label>
                                    <div class="d-flex gap-3">
                                        <div class="form-check">
                                            <input class="form-check-input" type="radio" name="child_toilet_trained"
                                                id="toiletYes" value="1" @checked(old('child_toilet_trained', $child->child_toilet_trained))>
                                            <label class="form-check-label" for="toiletYes">Yes</label>
                                        </div>
                                        <div class="form-check">
                                            <input class="form-check-input" type="radio" name="child_toilet_trained"
                                                id="toiletNo" value="0" @checked(!old('child_toilet_trained', $child->child_toilet_trained))>
                                            <label class="form-check-label" for="toiletNo">No</label>
                                        </div>
                                    </div>
                                </div>

                                <div class="col-12">
                                    <label class="form-label">Does your child have any fears or dislikes?</label>
                                    <div class="day-grid">
                                        @foreach (['loud noises', 'dogs', 'balloons', 'loud music', 'other fears'] as $fear)
                                            <label class="day-chip">
                                                <input type="checkbox" name="child_fears[]" value="{{ $fear }}"
                                                    @checked($selectedFears->contains($fear))>
                                                <span>{{ ucfirst($fear) }}</span>
                                            </label>
                                        @endforeach
                                    </div>
                                </div>

                                <div class="col-12">
                                    <label class="form-label">Does your child enjoy?</label>
                                    <div class="day-grid">
                                        @foreach (['painting', 'singing', 'dancing', 'outside play', 'other hobbies'] as $enjoy)
                                            <label class="day-chip">
                                                <input type="checkbox" name="child_enjoys[]" value="{{ $enjoy }}"
                                                    @checked($selectedEnjoys->contains($enjoy))>
                                                <span>{{ ucfirst($enjoy) }}</span>
                                            </label>
                                        @endforeach
                                    </div>
                                </div>

                                <div class="col-12">
                                    <label class="form-label">Please answer the questions below:</label>
                                    <div class="question-list" data-question-list>
                                        @foreach ($questionRows as $index => $question)
                                            <div class="question-row">
                                                <input type="text" class="form-control"
                                                    name="child_questions[{{ $index }}][label]"
                                                    value="{{ $question['label'] ?? '' }}" placeholder="Question">
                                                <input type="text" class="form-control"
                                                    name="child_questions[{{ $index }}][answer]"
                                                    value="{{ $question['answer'] ?? '' }}" placeholder="Answer">
                                                <button type="button"
                                                    class="btn btn-link text-danger p-0 question-remove"
                                                    aria-label="Remove question">×</button>
                                            </div>
                                        @endforeach
                                    </div>
                                    <button type="button" class="btn btn-outline-primary btn-sm mt-3"
                                        data-add-question>Add another question</button>
                                </div>

                                <div class="col-12">
                                    <label class="form-label">Any other information you would like to share with us</label>
                                    <textarea name="child_additional_info" class="form-control" rows="3">{{ old('child_additional_info', $child->child_additional_info) }}</textarea>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="tab-pane fade" id="pane-medical" role="tabpanel" aria-labelledby="tab-medical">
                        @php
                            $doctorRows = collect(old('doctors', $child->doctors->toArray() ?? []));
                            if ($doctorRows->isEmpty()) {
                                $doctorRows = collect([['name' => '', 'phone' => '', 'address' => '']]);
                            }
                        @endphp
                        <div class="mb-4">
                            <div class="section-header">
                                <div>
                                    <h3 class="section-title">Doctor details</h3>
                                    <p class="section-subtitle">Add the primary medical contact for this child.</p>
                                </div>
                            </div>
                            <div class="row g-3" data-doctor-list>
                                @foreach ($doctorRows as $index => $doctor)
                                    <div class="doctor-row">
                                        <div class="col-md-6">
                                            <label class="form-label">Name *</label>
                                            <input type="text" name="doctors[{{ $index }}][name]"
                                                class="form-control" value="{{ $doctor['name'] ?? '' }}">
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label">Phone</label>
                                            <input type="text" name="doctors[{{ $index }}][phone]"
                                                class="form-control" value="{{ $doctor['phone'] ?? '' }}">
                                        </div>
                                        <div class="col-12">
                                            <label class="form-label">Street address *</label>
                                            <input type="text" name="doctors[{{ $index }}][address]"
                                                class="form-control" value="{{ $doctor['address'] ?? '' }}">
                                        </div>
                                        <div class="col-12">
                                            <button type="button"
                                                class="btn btn-link text-danger p-0 doctor-remove {{ $index === 0 ? 'd-none' : '' }}">Remove
                                                doctor</button>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                            <div class="mt-3">
                                <button type="button" class="btn btn-outline-primary btn-sm" data-add-doctor>Add another
                                    doctor</button>
                            </div>
                        </div>

                        <div class="mb-4">
                            <div class="section-header">
                                <div>
                                    <h3 class="section-title">Medical details</h3>
                                    <p class="section-subtitle">Provide information about immunisation, allergies, and
                                        risks.</p>
                                </div>
                            </div>
                            <div class="row g-3">
                                <div class="col-12">
                                    <label class="form-label">Has the child been immunised?</label>
                                    <div class="d-flex gap-3">
                                        <div class="form-check">
                                            <input class="form-check-input" type="radio" name="is_immunised"
                                                id="immunisedYes" value="1" @checked(old('is_immunised', $child->is_immunised))>
                                            <label class="form-check-label" for="immunisedYes">Yes</label>
                                        </div>
                                        <div class="form-check">
                                            <input class="form-check-input" type="radio" name="is_immunised"
                                                id="immunisedNo" value="0" @checked(!old('is_immunised', $child->is_immunised))>
                                            <label class="form-check-label" for="immunisedNo">No</label>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-12">
                                    <label class="form-label">Immunisation records signed by school staff?</label>
                                    <div class="d-flex gap-3">
                                        <div class="form-check">
                                            <input class="form-check-input" type="radio"
                                                name="immunisation_record_by_staff" id="immunisationYes" value="1"
                                                @checked(old('immunisation_record_by_staff', $child->immunisation_record_by_staff))>
                                            <label class="form-check-label" for="immunisationYes">Yes</label>
                                        </div>
                                        <div class="form-check">
                                            <input class="form-check-input" type="radio"
                                                name="immunisation_record_by_staff" id="immunisationNo" value="0"
                                                @checked(!old('immunisation_record_by_staff', $child->immunisation_record_by_staff))>
                                            <label class="form-check-label" for="immunisationNo">No</label>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-12">
                                    <label class="form-label">Has your child been diagnosed at risk of anaphylaxis?</label>
                                    <div class="d-flex gap-3">
                                        <div class="form-check">
                                            <input class="form-check-input" type="radio" name="anaphylaxis_risk"
                                                id="anaphylaxisYes" value="1" @checked(old('anaphylaxis_risk', $child->anaphylaxis_risk))>
                                            <label class="form-check-label" for="anaphylaxisYes">Yes</label>
                                        </div>
                                        <div class="form-check">
                                            <input class="form-check-input" type="radio" name="anaphylaxis_risk"
                                                id="anaphylaxisNo" value="0" @checked(!old('anaphylaxis_risk', $child->anaphylaxis_risk))>
                                            <label class="form-check-label" for="anaphylaxisNo">No</label>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-12">
                                    <label class="form-label">Does the child have any allergies or sensitivities?</label>
                                    <div class="d-flex gap-3">
                                        <div class="form-check">
                                            <input class="form-check-input" type="radio" name="has_allergies"
                                                id="allergiesYes" value="1" @checked(old('has_allergies', $child->has_allergies))>
                                            <label class="form-check-label" for="allergiesYes">Yes</label>
                                        </div>
                                        <div class="form-check">
                                            <input class="form-check-input" type="radio" name="has_allergies"
                                                id="allergiesNo" value="0" @checked(!old('has_allergies', $child->has_allergies))>
                                            <label class="form-check-label" for="allergiesNo">No</label>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-12">
                                    <label class="form-label">Does your child have any medical conditions or additional
                                        needs?</label>
                                    <div class="d-flex gap-3">
                                        <div class="form-check">
                                            <input class="form-check-input" type="radio" name="has_medical_conditions"
                                                id="medicalYes" value="1" @checked(old('has_medical_conditions', $child->has_medical_conditions))>
                                            <label class="form-check-label" for="medicalYes">Yes</label>
                                        </div>
                                        <div class="form-check">
                                            <input class="form-check-input" type="radio" name="has_medical_conditions"
                                                id="medicalNo" value="0" @checked(!old('has_medical_conditions', $child->has_medical_conditions))>
                                            <label class="form-check-label" for="medicalNo">No</label>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-12">
                                    <label class="form-label">Does your child have any dietary restrictions?</label>
                                    <div class="d-flex gap-3">
                                        <div class="form-check">
                                            <input class="form-check-input" type="radio"
                                                name="has_dietary_restrictions" id="dietaryYes" value="1"
                                                @checked(old('has_dietary_restrictions', $child->has_dietary_restrictions))>
                                            <label class="form-check-label" for="dietaryYes">Yes</label>
                                        </div>
                                        <div class="form-check">
                                            <input class="form-check-input" type="radio"
                                                name="has_dietary_restrictions" id="dietaryNo" value="0"
                                                @checked(!old('has_dietary_restrictions', $child->has_dietary_restrictions))>
                                            <label class="form-check-label" for="dietaryNo">No</label>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-12">
                                    <label class="form-label">Notes</label>
                                    <textarea name="medical_notes" class="form-control" rows="3">{{ old('medical_notes', $child->medical_notes) }}</textarea>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="tab-pane fade" id="pane-required" role="tabpanel" aria-labelledby="tab-required">
                        @php
                            $primaryRequired = $child->requiredItems->firstWhere('is_primary', true);
                            $otherRequiredItems = $child->requiredItems->where('is_primary', false)->values();
                        @endphp
                        <div class="mb-4">
                            <div class="section-header">
                                <div>
                                    <h3 class="section-title">Child's passport or birth certificate</h3>
                                    <p class="section-subtitle">Upload a supporting document for identity verification.</p>
                                </div>
                            </div>
                            <div class="row g-3">
                                <div class="col-md-4">
                                    <label class="form-label">Attachment</label>
                                    <div class="attachment-grid">
                                        <label class="attachment-box attachment-upload">
                                            <input type="file" name="required_primary[]" class="d-none"
                                                data-primary-input multiple accept="image/*,.heic,.heif,application/pdf">
                                            <span>+</span>
                                        </label>
                                        @if ($primaryRequired)
                                            @foreach ($primaryRequired->files as $file)
                                                @php
                                                    $fileUrl = asset('public/' . $file->file_path);
                                                    $extension = strtolower(
                                                        pathinfo($file->file_path, PATHINFO_EXTENSION),
                                                    );
                                                    $isImage = in_array(
                                                        $extension,
                                                        ['jpg', 'jpeg', 'png', 'gif', 'webp'],
                                                        true,
                                                    );
                                                @endphp
                                                <div class="attachment-box">
                                                    @if ($isImage)
                                                        <img src="{{ $fileUrl }}" alt="Attachment preview">
                                                    @else
                                                        <div class="attachment-icon">PDF</div>
                                                    @endif
                                                    <span
                                                        class="attachment-name">{{ $file->original_name ?? basename($file->file_path) }}</span>
                                                </div>
                                            @endforeach
                                        @endif
                                    </div>
                                </div>
                                <div class="col-md-8">
                                    <label class="form-label">Upload files</label>
                                    <input type="file" name="required_primary[]"
                                        class="form-control @error('required_primary') is-invalid @enderror"
                                        data-primary-input multiple accept="image/*,.heic,.heif,application/pdf">
                                    @error('required_primary')
                                        <span class="invalid-feedback">{{ $message }}</span>
                                    @enderror
                                    <div class="field-hint">Images (JPG/PNG/GIF/WEBP/HEIC/HEIF) or PDF up to 10MB.</div>
                                </div>
                            </div>
                        </div>

                        <div class="mb-4">
                            <div class="section-header">
                                <div>
                                    <h3 class="section-title">Other attachments</h3>
                                    <p class="section-subtitle">Add any additional required documents.</p>
                                </div>
                            </div>
                            <p class="small text-muted mb-3">
                                Enter the attachment name, press add section and then upload the file or image.
                            </p>
                            <div class="required-items-list" data-required-list>
                                @foreach ($otherRequiredItems as $index => $item)
                                    <div class="required-item-card">
                                        <div class="required-item-header">
                                            <strong>{{ $item->name }}</strong>
                                            <button type="button"
                                                class="btn btn-link text-danger p-0 required-remove">Remove this
                                                section</button>
                                        </div>
                                        <input type="hidden" name="required_items[{{ $index }}][id]"
                                            value="{{ $item->id }}">
                                        <input type="hidden" name="required_items[{{ $index }}][name]"
                                            value="{{ $item->name }}">
                                        <div class="attachment-grid">
                                            <label class="attachment-box attachment-upload">
                                                <input type="file" name="required_items[{{ $index }}][files][]"
                                                    class="d-none" multiple accept="image/*,.heic,.heif,application/pdf">
                                                <span>+</span>
                                            </label>
                                            @foreach ($item->files as $file)
                                                @php
                                                    $fileUrl = asset('public/' . $file->file_path);
                                                    $extension = strtolower(
                                                        pathinfo($file->file_path, PATHINFO_EXTENSION),
                                                    );
                                                    $isImage = in_array(
                                                        $extension,
                                                        ['jpg', 'jpeg', 'png', 'gif', 'webp'],
                                                        true,
                                                    );
                                                @endphp
                                                <div class="attachment-box">
                                                    @if ($isImage)
                                                        <img src="{{ $fileUrl }}" alt="Attachment preview">
                                                    @else
                                                        <div class="attachment-icon">PDF</div>
                                                    @endif
                                                    <span
                                                        class="attachment-name">{{ $file->original_name ?? basename($file->file_path) }}</span>
                                                </div>
                                            @endforeach
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                            <div class="mt-3 d-flex gap-2 align-items-center">
                                <input type="text" class="form-control" data-required-name
                                    placeholder="Attachment name">
                                <button type="button" class="btn btn-primary btn-sm" data-required-add>Add
                                    section</button>
                            </div>
                        </div>
                    </div>

                    <div class="tab-pane fade" id="pane-booking" role="tabpanel" aria-labelledby="tab-booking">
                        <div class="mb-4">
                            <div class="section-header">
                                <div>
                                    <h3 class="section-title">Type of booking</h3>
                                    <p class="section-subtitle">Please tick the days your child will attend.</p>
                                </div>
                            </div>
                            <div class="booking-grid">
                                <div class="booking-row" data-booking-row>
                                    <div class="form-check booking-label">
                                        <input class="form-check-input" type="checkbox" id="bookingFullDay"
                                            name="booking_full_day" value="1" @checked(old('booking_full_day', $child->booking_full_day))
                                            data-booking-toggle>
                                        <label class="form-check-label" for="bookingFullDay">Full Day Care</label>
                                    </div>
                                    <div class="booking-days">
                                        @foreach (['mon' => 'Mon', 'tue' => 'Tue', 'wed' => 'Wed', 'thu' => 'Thu', 'fri' => 'Fri'] as $dayValue => $dayLabel)
                                            <label class="form-check booking-day">
                                                <input class="form-check-input" type="checkbox"
                                                    name="booking_full_day_days[]" value="{{ $dayValue }}"
                                                    @checked(in_array($dayValue, old('booking_full_day_days', $child->booking_full_day_days ?? []), true))>
                                                <span class="form-check-label">{{ $dayLabel }}</span>
                                            </label>
                                        @endforeach
                                    </div>
                                </div>
                                <div class="booking-row" data-booking-row>
                                    <div class="form-check booking-label">
                                        <input class="form-check-input" type="checkbox" id="bookingMorning"
                                            name="booking_morning" value="1" @checked(old('booking_morning', $child->booking_morning))
                                            data-booking-toggle>
                                        <label class="form-check-label" for="bookingMorning">Mornings Only</label>
                                    </div>
                                    <div class="booking-days">
                                        @foreach (['mon' => 'Mon', 'tue' => 'Tue', 'wed' => 'Wed', 'thu' => 'Thu', 'fri' => 'Fri'] as $dayValue => $dayLabel)
                                            <label class="form-check booking-day">
                                                <input class="form-check-input" type="checkbox"
                                                    name="booking_morning_days[]" value="{{ $dayValue }}"
                                                    @checked(in_array($dayValue, old('booking_morning_days', $child->booking_morning_days ?? []), true))>
                                                <span class="form-check-label">{{ $dayLabel }}</span>
                                            </label>
                                        @endforeach
                                    </div>
                                </div>
                                <div class="booking-row" data-booking-row>
                                    <div class="form-check booking-label">
                                        <input class="form-check-input" type="checkbox" id="bookingAfternoon"
                                            name="booking_afternoon" value="1" @checked(old('booking_afternoon', $child->booking_afternoon))
                                            data-booking-toggle>
                                        <label class="form-check-label" for="bookingAfternoon">Afternoons Only</label>
                                    </div>
                                    <div class="booking-days">
                                        @foreach (['mon' => 'Mon', 'tue' => 'Tue', 'wed' => 'Wed', 'thu' => 'Thu', 'fri' => 'Fri'] as $dayValue => $dayLabel)
                                            <label class="form-check booking-day">
                                                <input class="form-check-input" type="checkbox"
                                                    name="booking_afternoon_days[]" value="{{ $dayValue }}"
                                                    @checked(in_array($dayValue, old('booking_afternoon_days', $child->booking_afternoon_days ?? []), true))>
                                                <span class="form-check-label">{{ $dayLabel }}</span>
                                            </label>
                                        @endforeach
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="mb-4">
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label">Anticipated booking period</label>
                                    <input type="date" name="booking_period_from" class="form-control"
                                        value="{{ old('booking_period_from', optional($child->booking_period_from)->format('Y-m-d')) }}">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label">Anticipated booking period to</label>
                                    <input type="date" name="booking_period_to" class="form-control"
                                        value="{{ old('booking_period_to', optional($child->booking_period_to)->format('Y-m-d')) }}">
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="mt-4 d-flex gap-2">
                    <a class="btn btn-outline-secondary" href="{{ route('children.index') }}">Cancel</a>
                    <a class="btn btn-outline-secondary" href="{{ route('children.logs.today.download', $child) }}">Print logs</a>
                    <button type="submit" class="btn btn-primary">Update child</button>
                </div>
            </form>
        </div>
    </div>
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const input = document.querySelector('[data-photo-input]');
            const preview = document.querySelector('[data-photo-preview]');
            const collectionInput = document.querySelector('[data-collection-input]');
            const collectionPreview = document.querySelector('[data-collection-preview]');

            if (!input || !preview) {
                return;
            }

            const img = preview.querySelector('img');
            const placeholder = preview.querySelector('span');

            const updatePreview = (file) => {
                if (!file) {
                    return;
                }

                const url = URL.createObjectURL(file);
                img.src = url;
                img.classList.remove('d-none');
                if (placeholder) {
                    placeholder.classList.add('d-none');
                }
                img.onload = () => URL.revokeObjectURL(url);
            };

            input.addEventListener('change', () => {
                updatePreview(input.files && input.files[0] ? input.files[0] : null);
            });

            if (collectionInput && collectionPreview) {
                const collectionImg = collectionPreview.querySelector('img');
                const collectionPlaceholder = collectionPreview.querySelector('span');

                const updateCollection = (file) => {
                    if (!file) {
                        return;
                    }
                    const url = URL.createObjectURL(file);
                    collectionImg.src = url;
                    collectionImg.classList.remove('d-none');
                    if (collectionPlaceholder) {
                        collectionPlaceholder.classList.add('d-none');
                    }
                    collectionImg.onload = () => URL.revokeObjectURL(url);
                };

                collectionInput.addEventListener('change', () => {
                    updateCollection(collectionInput.files && collectionInput.files[0] ? collectionInput
                        .files[0] : null);
                });
            }

            const weekdayRadio = document.getElementById('collectionWeekdays');
            const rangeRadio = document.getElementById('collectionDateRange');
            const weekdaySection = document.querySelector('[data-collection-weekdays]');
            const rangeFields = document.querySelectorAll('[data-collection-range]');
            const otherDateField = document.querySelector('[data-collection-other-date]');

            const syncCollectionMode = () => {
                const useWeekdays = weekdayRadio && weekdayRadio.checked;
                const useRange = rangeRadio && rangeRadio.checked;
                if (weekdaySection) {
                    weekdaySection.classList.remove('d-none');
                }
                rangeFields.forEach((field) => {
                    field.classList.toggle('d-none', !useRange);
                });
                if (otherDateField) {
                    otherDateField.classList.toggle('d-none', useRange);
                }
            };

            if (weekdayRadio && rangeRadio) {
                syncCollectionMode();
                weekdayRadio.addEventListener('change', syncCollectionMode);
                rangeRadio.addEventListener('change', syncCollectionMode);
            }

            const questionList = document.querySelector('[data-question-list]');
            const addQuestionButton = document.querySelector('[data-add-question]');
            if (questionList && addQuestionButton) {
                const nextIndex = () => questionList.querySelectorAll('.question-row').length;

                const bindRemove = (row) => {
                    const removeButton = row.querySelector('.question-remove');
                    if (removeButton) {
                        removeButton.addEventListener('click', () => {
                            row.remove();
                        });
                    }
                };

                questionList.querySelectorAll('.question-row').forEach(bindRemove);

                addQuestionButton.addEventListener('click', () => {
                    const index = nextIndex();
                    const row = document.createElement('div');
                    row.className = 'question-row';
                    row.innerHTML = `
                    <input type="text" class="form-control" name="child_questions[${index}][label]" placeholder="Question">
                    <input type="text" class="form-control" name="child_questions[${index}][answer]" placeholder="Answer">
                    <button type="button" class="btn btn-link text-danger p-0 question-remove" aria-label="Remove question">×</button>
                `;
                    questionList.appendChild(row);
                    bindRemove(row);
                });
            }

            const doctorList = document.querySelector('[data-doctor-list]');
            const addDoctorButton = document.querySelector('[data-add-doctor]');
            if (doctorList && addDoctorButton) {
                const bindDoctorRemove = (row) => {
                    const removeButton = row.querySelector('.doctor-remove');
                    if (removeButton) {
                        removeButton.addEventListener('click', () => {
                            row.remove();
                        });
                    }
                };

                doctorList.querySelectorAll('.doctor-row').forEach(bindDoctorRemove);

                addDoctorButton.addEventListener('click', () => {
                    const index = doctorList.querySelectorAll('.doctor-row').length;
                    const row = document.createElement('div');
                    row.className = 'doctor-row';
                    row.innerHTML = `
                    <div class="col-md-6">
                        <label class="form-label">Name *</label>
                        <input type="text" name="doctors[${index}][name]" class="form-control">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Phone</label>
                        <input type="text" name="doctors[${index}][phone]" class="form-control">
                    </div>
                    <div class="col-12">
                        <label class="form-label">Street address *</label>
                        <input type="text" name="doctors[${index}][address]" class="form-control">
                    </div>
                    <div class="col-12">
                        <button type="button" class="btn btn-link text-danger p-0 doctor-remove">Remove doctor</button>
                    </div>
                `;
                    doctorList.appendChild(row);
                    bindDoctorRemove(row);
                });
            }

            const requiredList = document.querySelector('[data-required-list]');
            const requiredAdd = document.querySelector('[data-required-add]');
            const requiredNameInput = document.querySelector('[data-required-name]');
            const ensureInputId = (input) => {
                if (!input.dataset.inputId) {
                    input.dataset.inputId = `attachment-${Date.now()}-${Math.random().toString(16).slice(2)}`;
                }
                return input.dataset.inputId;
            };

            const renderTempAttachments = (input) => {
                const grid = input.closest('.attachment-grid');
                if (!grid) {
                    return;
                }
                const inputId = ensureInputId(input);
                grid.querySelectorAll(`.attachment-temp[data-input-id="${inputId}"]`).forEach((node) => node
                    .remove());
                Array.from(input.files || []).forEach((file) => {
                    const box = document.createElement('div');
                    box.className = 'attachment-box attachment-temp';
                    box.dataset.inputId = inputId;
                    const isImage = file.type.startsWith('image/');
                    if (isImage) {
                        const img = document.createElement('img');
                        img.src = URL.createObjectURL(file);
                        img.alt = file.name;
                        img.onload = () => URL.revokeObjectURL(img.src);
                        box.appendChild(img);
                    } else {
                        const icon = document.createElement('div');
                        icon.className = 'attachment-icon';
                        icon.textContent = 'PDF';
                        box.appendChild(icon);
                    }
                    const name = document.createElement('span');
                    name.className = 'attachment-name';
                    name.textContent = file.name;
                    box.appendChild(name);
                    grid.appendChild(box);
                });
            };

            const preserveUploadInput = (input) => {
                if (!input.files || input.files.length === 0) {
                    return;
                }
                const uploadLabel = input.closest('.attachment-upload');
                if (!uploadLabel) {
                    return;
                }
                const card = input.closest('.required-item-card') || input.closest('.mb-4');
                if (!card) {
                    return;
                }
                let hiddenContainer = card.querySelector('.attachment-hidden-inputs');
                if (!hiddenContainer) {
                    hiddenContainer = document.createElement('div');
                    hiddenContainer.className = 'attachment-hidden-inputs d-none';
                    card.appendChild(hiddenContainer);
                }
                hiddenContainer.appendChild(input);
                const freshInput = document.createElement('input');
                freshInput.type = 'file';
                freshInput.name = input.name;
                freshInput.className = input.className;
                freshInput.multiple = input.multiple;
                freshInput.accept = input.accept;
                uploadLabel.appendChild(freshInput);
                freshInput.addEventListener('change', () => {
                    renderTempAttachments(freshInput);
                    preserveUploadInput(freshInput);
                });
            };
            const bindRequiredRemove = (row) => {
                const removeButton = row.querySelector('.required-remove');
                if (removeButton) {
                    removeButton.addEventListener('click', () => {
                        row.remove();
                    });
                }
            };

            if (requiredList) {
                requiredList.querySelectorAll('.required-item-card').forEach(bindRequiredRemove);
            }

            if (requiredList && requiredAdd && requiredNameInput) {
                requiredAdd.addEventListener('click', () => {
                    const index = requiredList.querySelectorAll('.required-item-card').length;
                    const nameValue = (requiredNameInput.value || '').trim();
                    if (!nameValue) {
                        return;
                    }
                    const row = document.createElement('div');
                    row.className = 'required-item-card';
                    row.innerHTML = `
                    <div class="required-item-header">
                        <strong>${nameValue}</strong>
                        <button type="button" class="btn btn-link text-danger p-0 required-remove">Remove this section</button>
                    </div>
                    <input type="hidden" name="required_items[${index}][name]" value="${nameValue}">
                    <div class="attachment-grid">
                        <label class="attachment-box attachment-upload">
                            <input type="file" name="required_items[${index}][files][]" class="d-none" multiple accept="image/*,.heic,.heif,application/pdf">
                            <span>+</span>
                        </label>
                    </div>
                `;
                    requiredList.appendChild(row);
                    bindRequiredRemove(row);
                    row.querySelectorAll('input[type="file"]').forEach((input) => {
                        input.addEventListener('change', () => {
                            renderTempAttachments(input);
                            preserveUploadInput(input);
                        });
                    });
                    requiredNameInput.value = '';
                });
            }

            document.querySelectorAll('.attachment-grid input[type="file"]').forEach((input) => {
                input.addEventListener('change', () => {
                    renderTempAttachments(input);
                    preserveUploadInput(input);
                });
            });

            document.querySelectorAll('[data-booking-row]').forEach((row) => {
                const toggle = row.querySelector('[data-booking-toggle]');
                const dayInputs = row.querySelectorAll('.booking-days input[type="checkbox"]');
                if (!toggle) {
                    return;
                }
                const sync = () => {
                    const enabled = toggle.checked;
                    row.classList.toggle('is-disabled', !enabled);
                    dayInputs.forEach((input) => {
                        input.disabled = !enabled;
                        if (!enabled) {
                            input.checked = false;
                        }
                    });
                };
                toggle.addEventListener('change', sync);
                sync();
            });
        });
    </script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // ==========================================
            // 1. AGE AUTO-CALCULATION
            // ==========================================
            function calculateAge(dateOfBirth) {
                if (!dateOfBirth) return '';

                const today = new Date();
                const birthDate = new Date(dateOfBirth);

                if (isNaN(birthDate.getTime())) return '';

                let years = today.getFullYear() - birthDate.getFullYear();
                let months = today.getMonth() - birthDate.getMonth();

                if (months < 0) {
                    years--;
                    months += 12;
                }

                let ageString = '';
                if (years > 0) {
                    ageString += years + ' year' + (years > 1 ? 's' : '');
                }
                if (months > 0) {
                    if (ageString) ageString += ', ';
                    ageString += months + ' month' + (months > 1 ? 's' : '');
                }

                if (!ageString && dateOfBirth) {
                    const days = Math.floor((today - birthDate) / (1000 * 60 * 60 * 24));
                    if (days > 0) {
                        ageString = days + ' day' + (days > 1 ? 's' : '');
                    } else {
                        ageString = 'Less than 1 day';
                    }
                }

                return ageString;
            }

            const dobInput = document.getElementById('date_of_birth');
            const ageInput = document.getElementById('age');

            if (dobInput && ageInput) {
                dobInput.addEventListener('change', function() {
                    ageInput.value = calculateAge(this.value);
                });

                if (dobInput.value) {
                    ageInput.value = calculateAge(dobInput.value);
                }
            }

            // ==========================================
            // 2. PHONE NUMBER HANDLING - FIXED FOR +86
            // ==========================================

            // Helper function to extract only digits
            const getOnlyDigits = (str) => {
                return (str || '').replace(/[^\d]/g, '');
            };

            // Function to extract number WITHOUT the prefix digits
            const extractNumberFromFullPhone = (fullPhone, prefix) => {
                if (!fullPhone) return '';

                // Get only digits from full phone
                let allDigits = getOnlyDigits(fullPhone);
                // Get only digits from prefix (e.g., +86 -> 86)
                let prefixDigits = getOnlyDigits(prefix);

                // If the number starts with prefix digits, remove them
                if (prefixDigits && allDigits.startsWith(prefixDigits)) {
                    return allDigits.substring(prefixDigits.length);
                }

                return allDigits;
            };

            // ========== PARENT PHONE ==========
            const parentPrefixSelect = document.getElementById('parent_prefix');
            const parentPhoneInput = document.getElementById('parent_phone');

            if (parentPrefixSelect && parentPhoneInput) {
                // Get the stored value from database (e.g., +863217330326)
                let dbValue = parentPhoneInput.value.trim();
                let currentPrefix = parentPrefixSelect.value;

                // Extract only the number part (remove prefix digits)
                let numberOnly = extractNumberFromFullPhone(dbValue, currentPrefix);

                // Display ONLY the number (without any prefix)
                parentPhoneInput.value = numberOnly;

                // Store the number for reference
                let originalNumber = numberOnly;

                // When prefix changes - re-extract number if needed
                parentPrefixSelect.addEventListener('change', function() {
                    let newPrefix = this.value;
                    // If we have the original number, keep it
                    if (originalNumber) {
                        // No change needed - number field stays as is
                        parentPhoneInput.value = originalNumber;
                    }
                });

                // When user types in phone field - allow only digits
                parentPhoneInput.addEventListener('input', function() {
                    let currentValue = this.value;
                    // Keep only digits
                    let digitsOnly = getOnlyDigits(currentValue);
                    // Update the field with only digits
                    this.value = digitsOnly;
                    // Store the original number
                    originalNumber = digitsOnly;
                });

                // Before form submit - combine prefix + number
                const form = document.querySelector('form');
                if (form) {
                    // Remove any existing submit listener to avoid duplicates
                    form.removeEventListener('submit', parentPhoneSubmitHandler);
                    form.addEventListener('submit', parentPhoneSubmitHandler);
                }

                function parentPhoneSubmitHandler() {
                    let number = parentPhoneInput.value;
                    let prefix = parentPrefixSelect.value;
                    // Remove any non-digits from number
                    let cleanNumber = getOnlyDigits(number);
                    // Combine to save as +863217330326
                    parentPhoneInput.value = prefix + cleanNumber;
                }
            }

            // ========== EMERGENCY PHONE ==========
            const emergencyPrefixSelect = document.getElementById('emergency_prefix');
            const emergencyPhoneInput = document.getElementById('emergency_phone');

            if (emergencyPrefixSelect && emergencyPhoneInput) {
                let dbValue = emergencyPhoneInput.value.trim();
                let currentPrefix = emergencyPrefixSelect.value;

                let numberOnly = extractNumberFromFullPhone(dbValue, currentPrefix);

                // Display ONLY the number
                emergencyPhoneInput.value = numberOnly;

                let originalNumber = numberOnly;

                emergencyPrefixSelect.addEventListener('change', function() {
                    if (originalNumber) {
                        emergencyPhoneInput.value = originalNumber;
                    }
                });

                emergencyPhoneInput.addEventListener('input', function() {
                    let currentValue = this.value;
                    let digitsOnly = getOnlyDigits(currentValue);
                    this.value = digitsOnly;
                    originalNumber = digitsOnly;
                });

                const form = document.querySelector('form');
                if (form) {
                    form.removeEventListener('submit', emergencyPhoneSubmitHandler);
                    form.addEventListener('submit', emergencyPhoneSubmitHandler);
                }

                function emergencyPhoneSubmitHandler() {
                    let number = emergencyPhoneInput.value;
                    let prefix = emergencyPrefixSelect.value;
                    let cleanNumber = getOnlyDigits(number);
                    emergencyPhoneInput.value = prefix + cleanNumber;
                }
            }
        });
    </script>
@endsection
