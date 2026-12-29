@extends('layouts.app')

@section('page_heading', isset($nursery) && $nursery ? 'Nursery details' : 'Nursery Setup')

@section('content')
    <div class="container">
        <div class="page-hero">
            <div class="page-hero-main">
                <span class="hero-tag">Nursery setup</span>
                @if ($nursery)
                    <h1 class="page-title">Nursery details</h1>
                    <p class="page-subtitle">Update {{ $nursery->name }}'s details. Changes show across the website and the app.</p>
                @else
                    <h1 class="page-title">Create your nursery</h1>
                    <p class="page-subtitle">Complete the details below to unlock your admin dashboard.</p>
                @endif
            </div>
        </div>

        @if (session('status'))
            <div class="alert alert-success">{{ session('status') }}</div>
        @endif

        @if (!empty($paymentLink))
            @php
                $paymentAmount = number_format(((int) $paymentLink->payment_amount) / 100, 2);
                $paymentCurrency = strtoupper($paymentLink->resolvedCurrency());
            @endphp
            <div class="alert alert-info">
                <div class="fw-semibold mb-1">Payment link onboarding is active</div>
                <div class="small mb-1">As soon as you save this nursery, subscription payment will be required
                    automatically.</div>
                <div class="small">Monthly amount: {{ $paymentAmount }} GBP | Link valid till:
                    {{ optional($paymentLink->valid_until)->format('d/m/Y') }}</div>
            </div>
        @endif

        <div class="onboarding-shell card border-0">
            <div class="card-body p-4 p-lg-5">
                <div class="timeline">
                    <button type="button" class="timeline-item" data-step-button="1">
                        <span class="timeline-dot">1</span>
                        <span class="timeline-label">Nursery details</span>
                    </button>
                    <button type="button" class="timeline-item" data-step-button="2">
                        <span class="timeline-dot">2</span>
                        <span class="timeline-label">Opening Days</span>
                    </button>
                    <button type="button" class="timeline-item" data-step-button="3">
                        <span class="timeline-dot">3</span>
                        <span class="timeline-label">Curricula</span>
                    </button>
                </div>

                <form method="POST" action="{{ route('nurseries.store') }}" enctype="multipart/form-data" data-step-form
                    data-step="1">
                    @csrf

                    <div class="step-panel" data-step-panel="1">
                        <div class="row g-4">
                            <div class="col-lg-8">
                                <div class="section-card mb-4">
                                    <div class="section-header">
                                        <div>
                                            <h2 class="section-title">About the nursery</h2>
                                            <p class="section-subtitle">Give parents the right details from day one.</p>
                                        </div>
                                    </div>
                                    <div class="row g-3">
                                        <div class="col-md-6">
                                            <label class="form-label">Name of nursery</label>
                                            <input type="text" name="name"
                                                class="form-control @error('name') is-invalid @enderror"
                                                value="{{ old('name', $nursery->name ?? '') }}" required>
                                            <div class="field-hint">This appears on all parent communications.</div>
                                            @error('name')
                                                <span class="invalid-feedback">{{ $message }}</span>
                                            @enderror
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label">Operation</label>
                                            <select name="operation"
                                                class="form-select @error('operation') is-invalid @enderror">
                                                <option value="">Select</option>
                                                <option value="private" @selected(old('operation', $nursery->operation ?? '') === 'private')>Private</option>
                                                <option value="public" @selected(old('operation', $nursery->operation ?? '') === 'public')>Public</option>
                                                <option value="nonprofit" @selected(old('operation', $nursery->operation ?? '') === 'nonprofit')>Non-profit</option>
                                            </select>
                                            <div class="field-hint">Select the legal type for reporting.</div>
                                            @error('operation')
                                                <span class="invalid-feedback">{{ $message }}</span>
                                            @enderror
                                        </div>
                                    </div>
                                </div>

                                <div class="section-card mb-4">
                                    <div class="section-header">
                                        <div>
                                            <h2 class="section-title">Address</h2>
                                            <p class="section-subtitle">Where will families find you?</p>
                                        </div>
                                    </div>
                                    <div class="row g-3">
                                        <div class="col-12">
                                            <label class="form-label">Address</label>
                                            <input type="text" name="address"
                                                class="form-control @error('address') is-invalid @enderror"
                                                value="{{ old('address', $nursery->address ?? '') }}">
                                            <div class="field-hint">Street and number for your nursery.</div>
                                            @error('address')
                                                <span class="invalid-feedback">{{ $message }}</span>
                                            @enderror
                                        </div>
                                        <div class="col-md-5">
                                            <label class="form-label">Country</label>
                                            <input type="text" name="country"
                                                class="form-control @error('country') is-invalid @enderror"
                                                value="{{ old('country', $nursery->country ?? '') }}">
                                            @error('country')
                                                <span class="invalid-feedback">{{ $message }}</span>
                                            @enderror
                                        </div>
                                        <div class="col-md-4">
                                            <label class="form-label">State</label>
                                            <input type="text" name="state"
                                                class="form-control @error('state') is-invalid @enderror"
                                                value="{{ old('state', $nursery->state ?? '') }}">
                                            @error('state')
                                                <span class="invalid-feedback">{{ $message }}</span>
                                            @enderror
                                        </div>
                                        <div class="col-md-3">
                                            <label class="form-label">City/Town</label>
                                            <input type="text" name="city"
                                                class="form-control @error('city') is-invalid @enderror"
                                                value="{{ old('city', $nursery->city ?? '') }}">
                                            @error('city')
                                                <span class="invalid-feedback">{{ $message }}</span>
                                            @enderror
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label">Postal code</label>
                                            <input type="text" name="postal_code"
                                                class="form-control @error('postal_code') is-invalid @enderror"
                                                value="{{ old('postal_code', $nursery->postal_code ?? '') }}">
                                            @error('postal_code')
                                                <span class="invalid-feedback">{{ $message }}</span>
                                            @enderror
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label">Phone number</label>
                                            <input type="text" name="phone"
                                                class="form-control @error('phone') is-invalid @enderror"
                                                value="{{ old('phone', $nursery->phone ?? '') }}">
                                            <div class="field-hint">Used for parent contact and invoices.</div>
                                            @error('phone')
                                                <span class="invalid-feedback">{{ $message }}</span>
                                            @enderror
                                        </div>
                                    </div>
                                </div>

                            </div>

                            <div class="col-lg-4">
                                <div class="section-card mb-4">
                                    <div class="section-header">
                                        <div>
                                            <h2 class="section-title">Logo</h2>
                                            <p class="section-subtitle">A friendly mark builds trust.</p>
                                        </div>
                                    </div>
                                    <div class="logo-card">
                                        <div class="logo-preview">
                                            @if (!empty($nursery?->logo_path))
                                                <img src="{{ \App\Support\Uploads::url($nursery->logo_path) }}"
                                                    alt="Nursery logo">
                                            @else
                                                <span>Upload logo</span>
                                            @endif
                                        </div>
                                        <div class="logo-actions">
                                            <input class="form-control @error('logo') is-invalid @enderror" type="file"
                                                name="logo" accept="image/*,.heic,.heif">
                                            @error('logo')
                                                <span class="invalid-feedback">{{ $message }}</span>
                                            @enderror
                                            <p class="text-muted small mt-2 mb-0">PNG, JPG, or HEIC/HEIF up to 10MB.</p>
                                        </div>
                                    </div>
                                </div>

                                <div class="section-card">
                                    <h2 class="section-title">What happens next?</h2>
                                    <p class="section-subtitle">You can add staff and children once this step is saved.</p>
                                    <div class="info-list">
                                        <div>
                                            <strong>Invite staff</strong>
                                            <span>Send secure logins in minutes.</span>
                                        </div>
                                        <div>
                                            <strong>Parent comms</strong>
                                            <span>Auto updates start on day one.</span>
                                        </div>
                                        <div>
                                            <strong>Daily logs</strong>
                                            <span>Track check-in, meals, and naps.</span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="step-panel" data-step-panel="2">
                        <div class="row g-4">
                            <div class="col-lg-8">
                                <div class="section-card">
                                    <div class="section-header">
                                        <div>
                                            <h2 class="section-title">Opening days and times</h2>
                                            <p class="section-subtitle">Pick the days your nursery is open.</p>
                                        </div>
                                    </div>
                                    @php
                                        $days = [
                                            'monday',
                                            'tuesday',
                                            'wednesday',
                                            'thursday',
                                            'friday',
                                            'saturday',
                                            'sunday',
                                        ];
                                        $selectedDays = old('opening_days', $nursery->opening_days ?? []);
                                        $dayTimes = old('opening_times', $nursery->opening_times ?? []);
                                        // $selectedTimezone = old(
                                        //     'timezone',
                                        //     $nursery->timezone ?? config('app.timezone'),
                                        // );

                                        // $timezones = [
                                        //     'UTC' => 'UTC',
                                        //     'Asia/Karachi' => 'Pakistan',
                                        //     'Asia/Kolkata' => 'India',
                                        //     'Asia/Dhaka' => 'Bangladesh',
                                        //     'Asia/Dubai' => 'UAE',
                                        //     'Asia/Singapore' => 'Singapore',
                                        //     'Europe/London' => 'UK',
                                        //     'Europe/Berlin' => 'Central Europe',
                                        //     'Europe/Paris' => 'France',
                                        //     'America/New_York' => 'US Eastern',
                                        //     'America/Chicago' => 'US Central',
                                        //     'America/Denver' => 'US Mountain',
                                        //     'America/Los_Angeles' => 'US Pacific',
                                        //     'Australia/Sydney' => 'Australia',
                                        // ];

                                        $selectedTimezone = old('timezone', $nursery->timezone ?? config('app.timezone')); $timezones = \DateTimeZone::listIdentifiers();
                                    @endphp
                                    <div class="mb-4">
                                        <label class="form-label">Timezone</label>
                                        <select name="timezone"
                                            class="form-select @error('timezone') is-invalid @enderror">
                                            {{-- @foreach ($timezones as $timezoneValue => $timezoneLabel)
                                                <option value="{{ $timezoneValue }}" @selected($selectedTimezone === $timezoneValue)>
                                                    {{ $timezoneValue }}</option>
                                            @endforeach --}}

                                            @foreach ($timezones as $timezone) <option value="{{ $timezone }}" @selected($selectedTimezone === $timezone)>{{ $timezone }}</option> @endforeach
                                        </select>
                                        <div class="field-hint">Opening and closing times will follow this timezone.</div>
                                        @error('timezone')
                                            <span class="invalid-feedback">{{ $message }}</span>
                                        @enderror
                                    </div>
                                    <div class="day-grid">
                                        @foreach ($days as $day)
                                            <label class="day-chip">
                                                <input type="checkbox" name="opening_days[]" value="{{ $day }}"
                                                    @checked(in_array($day, $selectedDays, true))>
                                                <span>{{ ucfirst($day) }}</span>
                                            </label>
                                        @endforeach
                                    </div>
                                    <div class="day-tabs" data-day-tabs>
                                        <div class="day-tab-list" role="tablist">
                                            @foreach ($days as $day)
                                                <button type="button" class="day-tab"
                                                    data-day-tab="{{ $day }}" role="tab">
                                                    {{ ucfirst($day) }}
                                                </button>
                                            @endforeach
                                        </div>
                                        <div class="day-tab-panels">
                                            @foreach ($days as $day)
                                                @php
                                                    $times = $dayTimes[$day] ?? [];
                                                    $openValue = $times['open'] ?? '';
                                                    $closeValue = $times['close'] ?? '';
                                                    $dayError = $errors->first("opening_times.$day");
                                                @endphp
                                                <div class="day-tab-panel" data-day-panel="{{ $day }}"
                                                    role="tabpanel">
                                                    <div class="schedule-header">
                                                        <span class="schedule-day">{{ ucfirst($day) }}</span>
                                                        <span class="schedule-label">Session 1</span>
                                                    </div>
                                                    <div class="schedule-fields">
                                                        <div>
                                                            <label class="form-label small">Opening time</label>
                                                            <input type="time"
                                                                name="opening_times[{{ $day }}][open]"
                                                                class="form-control" value="{{ $openValue }}">
                                                        </div>
                                                        <div>
                                                            <label class="form-label small">Closing time</label>
                                                            <input type="time"
                                                                name="opening_times[{{ $day }}][close]"
                                                                class="form-control" value="{{ $closeValue }}">
                                                        </div>
                                                    </div>
                                                    @if ($dayError)
                                                        <div class="text-danger small mt-2">{{ $dayError }}</div>
                                                    @endif
                                                </div>
                                            @endforeach
                                        </div>
                                        <div class="day-tab-empty" data-day-empty>Select days above to add opening hours.
                                        </div>
                                    </div>
                                    @error('opening_days')
                                        <div class="text-danger small mt-2">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>

                            <div class="col-lg-4">
                                <div class="section-card">
                                    <h2 class="section-title">Why this matters</h2>
                                    <p class="section-subtitle">Account type controls staff and feature access.</p>
                                    <div class="info-list">
                                        <div>
                                            <strong>Flexible plans</strong>
                                            <span>Scale as your nursery grows.</span>
                                        </div>
                                        <div>
                                            <strong>Billing clarity</strong>
                                            <span>Monthly invoices stay consistent.</span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="step-panel" data-step-panel="3">
                        <div class="row g-4">
                            <div class="col-lg-8">
                                <div class="section-card">
                                    <div class="section-header">
                                        <div>
                                            <h2 class="section-title">Curricula</h2>
                                            <p class="section-subtitle">Define the learning framework for your nursery.</p>
                                        </div>
                                    </div>
                                    <div class="placeholder-box">
                                        <p class="mb-2">Select your curriculum and learning goals here.</p>
                                        <span class="text-muted small">This will be enabled soon.</span>
                                    </div>
                                </div>
                            </div>

                            <div class="col-lg-4">
                                <div class="section-card">
                                    <h2 class="section-title">Learning journey</h2>
                                    <p class="section-subtitle">Curricula keep activities aligned with goals.</p>
                                    <div class="info-list">
                                        <div>
                                            <strong>Lesson plans</strong>
                                            <span>Structure weekly learning paths.</span>
                                        </div>
                                        <div>
                                            <strong>Parent updates</strong>
                                            <span>Share progress milestones.</span>
                                        </div>
                                        <div>
                                            <strong>Progress reports</strong>
                                            <span>Summarize monthly outcomes.</span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div
                        class="step-actions d-flex flex-column flex-sm-row justify-content-between align-items-center mt-4 gap-3">
                        <span class="text-muted small">You can edit these details later in settings.</span>
                        <div class="step-buttons">
                            <button class="btn btn-outline-secondary btn-lg" type="button" data-step-prev>Back</button>
                            <button class="btn btn-primary btn-lg" type="button" data-step-next>Next</button>
                            <button class="btn btn-primary btn-lg" type="submit" data-step-submit>Save</button>
                        </div>
                    </div>
                </form>

                <script>
                    document.addEventListener('DOMContentLoaded', () => {
                        const form = document.querySelector('[data-step-form]');
                        if (!form) {
                            return;
                        }

                        const panels = Array.from(document.querySelectorAll('[data-step-panel]'));
                        const stepButtons = Array.from(document.querySelectorAll('[data-step-button]'));
                        const prevButton = document.querySelector('[data-step-prev]');
                        const nextButton = document.querySelector('[data-step-next]');
                        const submitButton = document.querySelector('[data-step-submit]');
                        const maxStep = panels.length;
                        let currentStep = parseInt(form.dataset.step || '1', 10);

                        const dayCheckboxes = Array.from(document.querySelectorAll('input[name="opening_days[]"]'));
                        const dayTabButtons = Array.from(document.querySelectorAll('[data-day-tab]'));
                        const dayPanels = Array.from(document.querySelectorAll('[data-day-panel]'));
                        const dayEmpty = document.querySelector('[data-day-empty]');
                        let activeDay = null;

                        const setActiveDay = (day) => {
                            activeDay = day;
                            dayTabButtons.forEach((button) => {
                                const isActive = button.dataset.dayTab === day;
                                button.classList.toggle('active', isActive);
                                button.setAttribute('aria-selected', isActive ? 'true' : 'false');
                            });
                            dayPanels.forEach((panel) => {
                                const isActive = panel.dataset.dayPanel === day;
                                panel.classList.toggle('active', isActive);
                            });
                        };

                        const updateDaySchedules = () => {
                            const activeDays = new Set(
                                dayCheckboxes.filter((checkbox) => checkbox.checked).map((checkbox) => checkbox.value)
                            );

                            dayTabButtons.forEach((button) => {
                                const day = button.dataset.dayTab;
                                const isActive = activeDays.has(day);
                                button.classList.toggle('d-none', !isActive);
                            });

                            dayPanels.forEach((panel) => {
                                const day = panel.dataset.dayPanel;
                                const isActive = activeDays.has(day);
                                panel.classList.toggle('d-none', !isActive);
                                panel.querySelectorAll('input').forEach((input) => {
                                    input.required = isActive;
                                    if (!isActive) {
                                        input.value = '';
                                    }
                                });
                            });

                            if (!activeDays.size) {
                                activeDay = null;
                                if (dayEmpty) {
                                    dayEmpty.classList.remove('d-none');
                                }
                                return;
                            }

                            if (dayEmpty) {
                                dayEmpty.classList.add('d-none');
                            }

                            if (!activeDay || !activeDays.has(activeDay)) {
                                const firstDay = [...activeDays][0];
                                setActiveDay(firstDay);
                            }
                        };

                        const setStep = (step) => {
                            currentStep = step;
                            panels.forEach((panel) => {
                                const panelStep = parseInt(panel.dataset.stepPanel, 10);
                                panel.classList.toggle('active', panelStep === step);
                            });
                            stepButtons.forEach((button) => {
                                const buttonStep = parseInt(button.dataset.stepButton, 10);
                                button.classList.toggle('active', buttonStep === step);
                                button.classList.toggle('completed', buttonStep < step);
                            });
                            if (prevButton) {
                                prevButton.disabled = step === 1;
                                prevButton.classList.toggle('invisible', step === 1);
                            }
                            if (nextButton) {
                                nextButton.classList.toggle('d-none', step === maxStep);
                            }
                            if (submitButton) {
                                submitButton.classList.toggle('d-none', step !== maxStep);
                            }
                        };

                        const validateCurrentStep = () => {
                            const panel = panels.find((item) => parseInt(item.dataset.stepPanel, 10) === currentStep);
                            if (!panel) {
                                return true;
                            }
                            const fields = Array.from(panel.querySelectorAll('input, select, textarea'));
                            for (const field of fields) {
                                if (!field.checkValidity()) {
                                    field.reportValidity();
                                    return false;
                                }
                            }
                            return true;
                        };

                        if (nextButton) {
                            nextButton.addEventListener('click', () => {
                                if (!validateCurrentStep()) {
                                    return;
                                }
                                setStep(Math.min(currentStep + 1, maxStep));
                            });
                        }

                        if (prevButton) {
                            prevButton.addEventListener('click', () => {
                                setStep(Math.max(currentStep - 1, 1));
                            });
                        }

                        stepButtons.forEach((button) => {
                            button.addEventListener('click', () => {
                                const target = parseInt(button.dataset.stepButton, 10);
                                if (!Number.isNaN(target)) {
                                    setStep(target);
                                }
                            });
                        });

                        dayCheckboxes.forEach((checkbox) => {
                            checkbox.addEventListener('change', updateDaySchedules);
                        });

                        dayTabButtons.forEach((button) => {
                            button.addEventListener('click', () => {
                                const day = button.dataset.dayTab;
                                if (day) {
                                    setActiveDay(day);
                                }
                            });
                        });

                        setStep(Math.min(Math.max(currentStep, 1), maxStep));
                        updateDaySchedules();
                    });
                </script>
            </div>
        </div>
    </div>
@endsection
