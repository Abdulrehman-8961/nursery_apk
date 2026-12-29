                    <div class="nf-card nf-alert-card" data-dashboard-part="needs-attention">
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
