@php
    $immunisationDates = old('immunisation_dates', $child->immunisation_dates ?? []);
    $allergyRows = collect(old('allergies', $child->allergies ?? []))->values();
    $conditionRows = collect(old('medical_conditions', $child->medical_conditions ?? []))->values();
    $dietary = old('dietary_requirements', $child->dietary_requirements ?? []);
    $selectedDietaryTypes = collect(data_get($dietary, 'types', []));
    $medicationRows = collect(old('medications', $child->medications ?? []))->values();
    $professionalRows = collect(old('healthcare_professionals', $child->healthcare_professionals ?? []))->values();
    $medicalAlerts = old('medical_alerts', $child->medical_alerts ?? []);
    $selectedAlertLocations = collect(data_get($medicalAlerts, 'locations', ['child_profile', 'attendance', 'meals', 'outings', 'emergency_contact_sheet']));
    $allergyRows = $allergyRows->isNotEmpty() ? $allergyRows : collect([[]]);
    $conditionRows = $conditionRows->isNotEmpty() ? $conditionRows : collect([[]]);
    $medicationRows = $medicationRows->isNotEmpty() ? $medicationRows : collect([[]]);
    $professionalRows = $professionalRows->isNotEmpty() ? $professionalRows : collect([[]]);
    $medicalUploadUrl = fn (?string $path) => $path ? \App\Support\Uploads::url($path) : null;
@endphp

<div class="mb-4">
    <div class="section-header">
        <div>
            <h3 class="section-title">Medical &amp; Health</h3>
            <p class="section-subtitle">Detailed health information, documents, alerts, and professional contacts.</p>
        </div>
    </div>

    <div class="accordion child-profile-accordion" id="medicalHealthAccordion">
        <div class="accordion-item">
            <h4 class="accordion-header" id="medical-immunisations-heading">
                <button class="accordion-button" type="button" data-bs-toggle="collapse" data-bs-target="#medical-immunisations" aria-expanded="true" aria-controls="medical-immunisations">
                    Immunisations
                </button>
            </h4>
            <div id="medical-immunisations" class="accordion-collapse collapse show" aria-labelledby="medical-immunisations-heading" data-bs-parent="#medicalHealthAccordion">
                <div class="accordion-body">
                    <div class="row g-3">
                        <div class="col-12">
                            <label class="form-label">Immunised?</label>
                            <div class="d-flex gap-3">
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="is_immunised" id="immunisedYes" value="1" @checked(old('is_immunised', $child->is_immunised))>
                                    <label class="form-check-label" for="immunisedYes">Yes</label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="is_immunised" id="immunisedNo" value="0" @checked(!old('is_immunised', $child->is_immunised))>
                                    <label class="form-check-label" for="immunisedNo">No</label>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Immunisation record upload</label>
                            <input type="file" name="immunisation_record_upload" class="form-control" accept="image/*,.heic,.heif,application/pdf">
                            @if ($child->immunisation_record_path)
                                <a class="d-inline-flex mt-2 small" href="{{ $medicalUploadUrl($child->immunisation_record_path) }}" target="_blank" rel="noopener">Open current record</a>
                            @endif
                        </div>
                        <div class="col-md-6">
                            <label class="form-label">Record checked by staff?</label>
                            <div class="d-flex gap-3">
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="immunisation_record_by_staff" id="immunisationYes" value="1" @checked(old('immunisation_record_by_staff', $child->immunisation_record_by_staff))>
                                    <label class="form-check-label" for="immunisationYes">Yes</label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="radio" name="immunisation_record_by_staff" id="immunisationNo" value="0" @checked(!old('immunisation_record_by_staff', $child->immunisation_record_by_staff))>
                                    <label class="form-check-label" for="immunisationNo">No</label>
                                </div>
                            </div>
                        </div>
                        @foreach (['mmr' => 'MMR', 'polio' => 'Polio', 'hib' => 'HIB', 'tetanus' => 'Tetanus', 'diphtheria' => 'Diphtheria', 'men_c' => 'Men C'] as $key => $label)
                            <div class="col-md-4">
                                <label class="form-label">{{ $label }}</label>
                                <input type="date" name="immunisation_dates[{{ $key }}]" class="form-control" value="{{ data_get($immunisationDates, $key) }}">
                            </div>
                        @endforeach
                    </div>
                </div>
            </div>
        </div>

        <div class="accordion-item">
            <h4 class="accordion-header" id="medical-allergies-heading">
                <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#medical-allergies" aria-expanded="false" aria-controls="medical-allergies">
                    Allergies
                </button>
            </h4>
            <div id="medical-allergies" class="accordion-collapse collapse" aria-labelledby="medical-allergies-heading" data-bs-parent="#medicalHealthAccordion">
                <div class="accordion-body">
                    <div class="mb-3">
                        <label class="form-label">Does the child have any allergies or sensitivities?</label>
                        <div class="d-flex gap-3">
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="has_allergies" id="allergiesYes" value="1" @checked(old('has_allergies', $child->has_allergies))>
                                <label class="form-check-label" for="allergiesYes">Yes</label>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="has_allergies" id="allergiesNo" value="0" @checked(!old('has_allergies', $child->has_allergies))>
                                <label class="form-check-label" for="allergiesNo">No</label>
                            </div>
                        </div>
                    </div>
                    <div class="repeat-list" data-allergy-list>
                        @foreach ($allergyRows as $index => $allergy)
                            <div class="repeat-card" data-repeat-row>
                                <div class="repeat-card-header">
                                    <strong>Allergy</strong>
                                    <button type="button" class="btn btn-link text-danger p-0" data-repeat-remove>Remove</button>
                                </div>
                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <label class="form-label">Allergy name</label>
                                        <input type="text" name="allergies[{{ $index }}][name]" class="form-control" value="{{ data_get($allergy, 'name') }}">
                                    </div>
                                    <div class="col-md-3">
                                        <label class="form-label">Type</label>
                                        <select name="allergies[{{ $index }}][type]" class="form-select">
                                            <option value="">Select</option>
                                            @foreach (['food' => 'Food', 'medication' => 'Medication', 'environmental' => 'Environmental', 'other' => 'Other'] as $value => $label)
                                                <option value="{{ $value }}" @selected(data_get($allergy, 'type') === $value)>{{ $label }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="col-md-3">
                                        <label class="form-label">Severity</label>
                                        <select name="allergies[{{ $index }}][severity]" class="form-select">
                                            <option value="">Select</option>
                                            @foreach (['mild' => 'Mild', 'moderate' => 'Moderate', 'severe' => 'Severe'] as $value => $label)
                                                <option value="{{ $value }}" @selected(data_get($allergy, 'severity') === $value)>{{ $label }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="col-12">
                                        <label class="form-label">Symptoms</label>
                                        <textarea name="allergies[{{ $index }}][symptoms]" class="form-control" rows="2">{{ data_get($allergy, 'symptoms') }}</textarea>
                                    </div>
                                    <div class="col-md-6 d-flex flex-column gap-2">
                                        <div class="form-check">
                                            <input class="form-check-input" type="checkbox" name="allergies[{{ $index }}][emergency_treatment_required]" value="1" @checked(data_get($allergy, 'emergency_treatment_required'))>
                                            <label class="form-check-label">Emergency treatment required</label>
                                        </div>
                                        <div class="form-check">
                                            <input class="form-check-input" type="checkbox" name="allergies[{{ $index }}][epipen_required]" value="1" @checked(data_get($allergy, 'epipen_required'))>
                                            <label class="form-check-label">EpiPen required</label>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">Allergy action plan upload</label>
                                        <input type="hidden" name="allergies[{{ $index }}][action_plan_path]" value="{{ data_get($allergy, 'action_plan_path') }}">
                                        <input type="file" name="allergies[{{ $index }}][action_plan_upload]" class="form-control" accept="image/*,.heic,.heif,application/pdf">
                                        @if (data_get($allergy, 'action_plan_path'))
                                            <a class="d-inline-flex mt-2 small" href="{{ $medicalUploadUrl(data_get($allergy, 'action_plan_path')) }}" target="_blank" rel="noopener">Open action plan</a>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                    <button type="button" class="btn btn-outline-primary btn-sm mt-3" data-add-allergy>Add allergy</button>
                </div>
            </div>
        </div>

        <div class="accordion-item">
            <h4 class="accordion-header" id="medical-conditions-heading">
                <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#medical-conditions" aria-expanded="false" aria-controls="medical-conditions">
                    Medical Conditions
                </button>
            </h4>
            <div id="medical-conditions" class="accordion-collapse collapse" aria-labelledby="medical-conditions-heading" data-bs-parent="#medicalHealthAccordion">
                <div class="accordion-body">
                    <div class="mb-3">
                        <label class="form-label">Does your child have any medical conditions or additional needs?</label>
                        <div class="d-flex gap-3">
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="has_medical_conditions" id="medicalYes" value="1" @checked(old('has_medical_conditions', $child->has_medical_conditions))>
                                <label class="form-check-label" for="medicalYes">Yes</label>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="has_medical_conditions" id="medicalNo" value="0" @checked(!old('has_medical_conditions', $child->has_medical_conditions))>
                                <label class="form-check-label" for="medicalNo">No</label>
                            </div>
                        </div>
                    </div>
                    <div class="repeat-list" data-condition-list>
                        @foreach ($conditionRows as $index => $condition)
                            <div class="repeat-card" data-repeat-row>
                                <div class="repeat-card-header">
                                    <strong>Medical condition</strong>
                                    <button type="button" class="btn btn-link text-danger p-0" data-repeat-remove>Remove</button>
                                </div>
                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <label class="form-label">Condition name</label>
                                        <input type="text" name="medical_conditions[{{ $index }}][name]" class="form-control" value="{{ data_get($condition, 'name') }}" placeholder="Asthma, Eczema, Diabetes">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">Date diagnosed</label>
                                        <input type="date" name="medical_conditions[{{ $index }}][date_diagnosed]" class="form-control" value="{{ data_get($condition, 'date_diagnosed') }}">
                                    </div>
                                    <div class="col-12">
                                        <div class="form-check">
                                            <input class="form-check-input" type="checkbox" name="medical_conditions[{{ $index }}][medication_required]" value="1" @checked(data_get($condition, 'medication_required'))>
                                            <label class="form-check-label">Medication required</label>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">Medication details</label>
                                        <textarea name="medical_conditions[{{ $index }}][medication_details]" class="form-control" rows="3">{{ data_get($condition, 'medication_details') }}</textarea>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">Emergency care plan upload</label>
                                        <input type="hidden" name="medical_conditions[{{ $index }}][emergency_care_plan_path]" value="{{ data_get($condition, 'emergency_care_plan_path') }}">
                                        <input type="file" name="medical_conditions[{{ $index }}][emergency_care_plan_upload]" class="form-control" accept="image/*,.heic,.heif,application/pdf">
                                        @if (data_get($condition, 'emergency_care_plan_path'))
                                            <a class="d-inline-flex mt-2 small" href="{{ $medicalUploadUrl(data_get($condition, 'emergency_care_plan_path')) }}" target="_blank" rel="noopener">Open emergency care plan</a>
                                        @endif
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                    <button type="button" class="btn btn-outline-primary btn-sm mt-3" data-add-condition>Add condition</button>
                </div>
            </div>
        </div>

        <div class="accordion-item">
            <h4 class="accordion-header" id="medical-dietary-heading">
                <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#medical-dietary" aria-expanded="false" aria-controls="medical-dietary">
                    Dietary Requirements
                </button>
            </h4>
            <div id="medical-dietary" class="accordion-collapse collapse" aria-labelledby="medical-dietary-heading" data-bs-parent="#medicalHealthAccordion">
                <div class="accordion-body">
                    <label class="form-label">Does your child have any dietary restrictions?</label>
                    <div class="d-flex gap-3 mb-3">
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="has_dietary_restrictions" id="dietaryYes" value="1" @checked(old('has_dietary_restrictions', $child->has_dietary_restrictions))>
                            <label class="form-check-label" for="dietaryYes">Yes</label>
                        </div>
                        <div class="form-check">
                            <input class="form-check-input" type="radio" name="has_dietary_restrictions" id="dietaryNo" value="0" @checked(!old('has_dietary_restrictions', $child->has_dietary_restrictions))>
                            <label class="form-check-label" for="dietaryNo">No</label>
                        </div>
                    </div>
                    <div class="day-grid mb-3">
                        @foreach (['vegetarian' => 'Vegetarian', 'vegan' => 'Vegan', 'kosher' => 'Kosher', 'halal' => 'Halal', 'dairy_free' => 'Dairy Free', 'gluten_free' => 'Gluten Free', 'nut_free' => 'Nut Free', 'other' => 'Other'] as $value => $label)
                            <label class="day-chip">
                                <input type="checkbox" name="dietary_requirements[types][]" value="{{ $value }}" @checked($selectedDietaryTypes->contains($value))>
                                <span>{{ $label }}</span>
                            </label>
                        @endforeach
                    </div>
                    <label class="form-label">Additional notes</label>
                    <textarea name="dietary_requirements[notes]" class="form-control" rows="3">{{ data_get($dietary, 'notes') }}</textarea>
                </div>
            </div>
        </div>

        <div class="accordion-item">
            <h4 class="accordion-header" id="medical-medications-heading">
                <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#medical-medications" aria-expanded="false" aria-controls="medical-medications">
                    Medication
                </button>
            </h4>
            <div id="medical-medications" class="accordion-collapse collapse" aria-labelledby="medical-medications-heading" data-bs-parent="#medicalHealthAccordion">
                <div class="accordion-body">
                    <div class="repeat-list" data-medication-list>
                        @foreach ($medicationRows as $index => $medication)
                            <div class="repeat-card" data-repeat-row>
                                <div class="repeat-card-header">
                                    <strong>Medication</strong>
                                    <button type="button" class="btn btn-link text-danger p-0" data-repeat-remove>Remove</button>
                                </div>
                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <label class="form-label">Medication name</label>
                                        <input type="text" name="medications[{{ $index }}][name]" class="form-control" value="{{ data_get($medication, 'name') }}">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">Dosage</label>
                                        <input type="text" name="medications[{{ $index }}][dosage]" class="form-control" value="{{ data_get($medication, 'dosage') }}">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">Frequency</label>
                                        <input type="text" name="medications[{{ $index }}][frequency]" class="form-control" value="{{ data_get($medication, 'frequency') }}">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">Administration instructions</label>
                                        <textarea name="medications[{{ $index }}][instructions]" class="form-control" rows="3">{{ data_get($medication, 'instructions') }}</textarea>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                    <button type="button" class="btn btn-outline-primary btn-sm mt-3" data-add-medication>Add medication</button>
                </div>
            </div>
        </div>

        <div class="accordion-item">
            <h4 class="accordion-header" id="medical-professionals-heading">
                <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#medical-professionals" aria-expanded="false" aria-controls="medical-professionals">
                    Healthcare Professionals
                </button>
            </h4>
            <div id="medical-professionals" class="accordion-collapse collapse" aria-labelledby="medical-professionals-heading" data-bs-parent="#medicalHealthAccordion">
                <div class="accordion-body">
                    <div class="repeat-list" data-professional-list>
                        @foreach ($professionalRows as $index => $professional)
                            <div class="repeat-card" data-repeat-row>
                                <div class="repeat-card-header">
                                    <strong>Professional</strong>
                                    <button type="button" class="btn btn-link text-danger p-0" data-repeat-remove>Remove</button>
                                </div>
                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <label class="form-label">Professional type</label>
                                        <select name="healthcare_professionals[{{ $index }}][role]" class="form-select">
                                            <option value="">Select</option>
                                            @foreach (['GP', 'Speech and Language Therapist', 'Occupational Therapist', 'Health Visitor', 'Social Worker', 'Other'] as $role)
                                                <option value="{{ $role }}" @selected(data_get($professional, 'role') === $role)>{{ $role }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">Name</label>
                                        <input type="text" name="healthcare_professionals[{{ $index }}][name]" class="form-control" value="{{ data_get($professional, 'name') }}">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">Phone</label>
                                        <input type="text" name="healthcare_professionals[{{ $index }}][phone]" class="form-control" value="{{ data_get($professional, 'phone') }}">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label">Email</label>
                                        <input type="email" name="healthcare_professionals[{{ $index }}][email]" class="form-control" value="{{ data_get($professional, 'email') }}">
                                    </div>
                                    <div class="col-12">
                                        <label class="form-label">Notes</label>
                                        <textarea name="healthcare_professionals[{{ $index }}][notes]" class="form-control" rows="2">{{ data_get($professional, 'notes') }}</textarea>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                    <button type="button" class="btn btn-outline-primary btn-sm mt-3" data-add-professional>Add professional</button>
                </div>
            </div>
        </div>

        @if ($showMedicalAlertSettings ?? true)
        <div class="accordion-item">
            <h4 class="accordion-header" id="medical-alerts-heading">
                <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#medical-alerts" aria-expanded="false" aria-controls="medical-alerts">
                    System Alerts
                </button>
            </h4>
            <div id="medical-alerts" class="accordion-collapse collapse" aria-labelledby="medical-alerts-heading" data-bs-parent="#medicalHealthAccordion">
                <div class="accordion-body">
                    <div class="day-grid mb-3">
                        @foreach (['child_profile' => 'Child Profile', 'attendance' => 'Attendance Register', 'meals' => 'Meal Register', 'outings' => 'Outing Register', 'emergency_contact_sheet' => 'Emergency Contact Sheet'] as $value => $label)
                            <label class="day-chip">
                                <input type="checkbox" name="medical_alerts[locations][]" value="{{ $value }}" @checked($selectedAlertLocations->contains($value))>
                                <span>{{ $label }}</span>
                            </label>
                        @endforeach
                    </div>
                    <label class="form-label">Alert notes</label>
                    <textarea name="medical_alerts[notes]" class="form-control" rows="3">{{ data_get($medicalAlerts, 'notes') }}</textarea>
                    <div class="field-hint">Alerts are displayed on current child profile, attendance, and meal/intake screens. Outing and emergency sheets will use the same alert data when those screens are added.</div>
                </div>
            </div>
        </div>
        @endif

        <div class="accordion-item">
            <h4 class="accordion-header" id="medical-notes-heading">
                <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#medical-notes" aria-expanded="false" aria-controls="medical-notes">
                    General Medical Notes
                </button>
            </h4>
            <div id="medical-notes" class="accordion-collapse collapse" aria-labelledby="medical-notes-heading" data-bs-parent="#medicalHealthAccordion">
                <div class="accordion-body">
                    <label class="form-label">Notes</label>
                    <textarea name="medical_notes" class="form-control" rows="3">{{ old('medical_notes', $child->medical_notes) }}</textarea>
                    <div class="mt-3">
                        <label class="form-label">Anaphylaxis risk?</label>
                        <div class="d-flex gap-3">
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="anaphylaxis_risk" id="anaphylaxisYes" value="1" @checked(old('anaphylaxis_risk', $child->anaphylaxis_risk))>
                                <label class="form-check-label" for="anaphylaxisYes">Yes</label>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="anaphylaxis_risk" id="anaphylaxisNo" value="0" @checked(!old('anaphylaxis_risk', $child->anaphylaxis_risk))>
                                <label class="form-check-label" for="anaphylaxisNo">No</label>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
