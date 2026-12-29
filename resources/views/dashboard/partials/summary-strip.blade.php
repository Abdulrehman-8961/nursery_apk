            <div class="nf-stats-grid nf-summary-strip" data-dashboard-part="summary-strip" aria-label="Daily dashboard summary">
                <div class="nf-summary-item is-scope" data-dashboard-summary-scope>
                    <span class="nf-summary-icon is-green"><i class="fa-solid fa-layer-group" aria-hidden="true"></i></span>
                    <div class="nf-summary-body">
                        <strong data-dashboard-room-label>{{ $selectedRoomName }}</strong>
                        <span>{{ __('All Rooms') }}</span>
                    </div>
                </div>
                <div class="nf-summary-item">
                    <span class="nf-summary-icon is-blue"><i class="fa-solid fa-children" aria-hidden="true"></i></span>
                    <div class="nf-summary-body">
                        <strong data-top-children-count>{{ $dashboardTopMetrics['children_count'] }}</strong>
                        <span>{{ __('Children') }}</span>
                    </div>
                </div>
                <div class="nf-summary-item">
                    <span class="nf-summary-icon is-green"><i class="fa-solid fa-circle-check" aria-hidden="true"></i></span>
                    <div class="nf-summary-body">
                        <strong data-dashboard-present-count>{{ $presentChildrenCount }}</strong>
                        <span>{{ __('Present') }}</span>
                    </div>
                </div>
                <div class="nf-summary-item">
                    <span class="nf-summary-icon is-blue"><i class="fa-solid fa-user-group" aria-hidden="true"></i></span>
                    <div class="nf-summary-body">
                        <strong data-top-staff-count>{{ $dashboardTopMetrics['staff_count'] }}</strong>
                        <span>{{ __('Staff') }}</span>
                    </div>
                </div>
                <div class="nf-summary-item">
                    <span class="nf-summary-icon is-blue"><i class="fa-solid fa-building" aria-hidden="true"></i></span>
                    <div class="nf-summary-body">
                        <strong data-top-room-count>{{ $dashboardTopMetrics['rooms_count'] ?? $roomOptions->count() }}</strong>
                        <span>{{ __('Rooms') }}</span>
                    </div>
                </div>
                <div class="nf-summary-item">
                    <span class="nf-summary-icon is-amber"><i class="fa-solid fa-scale-balanced" aria-hidden="true"></i></span>
                    <div class="nf-summary-body">
                        <strong data-top-ratio-label>{{ $dashboardTopMetrics['ratio_label'] }}</strong>
                        <span>{{ __('Ratio') }} <em class="nf-top-status is-{{ $dashboardTopMetrics['ratio_status_tone'] }}" data-top-ratio-status>{{ $dashboardTopMetrics['ratio_status'] }}</em></span>
                    </div>
                </div>
                <button type="button" class="nf-summary-item nf-summary-button" data-dashboard-alert-summary
                    aria-label="View dashboard alerts">
                    <span class="nf-summary-icon is-red"><i class="fa-solid fa-bell" aria-hidden="true"></i></span>
                    <span class="nf-summary-body">
                        <strong data-dashboard-alert-count data-home-alert-count>{{ $alertCount }}</strong>
                        <span>{{ __('Alerts') }}</span>
                    </span>
                </button>
                <div class="nf-summary-item is-date">
                    <span class="nf-summary-icon is-blue"><i class="fa-regular fa-calendar" aria-hidden="true"></i></span>
                    <div class="nf-summary-body">
                        <strong data-dashboard-summary-date>{{ \Carbon\Carbon::parse($selectedDate ?? $nurseryTodayDate)->format('d/m/Y') }}</strong>
                        <span>{{ __('Date') }}</span>
                    </div>
                </div>
            </div>
