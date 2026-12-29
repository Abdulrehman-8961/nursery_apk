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
