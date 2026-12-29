                    <div class="nf-card nf-schedule-card" data-dashboard-part="coming-up">
                        <div class="nf-card-header nf-side-header"><h2 class="nf-card-title">{{ __('Coming Up') }}</h2><a class="nf-side-link" href="{{ route('calendar.index') }}">{{ __('View calendar') }}</a></div>
                        <div class="nf-side-list">@include('partials.home_coming_up', ['calendarSummaryItems' => $calendarSummaryItems ?? collect()])</div>
                    </div>
