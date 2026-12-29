@extends('layouts.app')

@section('page_heading', 'Add Child')

@section('content')
<style>
    .phone-section .input-group {
    border-radius: 0px !important;
    overflow: hidden;
    box-shadow: none !important;
}
</style>
    @php
        $selectedRoomId = old('room_id', request('room_id'));
        $aboutChildDetails = old('about_child_details', []);
        $guardianDetails = old('parent_guardian_details', []);
    @endphp
    <div class="container">
        <div class="page-hero">
            <div>
                <span class="hero-tag">Children</span>
                <h1 class="display-6 fw-bold mb-2">Add child</h1>
                <p class="text-muted mb-0">Create a child profile and assign them to a room.</p>
            </div>
        </div>

        <div class="section-card">
            <div class="section-header">
                <div>
                    <h2 class="section-title">Child profile</h2>
                    <p class="section-subtitle">Capture essential details for the child and parents.</p>
                </div>
            </div>

            @if ($rooms->isEmpty())
                <div class="placeholder-box">
                    <p class="mb-2">No rooms available.</p>
                    <span class="text-muted small">Create a room before adding children.</span>
                    <div class="mt-3">
                        <a class="btn btn-outline-primary" href="{{ route('rooms.create') }}">Add room</a>
                    </div>
                </div>
            @else
                <form method="POST" action="{{ route('children.store') }}" enctype="multipart/form-data">
                    @csrf
                    <div class="mb-4">
                        <div class="section-header">
                            <div>
                                <h3 class="section-title">Child info</h3>
                                <p class="section-subtitle">Basic details and a photo for identification.</p>
                            </div>
                        </div>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label">Child name</label>
                                <input type="text" name="name"
                                    class="form-control @error('name') is-invalid @enderror" value="{{ old('name') }}"
                                    required>
                                @error('name')
                                    <span class="invalid-feedback">{{ $message }}</span>
                                @enderror
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Surname</label>
                                <input type="text" name="about_child_details[surname]" class="form-control"
                                    value="{{ data_get($aboutChildDetails, 'surname') }}">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Child's Hebrew name</label>
                                <input type="text" name="about_child_details[hebrew_name]" class="form-control"
                                    value="{{ data_get($aboutChildDetails, 'hebrew_name') }}">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label" for="date_of_birth">Date of birth *</label>
                                <input type="date" name="date_of_birth" id="date_of_birth" required max="{{ now()->toDateString() }}"
                                    class="form-control @error('date_of_birth') is-invalid @enderror"
                                    value="{{ old('date_of_birth') }}">
                                @error('date_of_birth')
                                    <span class="invalid-feedback">{{ $message }}</span>
                                @enderror
                            </div>
                            <!-- ✅ YEH NAYA FIELD ADD KAREIN (Age Field) -->
                            <div class="col-md-6">
                                <label class="form-label">Age</label>
                                <input type="text" name="age" id="age"
                                    class="form-control @error('age') is-invalid @enderror"
                                    value="{{ old('age', $child->age ?? '') }}" readonly
                                    placeholder="Auto-calculated from date of birth">
                                @error('age')
                                    <span class="invalid-feedback">{{ $message }}</span>
                                @enderror
                                <small class="text-muted">Age will be automatically calculated (e.g., "1 year, 2
                                    months")</small>
                            </div>
                            <!-- ✅ AGE FIELD END -->
                            <div class="col-md-6">
                                <label class="form-label">Photo</label>
                                <input type="file" name="photo"
                                    class="form-control @error('photo') is-invalid @enderror" accept="image/*,.heic,.heif"
                                    data-photo-input>
                                @error('photo')
                                    <span class="invalid-feedback">{{ $message }}</span>
                                @enderror
                                <div class="field-hint">JPG, PNG, or HEIC/HEIF up to 10MB.</div>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Preview</label>
                                <div class="child-photo-preview" data-photo-preview>
                                    <img src="" alt="Child photo preview" class="d-none">
                                    <span>Upload a photo</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <hr class="my-4">

                    <div class="mb-4">
                        <div class="section-header">
                            <div>
                                <h3 class="section-title">Assign Room</h3>
                                <p class="section-subtitle">Choose where this child will be placed.</p>
                            </div>
                        </div>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label">Room</label>
                                <select name="room_id" class="form-select @error('room_id') is-invalid @enderror" required>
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

                    <hr class="my-4">

                    <div class="mb-4">
                        <div class="section-header">
                            <div>
                                <h3 class="section-title">Parent Details</h3>
                                <p class="section-subtitle">Primary contact and emergency information.</p>
                            </div>
                        </div>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label">Parent name</label>
                                <input type="text" name="parent_name"
                                    class="form-control @error('parent_name') is-invalid @enderror"
                                    value="{{ old('parent_name') }}">
                                @error('parent_name')
                                    <span class="invalid-feedback">{{ $message }}</span>
                                @enderror
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Parent email</label>
                                <input type="email" name="parent_email"
                                    class="form-control @error('parent_email') is-invalid @enderror"
                                    value="{{ old('parent_email') }}">
                                @error('parent_email')
                                    <span class="invalid-feedback">{{ $message }}</span>
                                @enderror
                            </div>
                            {{-- <div class="col-md-6">
                                <label class="form-label">Parent phone</label>
                                <div class="input-group">
                                    <select name="parent_phone_prefix" class="form-select" style="max-width: 90px;"
                                        id="parent_prefix">
                                        <option value="+92"
                                            {{ old('parent_phone_prefix', $child->parent_phone_prefix ?? '') == '+92' ? 'selected' : '' }}>
                                            +92</option>
                                        <option value="+34"
                                            {{ old('parent_phone_prefix', $child->parent_phone_prefix ?? '') == '+34' ? 'selected' : '' }}>
                                            +34</option>
                                        <option value="+1"
                                            {{ old('parent_phone_prefix', $child->parent_phone_prefix ?? '') == '+1' ? 'selected' : '' }}>
                                            +1</option>
                                        <option value="+44"
                                            {{ old('parent_phone_prefix', $child->parent_phone_prefix ?? '') == '+44' ? 'selected' : '' }}>
                                            +44</option>
                                        <option value="+61"
                                            {{ old('parent_phone_prefix', $child->parent_phone_prefix ?? '') == '+61' ? 'selected' : '' }}>
                                            +61</option>
                                        <option value="+86"
                                            {{ old('parent_phone_prefix', $child->parent_phone_prefix ?? '') == '+86' ? 'selected' : '' }}>
                                            +86</option>
                                        <option value="+91"
                                            {{ old('parent_phone_prefix', $child->parent_phone_prefix ?? '') == '+91' ? 'selected' : '' }}>
                                            +91</option>
                                    </select>
                                    <input type="text" name="parent_phone" id="parent_phone"
                                        class="form-control @error('parent_phone') is-invalid @enderror"
                                        value="{{ old('parent_phone', $child->parent_phone ?? '') }}">
                                </div>
                                @error('parent_phone')
                                    <span class="invalid-feedback">{{ $message }}</span>
                                @enderror
                            </div> --}}
                            <div class="col-md-6 phone-section">
                                <label class="form-label">Parent phone</label>
                                <div class="input-group">
                                    <select name="parent_phone_prefix" class="form-select" style="max-width: 100px;"
                                        id="parent_prefix">
                                        {{-- <option value="">Select</option> --}}
                                        @foreach ($countries as $country)
                                        <option value="+{{ $country->phonecode }}"
    {{
        old(
            'parent_phone_prefix',
            $child->parent_phone_prefix ?? '+44'
        ) == '+' . $country->phonecode
            ? 'selected'
            : ''
    }}>
    +{{ $country->phonecode }} - {{ $country->nicename }}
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
                                @include('children.partials.text_message_toggle', ['name' => 'parent_receives_text_messages', 'id' => 'parentReceivesTextMessages', 'checked' => old('parent_receives_text_messages', $child->parent_receives_text_messages ?? true)])
                            </div>
                            <div class="col-12">
                                <hr class="my-2">
                                <h3 class="section-title">Parent / Guardian Details</h3>
                                <p class="section-subtitle">Mother, father, guardian, and emergency contact information.</p>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Mother's name</label>
                                <input type="text" name="parent_guardian_details[mother_name]" class="form-control"
                                    value="{{ data_get($guardianDetails, 'mother_name') }}">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Mother's NI number</label>
                                <input type="text" name="parent_guardian_details[mother_ni_number]" class="form-control"
                                    value="{{ data_get($guardianDetails, 'mother_ni_number') }}">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Mother's mobile number</label>
                                <input type="text" name="parent_guardian_details[mother_mobile]" class="form-control"
                                    value="{{ data_get($guardianDetails, 'mother_mobile') }}">
                                @include('children.partials.text_message_toggle', ['name' => 'parent_guardian_details[mother_receives_text_messages]', 'id' => 'motherReceivesTexts', 'checked' => (string) data_get($guardianDetails, 'mother_receives_text_messages', '1') !== '0'])
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Father's name</label>
                                <input type="text" name="parent_guardian_details[father_name]" class="form-control"
                                    value="{{ data_get($guardianDetails, 'father_name') }}">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Father's NI number</label>
                                <input type="text" name="parent_guardian_details[father_ni_number]" class="form-control"
                                    value="{{ data_get($guardianDetails, 'father_ni_number') }}">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Father's mobile number</label>
                                <input type="text" name="parent_guardian_details[father_mobile]" class="form-control"
                                    value="{{ data_get($guardianDetails, 'father_mobile') }}">
                                @include('children.partials.text_message_toggle', ['name' => 'parent_guardian_details[father_receives_text_messages]', 'id' => 'fatherReceivesTexts', 'checked' => (string) data_get($guardianDetails, 'father_receives_text_messages', '1') !== '0'])
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Guardian name</label>
                                <input type="text" name="parent_guardian_details[guardian_name]" class="form-control"
                                    value="{{ data_get($guardianDetails, 'guardian_name') }}">
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Guardian mobile number</label>
                                <input type="text" name="parent_guardian_details[guardian_mobile]" class="form-control"
                                    value="{{ data_get($guardianDetails, 'guardian_mobile') }}">
                                @include('children.partials.text_message_toggle', ['name' => 'parent_guardian_details[guardian_receives_text_messages]', 'id' => 'guardianReceivesTexts', 'checked' => (string) data_get($guardianDetails, 'guardian_receives_text_messages', '1') !== '0'])
                            </div>
                            <div class="col-md-6 ">
                                <label class="form-label">Emergency contact name</label>
                                <input type="text" name="emergency_contact_name"
                                    class="form-control @error('emergency_contact_name') is-invalid @enderror"
                                    value="{{ old('emergency_contact_name') }}">
                                @error('emergency_contact_name')
                                    <span class="invalid-feedback">{{ $message }}</span>
                                @enderror
                            </div>


                            <div class="col-md-6 phone-section">
                                <label class="form-label">Emergency contact phone</label>
                                <div class="input-group">
                                    <select name="emergency_contact_phone_prefix" class="form-select"
                                        style="max-width: 100px;" id="emergency_prefix">
                                        {{-- <option value="">Select</option>  --}}
                                        @foreach ($countries as $country)
                                          <option value="+{{ $country->phonecode }}"
    {{
        old(
            'emergency_contact_phone_prefix',
            $child->emergency_contact_phone_prefix ?? '+44'
        ) == '+' . $country->phonecode
            ? 'selected'
            : ''
    }}>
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
    @include('children.partials.text_message_toggle', ['name' => 'emergency_contact_receives_text_messages', 'id' => 'emergencyContactReceivesTextMessages', 'checked' => old('emergency_contact_receives_text_messages', $child->emergency_contact_receives_text_messages ?? true)])
                            </div>
                            <div class="col-12">
                                <label class="form-label">Parent address</label>
                                <input type="text" name="parent_address"
                                    class="form-control @error('parent_address') is-invalid @enderror"
                                    value="{{ old('parent_address') }}">
                                @error('parent_address')
                                    <span class="invalid-feedback">{{ $message }}</span>
                                @enderror
                            </div>
                        </div>
                    </div>
                    <div class="mt-4 d-flex gap-2">
                        <a class="btn btn-outline-secondary" href="{{ route('children.index') }}">Cancel</a>
                        <button type="submit" class="btn btn-primary">Save child</button>
                    </div>
                   <script>
document.addEventListener('DOMContentLoaded', function() {
    // Age calculation function
    function calculateAge(dateOfBirth) {
        if (!dateOfBirth) return '';
        const today = new Date();
        const birthDate = new Date(dateOfBirth);
        let years = today.getFullYear() - birthDate.getFullYear();
        let months = today.getMonth() - birthDate.getMonth();
        if (months < 0) { years--; months += 12; }
        let ageString = '';
        if (years > 0) ageString += years + ' year' + (years > 1 ? 's' : '');
        if (months > 0) ageString += (ageString ? ', ' : '') + months + ' month' + (months > 1 ? 's' : '');
        if (!ageString && dateOfBirth) {
            const days = Math.floor((today - birthDate) / (1000 * 60 * 60 * 24));
            ageString = days > 0 ? days + ' day' + (days > 1 ? 's' : '') : 'Less than 1 day';
        }
        return ageString;
    }
    
    const dobInput = document.getElementById('date_of_birth');
    const ageInput = document.getElementById('age');
    if (dobInput && ageInput) {
        dobInput.addEventListener('change', () => ageInput.value = calculateAge(dobInput.value));
        if (dobInput.value) ageInput.value = calculateAge(dobInput.value);
    }
    
    // Phone number handling - remove spaces before submit
    const parentPrefix = document.getElementById('parent_prefix');
    const parentPhone = document.getElementById('parent_phone');
    const emergencyPrefix = document.getElementById('emergency_prefix');
    const emergencyPhone = document.getElementById('emergency_phone');
    
    // Before form submit - clean the phone number (remove spaces)
    const form = document.querySelector('form');
    if (form) {
        form.addEventListener('submit', function() {
            if (parentPhone) {
                parentPhone.value = parentPhone.value.replace(/\s/g, '');
            }
            if (emergencyPhone) {
                emergencyPhone.value = emergencyPhone.value.replace(/\s/g, '');
            }
        });
    }
});
</script>
                </form>
            @endif
        </div>
    </div>
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const input = document.querySelector('[data-photo-input]');
            const preview = document.querySelector('[data-photo-preview]');

            if (!input || !preview) {
                return;
            }

            const img = preview.querySelector('img');
            const placeholder = preview.querySelector('span');

            const updatePreview = (file) => {
                if (!file) {
                    img.classList.add('d-none');
                    img.removeAttribute('src');
                    if (placeholder) {
                        placeholder.classList.remove('d-none');
                    }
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
        });
    </script>
@endsection
