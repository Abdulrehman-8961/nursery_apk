@php
    $guardianDetails = old('parent_guardian_details', $child->parent_guardian_details ?? []);
@endphp

<div class="col-12">
    <hr class="my-2">
    <div class="section-header mb-2">
        <div>
            <h3 class="section-title">Parent / Guardian Details</h3>
            <p class="section-subtitle">Mother, father, guardian, and emergency contact information.</p>
        </div>
    </div>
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
<div class="col-md-6">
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
        <select name="emergency_contact_phone_prefix" class="form-select" style="max-width: 100px;" id="emergency_prefix">
            @foreach ($countries as $country)
                <option value="+{{ $country->phonecode }}"
                    {{ old('emergency_contact_phone_prefix', $child->emergency_contact_phone_prefix ?? '+44') == '+' . $country->phonecode ? 'selected' : '' }}>
                    +{{ $country->phonecode }} - {{ $country->nicename }}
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
