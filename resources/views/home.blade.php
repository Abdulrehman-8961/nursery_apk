@extends('layouts.app')

@section('page_heading')
    @php
        $topbarUserName = trim((string) (auth()->user()?->name ?? 'nursery'));
    @endphp
    <span class="home-topbar-welcome">Good morning, {{ $topbarUserName !== '' ? $topbarUserName : 'nursery' }}! <span aria-hidden="true">&#128075;</span></span>
@endsection

@push('styles')
    <link rel="stylesheet" href="{{ asset('public/css/home.css') }}?v={{ @filemtime(public_path('css/home.css')) }}">
@endpush



@section('content')
    @php
        $roomOptions = $rooms ?? collect();
        $roomSelection = $selectedRoomId ?? null;
        $nurseryTimezone = ($nursery->timezone ?? null) ?: config('app.timezone');
        $nurseryNow = now($nurseryTimezone);
        $nurseryTodayDate = $nurseryNow->toDateString();
        $enabledActionKeys = $enabledActions ?? null;
        $isFeedEnabled = function (string $key) use ($enabledActionKeys) {
            if (!is_array($enabledActionKeys)) {
                return true;
            }
            return in_array($key, $enabledActionKeys, true);
        };
        $medicalEnabled = collect([
            'health',
            'temperature',
            'medicine',
            'vaccine',
            'doctor_visit',
            'height',
            'weight',
            'head_size',
            'teething',
        ])->contains(fn($key) => $isFeedEnabled($key));
        $dashboardUser = auth()->user();
        $greetingHour = (int) $nurseryNow->format('G');
        $dashboardGreeting =
            $greetingHour < 12 ? 'Good morning' : ($greetingHour < 17 ? 'Good afternoon' : 'Good evening');
        $selectedRoom = $roomSelection
            ? $roomOptions->firstWhere('id', (int) $roomSelection)
            : null;
        $selectedRoomName = $selectedRoom?->name ?? 'All rooms';
        $allChildrenCollection = $allChildren instanceof \Illuminate\Support\Collection
            ? $allChildren
            : collect($allChildren ?? []);
        $presentChildrenCollection = $children instanceof \Illuminate\Support\Collection
            ? $children
            : collect($children ?? []);
        $presentChildIds = $presentChildrenCollection->pluck('id')->map(fn($id) => (int) $id);
        $sleepingChildIds = collect(array_keys($activeSleepsByChildId ?? []))->map(fn($id) => (int) $id);
        $registeredChildrenCount = $allChildrenCollection->count();
        $presentChildrenCount = $presentChildrenCollection->count();
        $absentChildrenCount = max($registeredChildrenCount - $presentChildrenCount, 0);
        $sleepingChildrenCount = $sleepingChildIds->count();
        $reminderItemsCollection = $reminderItems instanceof \Illuminate\Support\Collection
            ? $reminderItems
            : collect($reminderItems ?? []);
        $alertItemsCollection = isset($alertItems)
            ? ($alertItems instanceof \Illuminate\Support\Collection ? $alertItems : collect($alertItems ?? []))
            : $reminderItemsCollection;
        $reminderCount = $reminderItemsCollection->count();
        $alertCount = $alertItemsCollection->count();
        $medicineReminderCount = $reminderItemsCollection
            ->filter(fn($item) => ($item['type'] ?? null) === 'medicine_reminder')
            ->count();
        $feedItemCount =
            $feedItems instanceof \Illuminate\Pagination\LengthAwarePaginator
                ? $feedItems->total()
                : collect($feedItems ?? [])->count();
        $dashboardTopMetrics = $dashboardTopMetrics ?? [
            'children_count' => $registeredChildrenCount,
            'rooms_count' => $roomOptions->count(),
            'staff_count' => 0,
            'ratio_label' => 'No staff',
            'ratio_status' => 'Review',
            'ratio_status_tone' => 'warning',
            'alert_reminder_count' => $alertCount,
            'sleeping_count' => $sleepingChildrenCount,
            'activity_update_count' => $feedItemCount,
            'medication_due_count' => $medicineReminderCount,
            'incident_open_count' => 0,
            'pickup_count' => 0,
        ];
        $enabledActionCount = is_array($enabledActionKeys) ? count($enabledActionKeys) : 0;
        // Rooms Overview uses the same ratio check as the top card (App\Support\StaffRatio):
        // staff signed in now against children present.
        $signedInStaffIds = \App\Support\StaffRatio::signedInStaffIds($nursery, $selectedDate ?? null);
        $roomStats = $roomOptions->map(function ($room) use (
            $allChildrenCollection,
            $presentChildIds,
            $sleepingChildIds,
            $signedInStaffIds
        ) {
            $roomChildren = $allChildrenCollection->where('room_id', $room->id);
            $registered = $roomChildren->count();
            $present = $roomChildren->filter(fn($child) => $presentChildIds->contains((int) $child->id))->count();
            $sleeping = $roomChildren->filter(fn($child) => $sleepingChildIds->contains((int) $child->id))->count();
            $staffIn = $room->staff()->where('role', 'staff')->whereIn('users.id', $signedInStaffIds->all() ?: [0])->count();

            return [
                'id' => $room->id,
                'name' => $room->name,
                'registered' => $registered,
                'present' => $present,
                'sleeping' => $sleeping,
                'staff' => $staffIn,
                'ratio' => \App\Support\StaffRatio::check($present, $staffIn, \App\Support\StaffRatio::allowedFor($room), $room->name),
                'percent' => $registered > 0 ? min(100, round(($present / $registered) * 100)) : 0,
            ];
        });
        $visibleRoomStats = $selectedRoom
            ? $roomStats->where('id', (int) $selectedRoom->id)->values()
            : $roomStats->take(4)->values();
        $feedItemsCollection =
            $feedItems instanceof \Illuminate\Pagination\LengthAwarePaginator
                ? $feedItems->getCollection()
                : collect($feedItems ?? []);
        $activityIconMap = [
            'message' => 'fa-regular fa-message',
            'bottle' => 'fa-solid fa-bottle-water',
            'diaper' => 'fa-solid fa-baby',
            'sleep' => 'fa-solid fa-moon',
            'activity' => 'fa-solid fa-puzzle-piece',
            'photo' => 'fa-solid fa-camera',
            'diary' => 'fa-solid fa-book',
            'solid' => 'fa-solid fa-utensils',
            'potty' => 'fa-solid fa-toilet',
            'cup' => 'fa-solid fa-mug-saucer',
            'medicine' => 'fa-solid fa-capsules',
            'medicine_reminder' => 'fa-solid fa-capsules',
            'incident_report' => 'fa-solid fa-triangle-exclamation',
            'observation' => 'fa-solid fa-eye',
            'sign' => 'fa-solid fa-door-open',
        ];
        $activityLabelMap = [
            'message' => 'Message',
            'bottle' => 'Bottle',
            'diaper' => 'Nappy',
            'sleep' => 'Sleep',
            'activity' => 'Activity',
            'photo' => 'Photo',
            'diary' => 'Diary',
            'solid' => 'Meal',
            'potty' => 'Potty',
            'cup' => 'Drink',
            'health' => 'Health',
            'temperature' => 'Temperature',
            'medicine' => 'Medication',
            'medicine_reminder' => 'Medication',
            'vaccine' => 'Vaccine',
            'doctor_visit' => 'Doctor',
            'height' => 'Height',
            'weight' => 'Weight',
            'head_size' => 'Head size',
            'teething' => 'Teething',
            'mood' => 'Mood',
            'milestone' => 'Milestone',
            'document' => 'Document',
            'incident_report' => 'Incident',
            'need' => 'Need',
            'behavior' => 'Behaviour',
            'lesson' => 'Lesson',
            'observation' => 'Observation',
            'name_to_face' => 'Register',
            'nursing' => 'Nursing',
            'pumping' => 'Pumping',
            'bath' => 'Bath',
            'sign' => 'Register',
        ];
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
                'ruler' => '<path d="M4 19 19 4l1 1L5 20Z"/><path d="m8 15 1.5 1.5"/><path d="m11 12 1.5 1.5"/><path d="m14 9 1.5 1.5"/>',
                'scale' => '<path d="M6 6h12"/><path d="M12 6v15"/><path d="M6 6 3 14h6L6 6Z"/><path d="m18 6-3 8h6l-3-8Z"/>',
                'tooth' => '<path d="M8 3c1.7 0 2.6 1 4 1s2.3-1 4-1c2.5 0 4 2.1 4 4.7 0 3.8-2.6 11.3-5 11.3-1.4 0-1.1-4-3-4s-1.6 4-3 4C6.6 19 4 11.5 4 7.7 4 5.1 5.5 3 8 3Z"/>',
                'users' => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.9"/><path d="M16 3.1a4 4 0 0 1 0 7.8"/>',
                'warning' => '<path d="M10.3 3.9 1.8 18a2 2 0 0 0 1.7 3h17a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0Z"/><path d="M12 9v4"/><path d="M12 17h.01"/>',
            ];

            return '<svg class="nf-action-svg" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" aria-hidden="true" focusable="false">' .
                ($icons[$name] ?? $icons['activity']) .
                '</svg>';
        };
        $latestChildActivityById = [];
        foreach ($feedItemsCollection as $feedItem) {
            $model = $feedItem['model'] ?? null;
            $type = $feedItem['type'] ?? 'activity';
            $time = $feedItem['time'] ?? ($model?->created_at ?? null);
            $childrenForItem = $model && isset($model->children) ? $model->children : collect();
            foreach ($childrenForItem as $activityChild) {
                $childId = (int) $activityChild->id;
                if (isset($latestChildActivityById[$childId])) {
                    continue;
                }
                $latestChildActivityById[$childId] = [
                    'label' => $activityLabelMap[$type] ?? ucwords(str_replace('_', ' ', (string) $type)),
                    'icon' => $activityIconMap[$type] ?? 'fa-solid fa-circle-dot',
                    'time' => $time,
                    'type' => $type,
                ];
            }
        }
        $reminderChildIds = $reminderItemsCollection
            ->filter(fn($item) => ($item['type'] ?? null) === 'medicine_reminder' && isset($item['model']))
            ->flatMap(fn($item) => $item['model']->children?->pluck('id') ?? collect())
            ->map(fn($id) => (int) $id)
            ->unique()
            ->values();
        $overviewChildren = $allChildrenCollection;
        $dashboardScheduleSlots = $dashboardScheduleSlots ?? collect();
        $dashboardScheduleDateLabel = \Carbon\Carbon::parse($selectedDate ?? $nurseryTodayDate)->format('d/m/Y');
        $medicineReminderCount = (int) ($dashboardTopMetrics['medication_due_count'] ?? $medicineReminderCount);
        $incidentOpenCount = (int) ($dashboardTopMetrics['incident_open_count'] ?? 0);
        // Real status for the day (website and app share it): never "Complete" when nothing was recorded.
        $complianceRows = \App\Support\TodayCompliance::rows(
            $nursery,
            $selectedDate ?? $nurseryTodayDate,
            $selectedRoomId ? (int) $selectedRoomId : null,
            $dashboardTopMetrics ?? [],
            $sleepingChildrenCount,
            $absentChildrenCount,
            $presentChildrenCount,
        );
    @endphp
    <!-- NF-UI-004: Control board layout + timeline structure (no color changes) -->
    <link rel="stylesheet" href="{{ asset('public/css/home-dashboard.css') }}?v={{ @filemtime(public_path('css/home-dashboard.css')) }}">
    <style>
        /* The ratio card is only red with a warning icon when the ratio needs attention. */
        .nf-reference-dashboard .nf-reference-summary .nf-stat-card.nf-stat-ratio.is-ok .nf-stat-value { color: #1f2937; }
        .nf-reference-dashboard .nf-reference-summary .nf-stat-card.nf-stat-ratio.is-ok .nf-stat-label { color: #5a6576; }
        .nf-reference-dashboard .nf-reference-summary .nf-stat-card.nf-stat-ratio.is-ok .nf-stat-icon { color: #09956d; background: #eaf8f3; }
    </style>

    <!-- NF-UI-003: Control board layout wrapper (no color changes) -->
    <div class="home-shell nf-controlboard nf-dashboard nf-reference-dashboard">
        <div class="home-left">
            <div class="home-action-rail">
                <button class="home-action-toggle d-md-none" type="button" data-bs-toggle="collapse"
                    data-bs-target="#quickActions" aria-expanded="false" aria-controls="quickActions">
                    <span>{{ __('Quick actions') }}</span>
                    <span class="home-action-toggle-icon" aria-hidden="true"></span>
                </button>
                <div class="home-action-heading d-none d-md-flex justify-content-between align-items-center">
                    <span>{{ __('Quick actions') }}</span>
                    <!-- NF-UI-009: Customize icon in header -->
                    <a class="btn btn-link p-0 home-action-customize" href="{{ route('home.customize') }}"
                        aria-label="Customise quick actions">
                        <i class="fa-solid fa-pen" aria-hidden="true"></i>
                    </a>
                </div>
                <div class="home-action-grid collapse d-md-grid" id="quickActions">
                    @include('partials.home_quick_actions', ['enabledActions' => $enabledActionKeys])
                </div>
            </div>
        </div>

        <div class="home-main">
            <div class="feed-header">
                <div class="home-room-bar">
                    <form method="GET" action="{{ route('home') }}" class="home-room-form" data-room-form>
                        <label for="roomSelect" class="form-label mb-0">{{ __('Room') }}</label>
                        <span class="nf-top-icon is-green">
                            <i class="fa-regular fa-square-check" aria-hidden="true"></i>
                        </span>
                        <select id="roomSelect" name="room_id" class="form-select">
                            <option value="">{{ __('All rooms') }}</option>
                            @foreach ($roomOptions as $room)
                                <option value="{{ $room->id }}" @selected($roomSelection == $room->id)>{{ $room->name }}
                                </option>
                            @endforeach
                        </select>
                    </form>
                </div>
                <div class="nf-top-metrics" aria-label="Dashboard summary">
                    <div class="nf-top-metric">
                        <span class="nf-top-icon is-blue"><i class="fa-solid fa-users" aria-hidden="true"></i></span>
                        <strong data-top-children-count-legacy>{{ $dashboardTopMetrics['children_count'] }}</strong>
                        <span>{{ __('Children') }}</span>
                    </div>
                    <div class="nf-top-metric">
                        <span class="nf-top-icon"><i class="fa-regular fa-user" aria-hidden="true"></i></span>
                        <strong data-top-staff-count-legacy>{{ $dashboardTopMetrics['staff_count'] }}</strong>
                        <span>{{ __('Staff') }}</span>
                    </div>
                    <div class="nf-top-metric">
                        <span class="nf-top-icon is-slate"><i class="fa-regular fa-clipboard" aria-hidden="true"></i></span>
                        <span>{{ __('Ratio') }}</span>
                        <strong data-top-ratio-label-legacy>{{ $dashboardTopMetrics['ratio_label'] }}</strong>
                        <em class="nf-top-status is-{{ $dashboardTopMetrics['ratio_status_tone'] }}" data-top-ratio-status-legacy>
                            {{ $dashboardTopMetrics['ratio_status'] }}
                        </em>
                    </div>
                </div>
                <div class="home-feed-header">
                    <div class="home-feed-date nf-date-control">
                        <button type="button" class="nf-icon-btn home-date-nav" aria-label="Previous day">
                            <i class="fa-solid fa-chevron-left" aria-hidden="true"></i>
                        </button>
                        <button type="button" class="btn btn-link p-0 home-date-label" data-home-date>
                            {{ ($selectedDate ?? $nurseryTodayDate) === $nurseryTodayDate ? 'Today, ' : '' }}{{ \Carbon\Carbon::parse($selectedDate ?? $nurseryTodayDate)->format('d/m/Y') }}
                        </button>
                        <button type="button" class="nf-icon-btn home-date-nav" aria-label="Next day">
                            <i class="fa-solid fa-chevron-right" aria-hidden="true"></i>
                        </button>
                        <i class="fa-regular fa-calendar nf-top-date-icon" aria-hidden="true"></i>
                        <input type="date" class="home-date-picker" data-home-date-input
                            value="{{ $selectedDate ?? $nurseryTodayDate }}">
                    </div>
                    {{-- <a href="#quickActions" class="nf-primary-action" data-quick-add-trigger>
                        <i class="fa-solid fa-plus" aria-hidden="true"></i>
                        <span>Quick Add</span>
                    </a> --}}
                    @if (config('app.instance') === 'local')
                        <div class="home-feed-tools">
                            <form method="POST" action="{{ route('home.logs.clear') }}" class="d-inline-block"
                                onsubmit="return confirm('Clear only today\\'s dashboard logs across all rooms?');">
                                @csrf
                                <input type="hidden" name="scope" value="today">
                                <button type="submit" class="btn btn-outline-warning btn-sm home-clear-logs-button">
                                    <i class="fa-solid fa-calendar-day" aria-hidden="true"></i>
                                    <span>{{ __('Clear Logs') }}</span>
                                </button>
                            </form>
                            {{-- <form method="POST" action="{{ route('home.logs.clear') }}" class="d-inline-block"
                                onsubmit="return confirm('Clear all dashboard logs across all rooms and dates?');">
                                @csrf
                                <input type="hidden" name="scope" value="all">
                                <button type="submit" class="btn btn-outline-danger btn-sm home-clear-logs-button">
                                    <i class="fa-solid fa-trash-can" aria-hidden="true"></i>
                                    <span>Clear All Logs</span>
                                </button>
                            </form> --}}
                        </div>
                    @endif
                </div>
            </div>
            {{-- Section 5: a ratio problem is a red banner at the top. --}}
            <div class="alert alert-danger d-flex align-items-center gap-2 mb-2 {{ empty($dashboardTopMetrics['ratio_problem']) ? 'd-none' : '' }}"
                role="alert" data-ratio-banner>
                <i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i>
                <span data-ratio-banner-text>{{ $dashboardTopMetrics['ratio_problem'] ?? '' }}</span>
                <a class="alert-link ms-auto" href="{{ route('staff.records.sign-in-out') }}">{{ __('Staff sign in') }}</a>
            </div>
            <div class="nf-stats-grid nf-reference-summary" aria-label="Daily dashboard summary">
                <div class="nf-stat-card nf-stat-children">
                    <span class="nf-stat-icon"><i class="fa-solid fa-user-group" aria-hidden="true"></i></span>
                    <div class="nf-stat-body">
                        <div class="nf-stat-value" data-top-children-count>{{ $dashboardTopMetrics['children_count'] }}</div>
                        <div class="nf-stat-label">{{ __('Children') }}</div>
                    </div>
                </div>
                <div class="nf-stat-card nf-stat-present">
                    <span class="nf-stat-icon"><i class="fa-solid fa-circle-check" aria-hidden="true"></i></span>
                    <div class="nf-stat-body">
                        <div class="nf-stat-value" data-dashboard-present-count>{{ $presentChildrenCount }}</div>
                        <div class="nf-stat-label">{{ __('Present') }}</div>
                    </div>
                </div>
                {{-- Children not in today (registered minus present); updates with the other numbers. --}}
                <div class="nf-stat-card nf-stat-absent">
                    <span class="nf-stat-icon"><i class="fa-solid fa-user-xmark" aria-hidden="true"></i></span>
                    <div class="nf-stat-body">
                        <div class="nf-stat-value" data-dashboard-absent-count>{{ $dashboardTopMetrics['absent_children_count'] ?? max($dashboardTopMetrics['children_count'] - $presentChildrenCount, 0) }}</div>
                        <div class="nf-stat-label">{{ __('Absent today') }}</div>
                    </div>
                </div>
                <div class="nf-stat-card nf-stat-staff">
                    <span class="nf-stat-icon"><i class="fa-regular fa-user" aria-hidden="true"></i></span>
                    <div class="nf-stat-body">
                        <div class="nf-stat-value" data-top-staff-count>{{ $dashboardTopMetrics['staff_count'] }}</div>
                        <div class="nf-stat-label">{{ __('Staff') }}</div>
                    </div>
                </div>
                @php $ratioOk = ($dashboardTopMetrics['ratio_status_tone'] ?? '') === 'good'; @endphp
                <div class="nf-stat-card nf-stat-ratio {{ $ratioOk ? 'is-ok' : '' }}" data-top-ratio-card>
                    <span class="nf-stat-icon"><i class="fa-solid {{ $ratioOk ? 'fa-circle-check' : 'fa-triangle-exclamation' }}" aria-hidden="true" data-top-ratio-icon></i></span>
                    <div class="nf-stat-body">
                        <div class="nf-stat-value" data-top-ratio-label>{{ $dashboardTopMetrics['ratio_label'] }}</div>
                        <div class="nf-stat-label">{{ __('Ratio') }} <em class="nf-top-status is-{{ $dashboardTopMetrics['ratio_status_tone'] }}" data-top-ratio-status @if ($dashboardTopMetrics['ratio_status'] === '') hidden @endif>{{ $dashboardTopMetrics['ratio_status'] }}</em></div>
                    </div>
                </div>
                <button type="button" class="nf-reference-sign-button sign-in" data-reference-sign-in>
                    <i class="fa-solid fa-right-to-bracket" aria-hidden="true"></i>
                    <span>{{ __('Child Sign In') }}</span>
                </button>
                <button type="button" class="nf-reference-sign-button sign-out" data-reference-sign-out>
                    <i class="fa-solid fa-right-from-bracket" aria-hidden="true"></i>
                    <span>{{ __('Child Sign Out') }}</span>
                </button>
                {{-- Section 5: staff sign in beside child sign in, so the ratio updates by itself. --}}
                <a class="nf-reference-sign-button staff-sign" href="{{ route('staff.records.sign-in-out') }}">
                    <i class="fa-solid fa-id-badge" aria-hidden="true"></i>
                    <span>{{ __('Staff Sign In / Out') }}</span>
                </a>
            </div>
            @if (auth()->user()?->role === 'nursery')
                @if (session('status'))
                    <div class="alert alert-success home-clear-logs-status" data-clear-logs-status role="status"
                        aria-live="polite">
                        {{ session('status') }}
                    </div>
                @else
                    <div class="alert d-none home-clear-logs-status" data-clear-logs-status role="status"
                        aria-live="polite"></div>
                @endif
            @endif
            {{-- {{ dd($feedItems) }} --}}
            <div class="nf-main-grid">
                <div class="nf-stack nf-center-column">
                    <div class="nf-card nf-overview-card">
                    <div class="nf-children-section-head">
                        <div class="nf-panel-header">
                            <div>
                                <h2 class="nf-card-title" data-children-room-title>Children Today ({{ $registeredChildrenCount }})</h2>
                            </div>
                        </div>

                        <div class="nf-children-toolbar">
                            <div class="nf-child-search">
                                <i class="fa-solid fa-search" aria-hidden="true"></i>
                                <input type="search" data-children-search placeholder="Search child..."
                                    aria-label="Search children">
                            </div>
                            <nav class="nf-room-tabs" aria-label="Filter children by room">
                                <a class="nf-reference-room-tab {{ !$roomSelection ? 'is-active' : '' }}"
                                    href="{{ route('home', array_filter(['date' => $selectedDate ?? $nurseryTodayDate])) }}">
                                    All ({{ $registeredChildrenCount }})
                                </a>
                                @foreach ($roomOptions as $room)
                                    @php
                                        $roomChildCount = $allChildrenCollection->where('room_id', $room->id)->count();
                                    @endphp
                                    <a class="nf-reference-room-tab {{ (int) $roomSelection === (int) $room->id ? 'is-active' : '' }}"
                                        href="{{ route('home', array_filter(['room_id' => $room->id, 'date' => $selectedDate ?? $nurseryTodayDate])) }}">
                                        {{ $room->name }} ({{ $roomChildCount }})
                                    </a>
                                @endforeach
                            </nav>
                            <div class="nf-filter-pills nf-status-filter-controls" aria-label="Children attendance filters">
                                <button type="button" class="nf-badge is-active" data-children-filter="all"
                                    aria-pressed="true">All {{ $registeredChildrenCount }}</button>
                                <button type="button" class="nf-badge" data-children-filter="present"
                                    aria-pressed="false">Present {{ $presentChildrenCount }}</button>
                                <button type="button" class="nf-badge is-warning" data-children-filter="absent"
                                    aria-pressed="false">Absent {{ $absentChildrenCount }}</button>
                                {{-- Section 5: mark the children who have not arrived as absent, with a reason. --}}
                                <button type="button" class="nf-badge" data-bs-toggle="modal" data-bs-target="#markAbsentModal">
                                    {{ __('Mark remaining absent') }}
                                </button>
                                <button type="button" class="nf-children-view-toggle" data-children-view-toggle
                                    aria-label="Switch to list view" aria-pressed="false">
                                    <i class="fa-solid fa-list-ul"></i>
                                </button>
                            </div>
                        </div>
                    </div>

                    <div class="nf-children-grid">
                        @forelse ($overviewChildren as $child)
                            @php
                                $childInitial = $child->initials;
                                $childPhoto = $child->photoUrl();
                                $childRoomName = optional($roomOptions->firstWhere('id', $child->room_id))->name ?? 'No room';
                                $childIsPresent = $presentChildIds->contains((int) $child->id);
                                $childIsSleeping = $sleepingChildIds->contains((int) $child->id);
                                $childActivity = $latestChildActivityById[(int) $child->id] ?? null;
                                $childActivityType = $childActivity['type'] ?? null;
                                $childHasMedicationDue = $reminderChildIds->contains((int) $child->id);
                                $childHasMealCue = in_array($childActivityType, ['solid', 'bottle', 'cup'], true);
                                $childAlertTone = $childHasMedicationDue ? 'medication' : ($childHasMealCue ? 'meal' : '');
                                $childAlertLabel = $childHasMedicationDue ? 'Medication Due' : ($childHasMealCue ? 'Meal Due' : '');
                                if ($childIsSleeping) {
                                    $childStatusTone = 'sleeping';
                                    $childStatusLabel = 'Sleeping';
                                } elseif ($childAlertTone !== '') {
                                    $childStatusTone = $childAlertTone;
                                    $childStatusLabel = $childAlertLabel;
                                } elseif ($childIsPresent) {
                                    $childStatusTone = 'present';
                                    $childStatusLabel = 'Present';
                                } else {
                                    $childStatusTone = 'absent';
                                    $childAbsence = ($childAbsences ?? collect())->get((int) $child->id);
                                    $childStatusLabel = $childAbsence ? 'Absent · ' . $childAbsence->reasonLabel() : 'Absent';
                                }
                                // Same format for every child (App\Support\ChildAge), e.g. "1 year 2 months".
                                $childAge = \App\Support\ChildAge::label($child, $nurseryNow) ?? '';
                            @endphp
                            <div class="nf-child-card"
                                data-child-id="{{ $child->id }}"
                                data-child-status="{{ $childIsPresent ? 'present' : 'absent' }}"
                                @if (!$childIsPresent && ($childAbsences ?? collect())->has((int) $child->id)) data-child-absence-marked @endif
                                data-child-name="{{ $child->name }}"
                                data-child-age="{{ $childAge }}"
                                data-child-room="{{ $childRoomName }}"
                                data-child-photo="{{ $childPhoto ?? '' }}"
                                data-child-last-action="{{ $childActivity['label'] ?? ($childIsSleeping ? 'Sleep' : ($childIsPresent ? 'Checked in' : 'No update')) }}"
                                data-child-last-action-time="{{ optional($childActivity['time'] ?? null)->format('g:i A') ?: 'Today' }}"
                                data-child-alert-tone="{{ $childAlertTone }}"
                                data-child-alert-label="{{ $childAlertLabel }}"
                                data-child-search="{{ strtolower(trim(($child->name ?? '') . ' ' . $childRoomName . ' ' . $childAge)) }}"
                                role="button" tabindex="0" aria-label="Open actions for {{ $child->name }}">
                                <div class="nf-child-photo">
                                    <span class="nf-status-dot is-{{ $childStatusTone }}"></span>
                                    @if ($childPhoto)
                                        <img src="{{ $childPhoto }}" alt="{{ $child->name }}">
                                    @else
                                        {{ $childInitial }}
                                    @endif
                                </div>
                                <div class="nf-child-body">
                                    <div class="nf-child-name">{{ $child->name }}</div>
                                    <div class="nf-child-meta">{{ $childAge ? 'Age ' . $childAge : __(\App\Support\ChildAge::MISSING) }}</div>
                                    <div class="nf-child-status is-{{ $childStatusTone }}" data-child-status-label>{{ $childStatusLabel }}</div>
                                    <div class="nf-child-room">{{ $childRoomName }}</div>
                                    <div class="nf-last-action">
                                        <span>{{ __('Last action') }}</span>
                                        <strong>
                                            <i class="{{ $childActivity['icon'] ?? 'fa-regular fa-clock' }}"
                                                aria-hidden="true"></i>
                                            {{ $childActivity['label'] ?? ($childIsSleeping ? 'Sleep' : ($childIsPresent ? 'Checked in' : 'No update')) }}
                                        </strong>
                                        <small>{{ optional($childActivity['time'] ?? null)->format('g:i A') ?: 'Today' }}</small>
                                    </div>
                                    <div class="nf-child-actions">
                                        <span class="nf-mini-pill">
                                            <i class="fa-solid {{ $childIsPresent ? 'fa-circle-check' : 'fa-circle' }}"
                                                aria-hidden="true"></i>
                                            {{ $childIsPresent ? 'Present' : 'Away' }}
                                        </span>
                                        @if ($childIsSleeping)
                                            <span class="nf-mini-pill">
                                                <i class="fa-solid fa-moon" aria-hidden="true"></i>
                                                {{ __('Sleep') }}
                                            </span>
                                        @endif
                                    </div>
                                    <div class="nf-child-quick-actions" aria-label="Quick actions for {{ $child->name }}">
                                        <button type="button" class="nf-child-action is-green"
                                            data-child-quick-action="photo" data-child-id="{{ $child->id }}"
                                            aria-label="Photo for {{ $child->name }}">
                                            <i class="fa-solid fa-camera" aria-hidden="true"></i>
                                        </button>
                                        <button type="button" class="nf-child-action is-orange"
                                            data-child-quick-action="solid" data-child-id="{{ $child->id }}"
                                            aria-label="Meal for {{ $child->name }}">
                                            <i class="fa-solid fa-utensils" aria-hidden="true"></i>
                                        </button>
                                        <button type="button" class="nf-child-action is-purple"
                                            data-child-quick-action="sleep" data-child-id="{{ $child->id }}"
                                            aria-label="Sleep for {{ $child->name }}">
                                            <i class="fa-solid fa-moon" aria-hidden="true"></i>
                                        </button>
                                        <button type="button" class="nf-child-action"
                                            data-child-quick-action="more" data-child-id="{{ $child->id }}"
                                            aria-label="More actions for {{ $child->name }}">
                                            <i class="fa-solid fa-ellipsis" aria-hidden="true"></i>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        @empty
                            <div class="nf-empty-state">{{ __('No children available for this room.') }}</div>
                        @endforelse
                        <div class="nf-empty-state nf-child-search-empty is-hidden" data-child-search-empty>
                            {{ __('No children match this search.') }}
                        </div>
                    </div>

                        <div class="nf-children-footer">
                            <a class="nf-children-view-all" href="{{ route('children.index') }}">
                                <span>{{ __('View all children') }}</span>
                                <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
                            </a>
                        </div>

                    <button type="button" class="nf-children-prev" aria-label="Previous children">
                        <i class="fa-solid fa-chevron-left" aria-hidden="true"></i>
                    </button>

                    <button type="button" class="nf-children-next" aria-label="Next children">
                        <i class="fa-solid fa-chevron-right" aria-hidden="true"></i>
                    </button>

                        <div class="nf-children-dots" aria-hidden="true">
                            <span class="is-active"></span>
                            <span></span>
                            <span></span>
                            <span></span>
                        </div>
                    </div>

                    <section class="nf-card nf-reference-rooms-card">
                        <div class="nf-card-header">
                            <h2 class="nf-card-title">{{ __('Rooms Overview') }}</h2>
                            <span class="nf-card-subtitle">{{ __('Attendance and staffing by room') }}</span>
                        </div>
                        <div class="nf-reference-room-list">
                            @forelse ($visibleRoomStats as $room)
                                <a class="nf-reference-room-card" href="{{ route('home', array_filter(['room_id' => $room['id'], 'date' => $selectedDate ?? null])) }}">
                                    <span class="nf-reference-room-icon" aria-hidden="true"><i class="fa-solid fa-baby-carriage"></i></span>
                                    <span class="nf-reference-room-copy">
                                        <strong>{{ $room['name'] }}</strong>
                                        <small>{{ $room['registered'] }} {{ $room['registered'] === 1 ? 'child' : 'children' }} | {{ $room['present'] }} present | {{ $room['staff'] }} staff in</small>
                                        @if ($room['ratio']['issue'])
                                            <span class="nf-reference-room-issue"><i class="fa-solid fa-triangle-exclamation" aria-hidden="true"></i>{{ __($room['ratio']['issue']) }}</span>
                                        @elseif ($room['present'] === 0 && $room['registered'] > 0)
                                            <span class="text-muted small">{{ __('No children in yet') }}</span>
                                        @endif
                                    </span>
                                    <i class="fa-solid fa-chevron-right nf-reference-room-arrow" aria-hidden="true"></i>
                                </a>
                            @empty
                                <div class="nf-empty-state">{{ __('No rooms available.') }}</div>
                            @endforelse
                        </div>
                    </section>

                    <div class="nf-card nf-feed-card">
                        <div class="nf-card-header">
                            <div>
                                <h2 class="nf-card-title">{{ __('Recent Activity') }}</h2>
                                <div class="nf-card-subtitle">Live updates for {{ $selectedRoomName }}</div>
                            </div>
                            <a class="nf-side-link" href="#homeFeed">{{ __('View all activity') }}</a>
                        </div>
                        <div id="homeFeed" class="home-feed" data-home-feed>
                            @include('partials.home_feed', ['feedItems' => $feedItems])
                        </div>
                    </div>
                </div>

                <div class="nf-stack nf-right-column">
                    <div class="nf-card nf-alert-card">
                        <div class="nf-card-header nf-side-header">
                            <h2 class="nf-card-title">{{ __('Needs Attention') }}</h2>
                            <div class="nf-side-actions">
                                <span class="nf-alert-count" data-home-alert-count>{{ $alertCount }}</span>
                                <a class="nf-side-link"
                                    href="{{ route('home.alerts', array_filter(['room_id' => $roomSelection, 'date' => $selectedDate ?? $nurseryTodayDate])) }}"
                                    data-alert-view-all>
                                    {{ __('View all') }}
                                </a>
                            </div>
                        </div>
                        <div class="home-reminders" data-home-reminders>
                            @include('partials.home_reminders', [
                                'reminderItems' => $alertItemsCollection,
                                'selectedDate' => $selectedDate,
                            ])
                        </div>
                    </div>

                    <div class="nf-card nf-schedule-card nf-coming-up-card">
                        <div class="nf-coming-up-header">
                            <div class="nf-coming-up-heading">
                                <span class="nf-coming-up-icon" aria-hidden="true"><i class="fa-regular fa-calendar-days"></i></span>
                                <div>
                                    <h2 class="nf-card-title">{{ __('Coming Up') }}</h2>
                                    <p>{{ __('See and manage your upcoming tasks and important dates.') }}</p>
                                </div>
                            </div>
                        </div>
                        <div class="nf-side-list">
                            {{-- Month calendar back on the dashboard (client request, 26 Nov). --}}
                            @include('partials.home_calendar')
                            @include('partials.home_coming_up', ['calendarSummaryItems' => $calendarSummaryItems ?? collect()])
                        </div>
                    </div>

                    <div class="nf-card nf-schedule-card" data-dashboard-part="today-plan">
                        <div class="nf-card-header nf-side-header">
                            <h2 class="nf-card-title">{{ __('Today\'s Plan') }}</h2>
                            <a class="nf-side-link" href="{{ route('weekly-plans.index', ['date' => $selectedDate ?? $nurseryTodayDate]) }}">
                                <span>{{ __('View weekly plan') }}</span>
                                <i class="fa-regular fa-calendar" aria-hidden="true"></i>
                            </a>
                            <span class="visually-hidden" data-home-schedule-date>{{ $dashboardScheduleDateLabel }}</span>
                        </div>
                        <div class="nf-side-list" data-home-schedule>
                            @include('partials.home_schedule', [
                                'dashboardScheduleSlots' => $dashboardScheduleSlots,
                            ])
                        </div>
                    </div>

                    <div class="nf-card nf-compliance-card">
                        <div class="nf-card-header nf-side-header">
                            <h2 class="nf-card-title">{{ __('Today\'s Compliance') }}</h2>
                            <a class="nf-side-link" href="{{ route('reports.index') }}">{{ __('View report') }}</a>
                        </div>
                        <div class="nf-compliance-list">
                            @foreach ($complianceRows as $row)
                                <div class="nf-compliance-row">
                                    <span class="nf-compliance-icon is-{{ $row['tone'] }}">
                                        <i class="{{ $row['icon'] }}" aria-hidden="true"></i>
                                    </span>
                                    <div class="nf-compliance-label">
                                        {{ $row['label'] }}
                                    </div>
                                    <span class="nf-compliance-status is-{{ $row['statusTone'] }}"
                                        @if ($row['label'] === 'Registers') data-dashboard-signed-in-meta @endif>{{ $row['status'] }}</span>
                                </div>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>

            @include('dashboard.partials.child-slideout')
        </div>
    </div>

    {{-- Section 5: "Mark remaining children absent" with a reason. --}}
    <div class="modal fade" id="markAbsentModal" tabindex="-1" aria-labelledby="markAbsentTitle" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <form class="modal-content" method="POST" action="{{ route('child-absences.store') }}" data-mark-absent-form>
                @csrf
                <input type="hidden" name="date" value="{{ $selectedDate ?? $nurseryTodayDate }}">
                <div class="modal-header">
                    <h5 class="modal-title" id="markAbsentTitle">{{ __('Mark remaining children absent') }}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <p class="mb-2" data-mark-absent-summary>{{ __('Children who have not signed in today will be marked absent.') }}</p>
                    <label class="form-label" for="markAbsentReason">{{ __('Reason') }}</label>
                    <select class="form-select mb-3" id="markAbsentReason" name="reason" required>
                        @foreach (\App\Models\ChildAbsence::REASONS as $reasonKey => $reasonLabel)
                            <option value="{{ $reasonKey }}">{{ __($reasonLabel) }}</option>
                        @endforeach
                    </select>
                    <label class="form-label" for="markAbsentNote">{{ __('Note (optional)') }}</label>
                    <input class="form-control" id="markAbsentNote" name="note" maxlength="500">
                    <div class="text-danger small mt-2 d-none" data-mark-absent-error></div>
                </div>
                <div class="modal-footer">
                    <button type="submit" class="btn btn-primary">{{ __('Mark absent') }}</button>
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">{{ __('Cancel') }}</button>
                </div>
            </form>
        </div>
    </div>

    {{-- Logging forms: one partial per form in resources/views/home/modals. --}}
    @include('home.modals.dashboard-calendar-event')
    @include('home.modals.child-quick-actions')
    @include('home.modals.bottle')
    @include('home.modals.diaper')
    @include('home.modals.sleep')
    @include('home.modals.activity')
    @include('home.modals.sign-in-out')
    @include('home.modals.photo')
    @include('home.modals.diary')
    @include('home.modals.solid')
    @include('home.modals.potty')
    @include('home.modals.cup')
    @include('home.modals.health')
    @include('home.modals.temp')
    @include('home.modals.medicine')
    @include('home.modals.medicine-reminder')
    @include('home.modals.vaccine')
    @include('home.modals.doctor-visit')
    @include('home.modals.height')
    @include('home.modals.weight')
    @include('home.modals.head-size')
    @include('home.modals.teething')
    @include('home.modals.mood')
    @include('home.modals.milestone')
    @include('home.modals.document')
    @include('home.modals.incident')
    @include('home.modals.need')
    @include('home.modals.behavior')
    @include('home.modals.lesson')
    @include('home.modals.observation')
    @include('home.modals.name-to-face')
    @include('home.modals.nursing')
    @include('home.modals.pumping')
    @include('home.modals.bath')
    @include('home.modals.message')

    @include('home.partials.tablet-bar')

    @include('home.scripts')
@endsection
