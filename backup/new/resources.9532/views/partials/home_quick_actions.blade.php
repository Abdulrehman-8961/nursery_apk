@php
    $enabledActionKeys = $enabledActions ?? [];
    $isFeedEnabled = function (string $key) use ($enabledActionKeys) {
        if (!is_array($enabledActionKeys) || empty($enabledActionKeys)) {
            return true;
        }
        return in_array($key, $enabledActionKeys, true);
    };
    $medicalEnabled = collect(['health', 'temperature', 'medicine', 'vaccine', 'doctor_visit', 'height', 'weight', 'head_size', 'teething'])
        ->contains(fn ($key) => $isFeedEnabled($key));
@endphp
@if ($isFeedEnabled('sign'))
<button type="button" class="home-action-item" data-sign-in-trigger>
    <span class="home-action-icon">
        <img src="{{ asset('public/icons/home_v2.svg') }}" alt="Sign in">
    </span>
    <span class="home-action-label">Sign In</span>
</button>
<button type="button" class="home-action-item" data-sign-out-trigger>
    <span class="home-action-icon">
        <img src="{{ asset('public/icons/home_v2.svg') }}" alt="Sign out">
    </span>
    <span class="home-action-label">Sign Out</span>
</button>
@endif
@if ($isFeedEnabled('message'))
<button type="button" class="home-action-item" data-message-trigger>
    <span class="home-action-icon">
        <img src="{{ asset('public/icons/msg_v2.svg') }}" alt="Message">
    </span>
    <span class="home-action-label">Message</span>
</button>
@endif
@if ($isFeedEnabled('medicine_reminder'))
<button type="button" class="home-action-item" data-reminder-trigger>
    <span class="home-action-icon">
        <img src="{{ asset('public/icons/need_v2.svg') }}" alt="Reminder">
    </span>
    <span class="home-action-label">Reminder</span>
</button>
@endif
@if ($isFeedEnabled('bottle'))
<button type="button" class="home-action-item" data-bottle-trigger>
    <span class="home-action-icon">
        <img src="{{ asset('public/icons/bib_v2.svg') }}" alt="Bottle">
    </span>
    <span class="home-action-label">Bottle</span>
</button>
@endif
@if ($isFeedEnabled('diaper'))
<button type="button" class="home-action-item" data-diaper-trigger>
    <span class="home-action-icon">
        <img src="{{ asset('public/icons/diapers_v2.svg') }}" alt="Diaper">
    </span>
    <span class="home-action-label">Diaper</span>
</button>
@endif
@if ($isFeedEnabled('sleep'))
<button type="button" class="home-action-item" data-sleep-trigger>
    <span class="home-action-icon">
        <img src="{{ asset('public/icons/sleep_v2.svg') }}" alt="Sleep">
    </span>
    <span class="home-action-label">Sleep</span>
</button>
@endif
@if ($isFeedEnabled('activity'))
<button type="button" class="home-action-item" data-activity-trigger>
    <span class="home-action-icon">
        <img src="{{ asset('public/icons/toys_v2.svg') }}" alt="Activity">
    </span>
    <span class="home-action-label">Activity</span>
</button>
@endif

@if ($isFeedEnabled('photo'))
<button type="button" class="home-action-item" data-photo-trigger>
    <span class="home-action-icon">
        <img src="{{ asset('public/icons/camera_v2.svg') }}" alt="Photo">
    </span>
    <span class="home-action-label">Upload photo</span>
</button>
@endif
@if ($isFeedEnabled('diary'))
<button type="button" class="home-action-item" data-diary-trigger>
    <span class="home-action-icon">
        <img src="{{ asset('public/icons/diary_v2.svg') }}" alt="Diary">
    </span>
    <span class="home-action-label">Diary</span>
</button>
@endif
@if ($isFeedEnabled('solid'))
<button type="button" class="home-action-item" data-solid-trigger>
    <span class="home-action-icon">
        <img src="{{ asset('public/icons/eat_v2.svg') }}" alt="Solid">
    </span>
    <span class="home-action-label">Solid</span>
</button>
@endif
@if ($isFeedEnabled('potty'))
<button type="button" class="home-action-item" data-potty-trigger>
    <span class="home-action-icon">
        <img src="{{ asset('public/icons/potty_v2.svg') }}" alt="Potty">
    </span>
    <span class="home-action-label">Potty</span>
</button>
@endif
@if ($isFeedEnabled('cup'))
<button type="button" class="home-action-item" data-cup-trigger>
    <span class="home-action-icon">
        <img src="{{ asset('public/icons/cup_v2.svg') }}" alt="Cup">
    </span>
    <span class="home-action-label">Cup</span>
</button>
@endif

@if ($medicalEnabled)
<!-- NF-UI-005: Make Medical action match other tiles -->
<div class="dropdown nf-medical-dropdown">
    <button class="home-action-item home-action-item-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false" data-action-key="medical">
        <span class="home-action-icon">
            <img src="{{ asset('public/icons/doctor_v2.svg') }}" alt="Medical">
        </span>
        <span class="home-action-label">Medical</span>
    </button>
    <ul class="dropdown-menu">
        @if ($isFeedEnabled('health'))
        <li><button type="button" class="dropdown-item" data-health-trigger><span class="nf-medical-icon" aria-hidden="true"><svg viewBox="0 0 24 24" role="presentation" focusable="false"><path d="M12 5v14M5 12h14" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg></span>Health</button></li>
        @endif
        @if ($isFeedEnabled('temperature'))
        <li><button type="button" class="dropdown-item" data-temp-trigger><span class="nf-medical-icon" aria-hidden="true"><svg viewBox="0 0 24 24" role="presentation" focusable="false"><path d="M10 4a2 2 0 1 1 4 0v8.5a3.5 3.5 0 1 1-4 0V4z" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round"/></svg></span>Temperature</button></li>
        @endif
        @if ($isFeedEnabled('medicine'))
        <li><button type="button" class="dropdown-item" data-medicine-trigger><span class="nf-medical-icon" aria-hidden="true"><svg viewBox="0 0 24 24" role="presentation" focusable="false"><path d="M7 7h10M9 5h6v4H9zM7 11h10v8H7z" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg></span>Medicine</button></li>
        @endif
        @if ($isFeedEnabled('vaccine'))
        <li><button type="button" class="dropdown-item" data-vaccine-trigger><span class="nf-medical-icon" aria-hidden="true"><svg viewBox="0 0 24 24" role="presentation" focusable="false"><path d="M7 7l10 10M8 14l-2 2m12-8l-2 2M9 6l3 3M15 12l3 3" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg></span>Vaccine</button></li>
        @endif
        @if ($isFeedEnabled('doctor_visit'))
        <li><button type="button" class="dropdown-item" data-doctor-visit-trigger><span class="nf-medical-icon" aria-hidden="true"><svg viewBox="0 0 24 24" role="presentation" focusable="false"><path d="M6 9h12M7 5h10l-1 4H8zM6 9v10h12V9" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round"/></svg></span>Doctor Visit</button></li>
        @endif
        @if ($isFeedEnabled('height'))
        <li><button type="button" class="dropdown-item" data-height-trigger><span class="nf-medical-icon" aria-hidden="true"><svg viewBox="0 0 24 24" role="presentation" focusable="false"><path d="M6 4v16M6 8h4M6 12h4M6 16h4" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg></span>Height</button></li>
        @endif
        @if ($isFeedEnabled('weight'))
        <li><button type="button" class="dropdown-item" data-weight-trigger><span class="nf-medical-icon" aria-hidden="true"><svg viewBox="0 0 24 24" role="presentation" focusable="false"><path d="M6 9a6 6 0 0 1 12 0v7H6zM9 9a3 3 0 0 1 6 0" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round"/></svg></span>Weight</button></li>
        @endif
        @if ($isFeedEnabled('head_size'))
        <li><button type="button" class="dropdown-item" data-head-size-trigger><span class="nf-medical-icon" aria-hidden="true"><svg viewBox="0 0 24 24" role="presentation" focusable="false"><path d="M12 4a6 6 0 0 1 6 6v6H6v-6a6 6 0 0 1 6-6z" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round"/></svg></span>Head Size</button></li>
        @endif
        @if ($isFeedEnabled('teething'))
        <li><button type="button" class="dropdown-item" data-teething-trigger><span class="nf-medical-icon" aria-hidden="true"><svg viewBox="0 0 24 24" role="presentation" focusable="false"><path d="M7 9h10v6l-2 4-3-3-3 3-2-4z" fill="none" stroke="currentColor" stroke-width="2" stroke-linejoin="round"/></svg></span>Teething</button></li>
        @endif
    </ul>
</div>
@endif

@if ($isFeedEnabled('mood'))
<button type="button" class="home-action-item" data-mood-trigger>
    <span class="home-action-icon">
        <img src="{{ asset('public/icons/mood_v2.svg') }}" alt="Mood">
    </span>
    <span class="home-action-label">Mood</span>
</button>
@endif
@if ($isFeedEnabled('milestone'))
<button type="button" class="home-action-item" data-milestone-trigger>
    <span class="home-action-icon">
        <img src="{{ asset('public/icons/milestone_v2.svg') }}" alt="Milestone">
    </span>
    <span class="home-action-label">Milestone</span>
</button>
@endif
@if ($isFeedEnabled('document'))
<button type="button" class="home-action-item" data-document-trigger>
    <span class="home-action-icon">
        <img src="{{ asset('public/icons/doc_v2.svg') }}" alt="document">
    </span>
    <span class="home-action-label">Document</span>
</button>
@endif
@if ($isFeedEnabled('incident_report'))
<button type="button" class="home-action-item" data-incident-trigger>
    <span class="home-action-icon">
        <img src="{{ asset('public/icons/incident_v2.svg') }}" alt="Incident Report">
    </span>
    <span class="home-action-label">Incident Report</span>
</button>
@endif
@if ($isFeedEnabled('need'))
<button type="button" class="home-action-item" data-need-trigger>
    <span class="home-action-icon">
        <img src="{{ asset('public/icons/need_v2.svg') }}" alt="Need">
    </span>
    <span class="home-action-label">Need</span>
</button>
@endif
@if ($isFeedEnabled('behavior'))
<button type="button" class="home-action-item" data-behavior-trigger>
    <span class="home-action-icon">
        <img src="{{ asset('public/icons/behavior_v2.svg') }}" alt="Behavior">
    </span>
    <span class="home-action-label">Behavior</span>
</button>
@endif
@if ($isFeedEnabled('lesson'))
<button type="button" class="home-action-item" data-lesson-trigger>
    <span class="home-action-icon">
        <img src="{{ asset('public/icons/lesson_v2.svg') }}" alt="Lesson">
    </span>
    <span class="home-action-label">Lesson</span>
</button>
@endif
@if ($isFeedEnabled('observation'))
<button type="button" class="home-action-item" data-observation-trigger>
    <span class="home-action-icon">
        <img src="{{ asset('public/icons/observation_v2.svg') }}" alt="Observation">
    </span>
    <span class="home-action-label">Observation</span>
</button>
@endif
@if ($isFeedEnabled('name_to_face'))
<button type="button" class="home-action-item" data-name-to-face-trigger>
    <span class="home-action-icon">
        <img src="{{ asset('public/icons/nametoface.svg') }}" alt="Name to face">
    </span>
    <span class="home-action-label">Name to face</span>
</button>
@endif
@if ($isFeedEnabled('nursing'))
<button type="button" class="home-action-item" data-nursing-trigger>
    <span class="home-action-icon">
        <img src="{{ asset('public/icons/nursing_v2.svg') }}" alt="Nursing">
    </span>
    <span class="home-action-label">Nursing</span>
</button>
@endif
@if ($isFeedEnabled('pumping'))
<button type="button" class="home-action-item" data-pumping-trigger>
    <span class="home-action-icon">
        <img src="{{ asset('public/icons/pump_v2.svg') }}" alt="Pumping">
    </span>
    <span class="home-action-label">Pumping</span>
</button>
@endif
@if ($isFeedEnabled('bath'))
<button type="button" class="home-action-item" data-bath-trigger>
    <span class="home-action-icon">
        <img src="{{ asset('public/icons/bath_v2.svg') }}" alt="Bath">
    </span>
    <span class="home-action-label">Bath</span>
</button>
@endif
