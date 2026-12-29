@php
    $calendarItems = collect($dashboardCalendarItems ?? $calendarSummaryItems ?? []);
    $calendarMonth = $dashboardCalendarMonth ?? now()->startOfMonth();
    $calendarEventsByDate = $calendarItems->groupBy(fn ($event) => $event['date']->format('Y-m-d'));
    $calendarGridStart = $calendarMonth->copy()->startOfWeek(\Carbon\Carbon::MONDAY);
    $calendarGridEnd = $calendarMonth->copy()->endOfMonth()->endOfWeek(\Carbon\Carbon::SUNDAY);
    $calendarEventPayload = $calendarItems->map(fn ($event) => [
        'key' => $event['key'],
        'date' => $event['date']->format('Y-m-d'),
        'date_label' => $event['date']->format('d/m/Y'),
        'title' => $event['title'],
        'description' => $event['description'] ?: 'No additional details provided.',
        'category' => str_replace('_', ' ', ucfirst($event['category'] ?: 'general')),
        'priority' => ucfirst($event['priority'] ?: 'planned'),
        'source' => ucfirst($event['source'] ?: 'calendar'),
        'url' => $event['url'],
    ])->values();
@endphp

<div class="nf-dashboard-calendar" data-dashboard-calendar>
    <div class="nf-dashboard-calendar-toolbar">
        <div class="nf-dashboard-calendar-month-control">
            <button type="button" class="nf-dashboard-calendar-month-select" data-dashboard-calendar-month-trigger
                aria-haspopup="dialog">
                <i class="fa-regular fa-calendar-days" aria-hidden="true"></i>
                <strong>{{ $calendarMonth->format('F Y') }}</strong>
                <i class="fa-solid fa-chevron-down" aria-hidden="true"></i>
            </button>
            <input type="month" id="dashboardCalendarMonthInput" class="nf-dashboard-calendar-month-input"
                value="{{ $calendarMonth->format('Y-m') }}" data-dashboard-calendar-month-input
                aria-label="Select calendar month">
        </div>
    </div>
    <div class="nf-dashboard-calendar-weekdays" aria-hidden="true">
        @foreach (['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'] as $weekday)
            <span>{{ $weekday }}</span>
        @endforeach
    </div>
    <div class="nf-dashboard-calendar-grid">
        @for ($date = $calendarGridStart->copy(); $date->lte($calendarGridEnd); $date->addDay())
            @php
                $dateKey = $date->format('Y-m-d');
                $dateEvents = $calendarEventsByDate->get($dateKey, collect());
                $isCurrentMonth = $date->month === $calendarMonth->month;
                $isToday = $dateKey === now()->toDateString();
                $dayClasses = trim(implode(' ', [
                    'nf-dashboard-calendar-day',
                    $isCurrentMonth ? '' : 'is-outside-month',
                    $isToday ? 'is-today' : '',
                    $dateEvents->isEmpty() ? 'is-empty' : '',
                    $dateEvents->isNotEmpty() ? 'has-events' : '',
                ]));
            @endphp
            @if ($dateEvents->isNotEmpty())
                <button type="button" class="{{ $dayClasses }}" data-calendar-date="{{ $dateKey }}"
                    aria-label="View tasks for {{ $date->format('d/m/Y') }}">
                    <span class="nf-dashboard-calendar-day-number">{{ $date->day }}</span>
                    <span class="nf-dashboard-calendar-events">
                        @foreach ($dateEvents->take(2) as $event)
                            <span class="nf-dashboard-calendar-event is-{{ $event['priority'] === 'high' ? 'high' : ($event['priority'] === 'medium' ? 'medium' : 'low') }}" title="{{ $event['title'] }}">
                                {{ \Illuminate\Support\Str::limit($event['title'], 14) }}
                            </span>
                        @endforeach
                        @if ($dateEvents->count() > 2)
                            <span class="nf-dashboard-calendar-more">+{{ $dateEvents->count() - 2 }} more</span>
                        @endif
                    </span>
                </button>
            @else
                <span class="{{ $dayClasses }}" aria-hidden="true">
                    <span class="nf-dashboard-calendar-day-number">{{ $date->day }}</span>
                </span>
            @endif
        @endfor
    </div>
</div>

<script type="application/json" data-dashboard-calendar-events>@json($calendarEventPayload)</script>
