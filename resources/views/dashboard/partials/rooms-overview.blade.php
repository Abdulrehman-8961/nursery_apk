                    <section class="nf-card nf-rooms-card" data-dashboard-part="rooms-overview">
                        <div class="nf-card-header nf-side-header">
                            <div>
                                <h2 class="nf-card-title">{{ __('Rooms Overview') }}</h2>
                                <div class="nf-card-subtitle">{{ __('Attendance and staffing by room') }}</div>
                            </div>
                            <span class="nf-badge" data-dashboard-room-count>{{ $visibleRoomStats->count() }} rooms</span>
                        </div>

                        <div class="nf-room-list" data-dashboard-rooms>
                            @forelse ($visibleRoomStats as $room)
                                <a class="nf-room-row" href="{{ route('home', array_filter(['room_id' => $room['id'], 'date' => $selectedDate ?? null])) }}"
                                    data-dashboard-room-link data-room-id="{{ $room['id'] }}">
                                    <span class="nf-room-icon" aria-hidden="true">
                                        <i class="fa-solid fa-crib"></i>
                                    </span>
                                    <span class="nf-room-identity">
                                        <strong>{{ $room['name'] }}</strong>
                                        <small>{{ $room['registered'] }} {{ $room['registered'] === 1 ? 'child' : 'children' }}</small>
                                    </span>
                                    <span class="nf-room-status is-{{ $room['ratio_tone'] }}">{{ $room['ratio_status'] }}</span>
                                    <i class="fa-solid fa-chevron-right nf-room-arrow" aria-hidden="true"></i>
                                    <span class="nf-room-metrics">
                                        <span><strong>{{ $room['present'] }}</strong>/<strong>{{ $room['registered'] }}</strong> {{ __('present') }}</span>
                                        <span><strong>{{ $room['staff'] }}</strong> {{ __('staff') }}</span>
                                        <span>{{ __('Ratio') }} <strong>{{ $room['ratio_label'] }}</strong></span>
                                    </span>
                                </a>
                            @empty
                                <div class="nf-empty-state">{{ __('No rooms available.') }}</div>
                            @endforelse
                        </div>
                    </section>
