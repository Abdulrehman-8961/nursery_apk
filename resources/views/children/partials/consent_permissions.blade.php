@php
    $consentPermissions = old('consent_permissions', $child->consent_permissions ?? []);
    $permissionOptions = [
        'local_outings' => 'Local outings and short walks',
        'wider_outings_transport' => 'Outings that require transport',
        'photos_internal' => 'Photos for internal nursery records',
        'photos_external' => 'Photos for displays, website, or social media',
        'observation_sharing' => 'Observation and learning evidence sharing',
        'emergency_medical_treatment' => 'Emergency medical treatment',
        'first_aid' => 'First aid treatment',
        'medication' => 'Medication administration when authorised',
        'sunscreen' => 'Sunscreen application',
        'nappy_cream' => 'Nappy cream or barrier cream application',
        'food_tasting' => 'Food tasting and cooking activities',
        'face_paint' => 'Face paint, messy play, or similar activity materials',
    ];
@endphp

<div class="mb-4">
    <div class="section-header">
        <div>
            <h3 class="section-title">Consent And Permissions</h3>
            <p class="section-subtitle">Record the parent permissions that support outings, care routines, photos, and Ofsted evidence.</p>
        </div>
    </div>

    <div class="row g-3">
        @foreach ($permissionOptions as $key => $label)
            <div class="col-md-6">
                <div class="form-check border rounded-3 p-3 ps-5 h-100">
                    <input type="hidden" name="consent_permissions[{{ $key }}]" value="0">
                    <input class="form-check-input" type="checkbox" id="consent_{{ $key }}"
                        name="consent_permissions[{{ $key }}]" value="1" @checked((bool) data_get($consentPermissions, $key))>
                    <label class="form-check-label fw-semibold" for="consent_{{ $key }}">{{ $label }}</label>
                </div>
            </div>
        @endforeach

        <div class="col-md-6">
            <label class="form-label">Signed by parent / guardian</label>
            <input type="text" name="consent_permissions[signed_by]" class="form-control"
                value="{{ data_get($consentPermissions, 'signed_by') }}">
        </div>
        <div class="col-md-6">
            <label class="form-label">Signed date</label>
            <input type="date" name="consent_permissions[signed_at]" class="form-control"
                value="{{ data_get($consentPermissions, 'signed_at') }}">
        </div>
        <div class="col-12">
            <label class="form-label">Permission notes</label>
            <textarea name="consent_permissions[notes]" class="form-control" rows="3">{{ data_get($consentPermissions, 'notes') }}</textarea>
        </div>
    </div>
</div>
