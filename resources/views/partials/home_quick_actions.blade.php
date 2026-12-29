@php
    $enabledActionKeys = $enabledActions ?? null;
    $isFeedEnabled = function (string $key) use ($enabledActionKeys) {
        if (!is_array($enabledActionKeys)) {
            return true;
        }
        return in_array($key, $enabledActionKeys, true);
    };
    $medicalEnabled = collect(['health', 'temperature', 'medicine', 'vaccine', 'doctor_visit', 'height', 'weight', 'head_size', 'teething'])
        ->contains(fn ($key) => $isFeedEnabled($key));
    $quickActionIcon = function (string $name): string {
        $icons = [
            'activity' => '<path d="M12 3l1.8 3.8L17.5 8.5l-3.7 1.7L12 14l-1.8-3.8-3.7-1.7 3.7-1.7L12 3Z"/><path d="M19 14l.9 2.1L22 17l-2.1.9L19 20l-.9-2.1L16 17l2.1-.9L19 14Z"/><path d="M5 14l.9 2.1L8 17l-2.1.9L5 20l-.9-2.1L2 17l2.1-.9L5 14Z"/>',
            'bath' => '<path d="M6 10V6a3 3 0 0 1 6 0"/><path d="M4 10h16"/><path d="M5 10v4a6 6 0 0 0 6 6h2a6 6 0 0 0 6-6v-4"/><path d="M7 20l-1 2"/><path d="M18 20l1 2"/>',
            'bell' => '<path d="M10 21h4"/><path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9"/><path d="M13.7 21a2 2 0 0 1-3.4 0"/>',
            'bottle' => '<path d="M10 2h4"/><path d="M10 2v3L8 7v12a3 3 0 0 0 3 3h2a3 3 0 0 0 3-3V7l-2-2V2"/><path d="M8 11h8"/><path d="M10 16h4"/>',
            'camera' => '<path d="M14.5 4h-5L7 7H4a2 2 0 0 0-2 2v9a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V9a2 2 0 0 0-2-2h-3l-2.5-3Z"/><circle cx="12" cy="13" r="3"/>',
            'chat' => '<path d="M21 15a4 4 0 0 1-4 4H8l-5 3V7a4 4 0 0 1 4-4h10a4 4 0 0 1 4 4v8Z"/><path d="M8 9h8"/><path d="M8 13h5"/>',
            'cup' => '<path d="M5 5h12v9a5 5 0 0 1-5 5H10a5 5 0 0 1-5-5V5Z"/><path d="M17 8h2a2 2 0 0 1 0 4h-2"/><path d="M8 22h7"/>',
            'diaper' => '<path d="M4 7c2 2 4.8 3 8 3s6-1 8-3v7a6 6 0 0 1-6 6h-4a6 6 0 0 1-6-6V7Z"/><path d="M7 11v3"/><path d="M17 11v3"/><path d="M9 18c1 .7 2 .9 3 .9s2-.2 3-.9"/>',
            'document' => '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8Z"/><path d="M14 2v6h6"/><path d="M9 13h6"/><path d="M9 17h4"/>',
            'door-in' => '<path d="M14 3h5a2 2 0 0 1 2 2v14a2 2 0 0 1-2 2h-5"/><path d="M10 17l5-5-5-5"/><path d="M15 12H3"/>',
            'door-out' => '<path d="M10 3H5a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h5"/><path d="M14 17l5-5-5-5"/><path d="M19 12H8"/>',
            'health' => '<path d="M20.8 4.6a5.5 5.5 0 0 0-7.8 0L12 5.6l-1-1a5.5 5.5 0 0 0-7.8 7.8l1 1L12 21l7.8-7.6 1-1a5.5 5.5 0 0 0 0-7.8Z"/><path d="M8 12h3l1-2 2 4 1-2h3"/>',
            'image' => '<rect width="18" height="18" x="3" y="3" rx="3"/><circle cx="9" cy="9" r="2"/><path d="m21 15-3.1-3.1a2 2 0 0 0-2.8 0L6 21"/>',
            'meal' => '<path d="M6 3v8"/><path d="M4 3v4"/><path d="M8 3v4"/><path d="M4 7h4"/><path d="M6 11v10"/><path d="M17 3a4 4 0 0 1 4 4c0 2.4-1.7 4-4 4s-4-1.6-4-4a4 4 0 0 1 4-4Z"/><path d="M17 11v10"/>',
            'milestone' => '<path d="M5 22V4"/><path d="M5 4h11l-1.5 4L16 12H5"/><path d="M9 18h8"/>',
            'moon' => '<path d="M21 12.8A8.5 8.5 0 1 1 11.2 3a6.5 6.5 0 0 0 9.8 9.8Z"/>',
            'mood' => '<circle cx="12" cy="12" r="9"/><path d="M8 10h.01"/><path d="M16 10h.01"/><path d="M8 15c1.1 1 2.4 1.5 4 1.5s2.9-.5 4-1.5"/>',
            'pill' => '<path d="m10.5 20.5 10-10a4.95 4.95 0 1 0-7-7l-10 10a4.95 4.95 0 1 0 7 7Z"/><path d="m8.5 8.5 7 7"/>',
            'potty' => '<path d="M7 3h10v6a5 5 0 0 1-10 0V3Z"/><path d="M17 5h2a2 2 0 0 0 2-2"/><path d="M12 14v7"/><path d="M9 21h6"/>',
            'users' => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.9"/><path d="M16 3.1a4 4 0 0 1 0 7.8"/>',
            'warning' => '<path d="M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0Z"/><path d="M12 9v4"/><path d="M12 17h.01"/>',
        ];

        return '<svg class="nf-action-svg" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" aria-hidden="true" focusable="false">' .
            ($icons[$name] ?? $icons['activity']) .
            '</svg>';
    };
@endphp
                    {{-- Section 5: 9 group buttons. Each opens its first form with a type picker at the top. --}}
                    @foreach (\App\Support\QuickActionGroups::visible($enabledActionKeys) as $qaGroup)
                        <button type="button" class="home-action-item" data-qa-group="{{ $qaGroup['key'] }}"
                            data-qa-types='@json(collect($qaGroup['types'])->map(fn ($type) => ['label' => __($type['label']), 'trigger' => $type['trigger']])->values())'
                            aria-label="{{ __($qaGroup['label']) }}" title="{{ __($qaGroup['label']) }}">
                            <span class="home-action-icon">
                                {!! $quickActionIcon($qaGroup['icon']) !!}
                            </span>
                            <span class="home-action-label">{{ __($qaGroup['label']) }}</span>
                        </button>
                    @endforeach
                    {{-- The single forms' buttons stay (hidden): the groups, feed edits and "+ New" open forms through them. --}}
                    <div class="d-none" data-qa-legacy aria-hidden="true">
                    @if ($isFeedEnabled('sign'))
                        <button type="button" class="home-action-item" data-sign-in-trigger>
                            <span class="home-action-icon">
                                {!! $quickActionIcon('door-in') !!}
                            </span>
                            <span class="home-action-label">{{ __('Sign In') }}</span>
                        </button>
                        <button type="button" class="home-action-item" data-sign-out-trigger>
                            <span class="home-action-icon">
                                {!! $quickActionIcon('door-out') !!}
                            </span>
                            <span class="home-action-label">{{ __('Sign Out') }}</span>
                        </button>
                    @endif
                    @if ($isFeedEnabled('message'))
                        <button type="button" class="home-action-item" data-message-trigger>
                            <span class="home-action-icon">
                                {!! $quickActionIcon('chat') !!}
                            </span>
                            <span class="home-action-label">{{ __('Message') }}</span>
                        </button>
                    @endif
                    @if ($isFeedEnabled('medicine_reminder'))
                        <button type="button" class="home-action-item" data-reminder-trigger>
                            <span class="home-action-icon">
                                {!! $quickActionIcon('bell') !!}
                            </span>
                            <span class="home-action-label">{{ __('Reminder') }}</span>
                        </button>
                    @endif
                    @if ($isFeedEnabled('bottle'))
                        <button type="button" class="home-action-item" data-bottle-trigger>
                            <span class="home-action-icon">
                                {!! $quickActionIcon('bottle') !!}
                            </span>
                            <span class="home-action-label">{{ __('Bottle') }}</span>
                        </button>
                    @endif
                    @if ($isFeedEnabled('diaper'))
                        <button type="button" class="home-action-item" data-diaper-trigger>
                            <span class="home-action-icon">
                                {!! $quickActionIcon('diaper') !!}
                            </span>
                            <span class="home-action-label">{{ __('Nappy') }}</span>
                        </button>
                    @endif
                    @if ($isFeedEnabled('sleep'))
                        <button type="button" class="home-action-item" data-sleep-trigger>
                            <span class="home-action-icon">
                                {!! $quickActionIcon('moon') !!}
                            </span>
                            <span class="home-action-label">{{ __('Sleep') }}</span>
                        </button>
                    @endif
                    @if ($isFeedEnabled('activity'))
                        <button type="button" class="home-action-item" data-activity-trigger>
                            <span class="home-action-icon">
                                {!! $quickActionIcon('activity') !!}
                            </span>
                            <span class="home-action-label">{{ __('Activity') }}</span>
                        </button>
                    @endif
                    @if ($isFeedEnabled('photo'))
                        <button type="button" class="home-action-item" data-photo-trigger>
                            <span class="home-action-icon">
                                {!! $quickActionIcon('image') !!}
                            </span>
                            <span class="home-action-label">{{ __('Upload photo') }}</span>
                        </button>
                    @endif
                    @if ($isFeedEnabled('diary'))
                        <button type="button" class="home-action-item" data-diary-trigger>
                            <span class="home-action-icon">
                                {!! $quickActionIcon('document') !!}
                            </span>
                            <span class="home-action-label">{{ __('Diary') }}</span>
                        </button>
                    @endif
                    @if ($isFeedEnabled('solid'))
                        <button type="button" class="home-action-item" data-solid-trigger>
                            <span class="home-action-icon">
                                {!! $quickActionIcon('meal') !!}
                            </span>
                            <span class="home-action-label">{{ __('Solid') }}</span>
                        </button>
                    @endif
                    @if ($isFeedEnabled('potty'))
                        <button type="button" class="home-action-item" data-potty-trigger>
                            <span class="home-action-icon">
                                {!! $quickActionIcon('potty') !!}
                            </span>
                            <span class="home-action-label">{{ __('Potty') }}</span>
                        </button>
                    @endif
                    @if ($isFeedEnabled('cup'))
                        <button type="button" class="home-action-item" data-cup-trigger>
                            <span class="home-action-icon">
                                {!! $quickActionIcon('cup') !!}
                            </span>
                            <span class="home-action-label">{{ __('Cup') }}</span>
                        </button>
                    @endif
                    @if ($medicalEnabled)
                        <!-- NF-UI-005: Make Medical action match other tiles -->
                        <div class="dropdown nf-medical-dropdown">
                            <button type="button" class="home-action-item home-action-item-toggle"
                                data-bs-toggle="dropdown" aria-expanded="false">
                                <span class="home-action-icon">
                                    {!! $quickActionIcon('pill') !!}
                                </span>
                                <span class="home-action-label">{{ __('Medical') }}</span>
                            </button>
                            <ul class="dropdown-menu medical-dropdown">
                                @if ($isFeedEnabled('health'))
                                    <li><button class="dropdown-item" type="button" data-health-trigger><span
                                                class="nf-medical-icon" aria-hidden="true"><svg viewBox="0 0 24 24"
                                                    role="presentation" focusable="false">
                                                    <path d="M12 5v14M5 12h14" fill="none" stroke="currentColor"
                                                        stroke-width="2" stroke-linecap="round" />
                                                </svg></span>{{ __('Health') }}</button></li>
                                @endif
                                @if ($isFeedEnabled('temperature'))
                                    <li><button class="dropdown-item" type="button" data-temp-trigger><span
                                                class="nf-medical-icon" aria-hidden="true"><svg viewBox="0 0 24 24"
                                                    role="presentation" focusable="false">
                                                    <path d="M10 4a2 2 0 1 1 4 0v8.5a3.5 3.5 0 1 1-4 0V4z" fill="none"
                                                        stroke="currentColor" stroke-width="2" stroke-linejoin="round" />
                                                </svg></span>{{ __('Temperature') }}</button></li>
                                @endif
                                @if ($isFeedEnabled('medicine'))
                                    <li><button class="dropdown-item" type="button" data-medicine-trigger><span
                                                class="nf-medical-icon" aria-hidden="true"><svg viewBox="0 0 24 24"
                                                    role="presentation" focusable="false">
                                                    <path d="M7 7h10M9 5h6v4H9zM7 11h10v8H7z" fill="none"
                                                        stroke="currentColor" stroke-width="2" stroke-linecap="round" />
                                                </svg></span>{{ __('Medicine') }}</button></li>
                                @endif
                                @if ($isFeedEnabled('vaccine'))
                                    <li><button class="dropdown-item" type="button" data-vaccine-trigger><span
                                                class="nf-medical-icon" aria-hidden="true"><svg viewBox="0 0 24 24"
                                                    role="presentation" focusable="false">
                                                    <path d="M7 7l10 10M8 14l-2 2m12-8l-2 2M9 6l3 3M15 12l3 3"
                                                        fill="none" stroke="currentColor" stroke-width="2"
                                                        stroke-linecap="round" />
                                                </svg></span>{{ __('Vaccine') }}</button></li>
                                @endif
                                @if ($isFeedEnabled('doctor_visit'))
                                    <li><button class="dropdown-item" type="button" data-doctor-visit-trigger><span
                                                class="nf-medical-icon" aria-hidden="true"><svg viewBox="0 0 24 24"
                                                    role="presentation" focusable="false">
                                                    <path d="M6 9h12M7 5h10l-1 4H8zM6 9v10h12V9" fill="none"
                                                        stroke="currentColor" stroke-width="2" stroke-linejoin="round" />
                                                </svg></span>{{ __('GP visit') }}</button></li>
                                @endif
                                @if ($isFeedEnabled('height'))
                                    <li><button class="dropdown-item" type="button" data-height-trigger><span
                                                class="nf-medical-icon" aria-hidden="true"><svg viewBox="0 0 24 24"
                                                    role="presentation" focusable="false">
                                                    <path d="M6 4v16M6 8h4M6 12h4M6 16h4" fill="none"
                                                        stroke="currentColor" stroke-width="2" stroke-linecap="round" />
                                                </svg></span>{{ __('Height') }}</button></li>
                                @endif
                                @if ($isFeedEnabled('weight'))
                                    <li><button class="dropdown-item" type="button" data-weight-trigger><span
                                                class="nf-medical-icon" aria-hidden="true"><svg viewBox="0 0 24 24"
                                                    role="presentation" focusable="false">
                                                    <path d="M6 9a6 6 0 0 1 12 0v7H6zM9 9a3 3 0 0 1 6 0" fill="none"
                                                        stroke="currentColor" stroke-width="2" stroke-linejoin="round" />
                                                </svg></span>{{ __('Weight') }}</button></li>
                                @endif
                                @if ($isFeedEnabled('head_size'))
                                    <li><button class="dropdown-item" type="button" data-head-size-trigger><span
                                                class="nf-medical-icon" aria-hidden="true"><svg viewBox="0 0 24 24"
                                                    role="presentation" focusable="false">
                                                    <path d="M12 4a6 6 0 0 1 6 6v6H6v-6a6 6 0 0 1 6-6z" fill="none"
                                                        stroke="currentColor" stroke-width="2" stroke-linejoin="round" />
                                                </svg></span>{{ __('Head Size') }}</button></li>
                                @endif
                                @if ($isFeedEnabled('teething'))
                                    <li><button class="dropdown-item" type="button" data-teething-trigger><span
                                                class="nf-medical-icon" aria-hidden="true"><svg viewBox="0 0 24 24"
                                                    role="presentation" focusable="false">
                                                    <path d="M7 9h10v6l-2 4-3-3-3 3-2-4z" fill="none"
                                                        stroke="currentColor" stroke-width="2" stroke-linejoin="round" />
                                                </svg></span>{{ __('Teething') }}</button></li>
                                @endif
                            </ul>
                        </div>
                    @endif
                    @if ($isFeedEnabled('mood'))
                        <button type="button" class="home-action-item" data-mood-trigger>
                            <span class="home-action-icon">
                                {!! $quickActionIcon('mood') !!}
                            </span>
                            <span class="home-action-label">{{ __('Mood') }}</span>
                        </button>
                    @endif
                    @if ($isFeedEnabled('milestone'))
                        {{-- Moved to Tracking > Learning Evidence; kept hidden so feed edits can reuse the modal. --}}
                        <button type="button" class="home-action-item d-none" data-milestone-trigger>
                            <span class="home-action-icon">
                                {!! $quickActionIcon('milestone') !!}
                            </span>
                            <span class="home-action-label">{{ __('Milestone') }}</span>
                        </button>
                    @endif

                    @if ($isFeedEnabled('document'))
                        {{-- Moved to Tracking > Learning Evidence; kept hidden so feed edits can reuse the modal. --}}
                        <button type="button" class="home-action-item d-none" data-document-trigger>
                            <span class="home-action-icon">
                                {!! $quickActionIcon('document') !!}
                            </span>
                            <span class="home-action-label">{{ __('Document') }}</span>
                        </button>
                    @endif

                    @if ($isFeedEnabled('incident_report'))
                        <button type="button" class="home-action-item" data-incident-trigger>
                            <span class="home-action-icon">
                                {!! $quickActionIcon('warning') !!}
                            </span>
                            <span class="home-action-label">{{ __('Incident Report') }}</span>
                        </button>
                    @endif

                    @if ($isFeedEnabled('need'))
                        <button type="button" class="home-action-item" data-need-trigger>
                            <span class="home-action-icon">
                                {!! $quickActionIcon('bell') !!}
                            </span>
                            <span class="home-action-label">{{ __('Need') }}</span>
                        </button>
                    @endif


                    @if ($isFeedEnabled('behavior'))
                        <button type="button" class="home-action-item" data-behavior-trigger>
                            <span class="home-action-icon">
                                {!! $quickActionIcon('activity') !!}
                            </span>
                            <span class="home-action-label">{{ __('Behaviour') }}</span>
                        </button>
                    @endif
                    @if ($isFeedEnabled('lesson'))
                        <button type="button" class="home-action-item" data-lesson-trigger>
                            <span class="home-action-icon">
                                {!! $quickActionIcon('document') !!}
                            </span>
                            <span class="home-action-label">{{ __('Lesson') }}</span>
                        </button>
                    @endif
                    @if ($isFeedEnabled('observation'))
                        {{-- Moved to Tracking > Learning Evidence; kept hidden so feed edits can reuse the modal. --}}
                        <button type="button" class="home-action-item d-none" data-observation-trigger>
                            <span class="home-action-icon">
                                {!! $quickActionIcon('camera') !!}
                            </span>
                            <span class="home-action-label">{{ __('Observation') }}</span>
                        </button>
                    @endif
                    @if ($isFeedEnabled('name_to_face'))
                        <button type="button" class="home-action-item" data-name-to-face-trigger>
                            <span class="home-action-icon">
                                {!! $quickActionIcon('users') !!}
                            </span>
                            <span class="home-action-label">{{ __('Name to face') }}</span>
                        </button>
                    @endif
                    @if ($isFeedEnabled('nursing'))
                        <button type="button" class="home-action-item" data-nursing-trigger>
                            <span class="home-action-icon">
                                {!! $quickActionIcon('health') !!}
                            </span>
                            <span class="home-action-label">{{ __('Nursing') }}</span>
                        </button>
                    @endif
                    @if ($isFeedEnabled('pumping'))
                        <button type="button" class="home-action-item" data-pumping-trigger>
                            <span class="home-action-icon">
                                {!! $quickActionIcon('bottle') !!}
                            </span>
                            <span class="home-action-label">{{ __('Pumping') }}</span>
                        </button>
                    @endif
                    @if ($isFeedEnabled('bath'))
                        <button type="button" class="home-action-item" data-bath-trigger>
                            <span class="home-action-icon">
                                {!! $quickActionIcon('bath') !!}
                            </span>
                            <span class="home-action-label">{{ __('Bath') }}</span>
                        </button>
                    @endif
                    </div>
