            <div class="feed-header" data-dashboard-part="header">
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
                    @if ($isFeedEnabled('sign'))
                        <div class="nf-attendance-actions" data-dashboard-part="attendance-actions"
                            aria-label="Child attendance actions">
                            <button type="button" class="nf-primary-action nf-attendance-action is-sign-in"
                                data-sign-in-trigger data-dashboard-attendance-trigger="sign_in">
                                <i class="fa-solid fa-right-to-bracket" aria-hidden="true"></i>
                                <span>{{ __('Sign Child In') }}</span>
                            </button>
                            <button type="button" class="nf-primary-action nf-attendance-action is-sign-out"
                                data-sign-out-trigger data-dashboard-attendance-trigger="sign_out">
                                <i class="fa-solid fa-right-from-bracket" aria-hidden="true"></i>
                                <span>{{ __('Sign Child Out') }}</span>
                            </button>
                        </div>
                    @endif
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
                            {{ $nurseryNow->format('Y-m-d H:i:s A') }}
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
