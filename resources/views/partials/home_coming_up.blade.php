{{-- Section 5: "Coming Up" is a short list of the next events, not an empty month calendar. --}}
@php
    $comingUp = collect($calendarSummaryItems ?? [])->take(5);
@endphp
@if ($comingUp->isEmpty())
    <div class="text-muted small">{{ __('Nothing coming up.') }} <a href="{{ route('calendar.index') }}">{{ __('Open the calendar') }}</a></div>
@else
    <ul class="nf-coming-up-list list-unstyled mb-0" data-coming-up-list>
        @foreach ($comingUp as $event)
            <li class="nf-coming-up-item">
                <a href="{{ $event['url'] ?? route('calendar.index') }}" class="d-flex gap-3 text-decoration-none text-reset py-2">
                    <span class="nf-coming-up-date text-center">
                        <strong class="d-block">{{ $event['date']->format('d') }}</strong>
                        <small class="text-muted">{{ $event['date']->format('M') }}</small>
                    </span>
                    <span class="flex-grow-1">
                        <span class="d-block fw-semibold">{{ $event['title'] }}</span>
                        <small class="text-muted">{{ $event['date']->format('l d/m/Y') }}@if (!empty($event['category'])) · {{ str_replace('_', ' ', ucfirst($event['category'])) }}@endif</small>
                    </span>
                </a>
            </li>
        @endforeach
    </ul>
    <a class="nf-side-link d-inline-block mt-2" href="{{ route('calendar.index') }}">{{ __('Open calendar') }}</a>
@endif
