@extends('layouts.app')

@section('page_heading', 'Reports')

@push('styles')
    <style>
        .report-filters .form-control,
        .report-filters .form-select {
            min-width: 180px;
        }
        .report-chart-card canvas {
            width: 100% !important;
            height: 320px !important;
        }
        .report-recent-item {
            display: flex;
            justify-content: space-between;
            gap: 1rem;
            padding: 0.6rem 0;
            border-bottom: 1px solid rgba(31, 42, 55, 0.08);
        }
        .report-recent-item:last-child {
            border-bottom: 0;
        }
    </style>
@endpush

@section('content')
    <div class="container">
        <div class="section-card mb-3">
            <div class="section-header">
                <div>
                    <h2 class="section-title">Reporting dashboard</h2>
                    <p class="section-subtitle mb-0">Charts, recent activity, and exports.</p>
                </div>
                <div class="dropdown">
                    <button class="btn btn-outline-primary dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                        Export
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li>
                            <a class="dropdown-item" href="{{ route('reports.summary.export.csv', request()->query()) }}">Summary (CSV)</a>
                        </li>
                    </ul>
                </div>
            </div>

            <form class="report-filters d-flex flex-wrap gap-2 align-items-end" id="reportFilters">
                <div>
                    <label class="form-label">Room</label>
                    <select class="form-select" name="room_id" id="reportRoom">
                        <option value="">All rooms</option>
                        @foreach ($rooms as $room)
                            <option value="{{ $room->id }}" {{ (string) $selectedRoomId === (string) $room->id ? 'selected' : '' }}>{{ $room->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="form-label">From</label>
                    <input type="date" class="form-control" name="date_from" id="reportFrom" value="{{ $dateFrom }}">
                </div>
                <div>
                    <label class="form-label">To</label>
                    <input type="date" class="form-control" name="date_to" id="reportTo" value="{{ $dateTo }}">
                </div>
                <div>
                    <button type="submit" class="btn btn-primary">Apply</button>
                </div>
            </form>
        </div>

        <div class="row g-3">
            <div class="col-12 col-lg-8">
                <div class="section-card report-chart-card">
                    <div class="section-header">
                        <div>
                            <h2 class="section-title">Summary</h2>
                            <p class="section-subtitle mb-0">Counts by action type for the selected range.</p>
                        </div>
                        <div class="d-flex flex-wrap gap-2 phase-four-card-actions">
                            <a class="btn btn-outline-primary" href="{{ route('reports.staff-activity.index') }}">Staff Reports</a>
                            <a class="btn btn-outline-primary" href="{{ route('reports.incidents.index') }}">Incident Reports</a>
                            <a class="btn btn-outline-primary" href="{{ route('reports.medical-events.index') }}">Medical Events</a>
                            <a class="btn btn-outline-primary" href="{{ route('reports.attendance.index') }}">Attendance</a>
                        </div>
                    </div>
                    <canvas id="summaryChart"></canvas>
                </div>
            </div>
            <div class="col-12 col-lg-4">
                <div class="section-card">
                    <div class="section-header">
                        <div>
                            <h2 class="section-title">Recent activity</h2>
                            <p class="section-subtitle mb-0">Latest logged records.</p>
                        </div>
                    </div>
                    @if ($recent->isEmpty())
                        <div class="text-muted">No recent activity.</div>
                    @else
                        @foreach ($recent as $row)
                            <div class="report-recent-item">
                                <div class="fw-semibold">{{ $row['type'] }}</div>
                                <div class="text-muted small">{{ \Illuminate\Support\Carbon::parse($row['time'])->format('M d, g:i A') }}</div>
                            </div>
                        @endforeach
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const chartEl = document.getElementById('summaryChart');
            if (!chartEl || !window.Chart) return;

            const buildUrl = () => {
                const params = new URLSearchParams(new FormData(document.getElementById('reportFilters')));
                return `{{ route('reports.summary') }}?${params.toString()}`;
            };

            let chart = new Chart(chartEl, {
                type: 'bar',
                data: {
                    labels: [],
                    datasets: [{
                        label: 'Count',
                        data: [],
                        borderWidth: 1,
                        backgroundColor: 'rgba(27, 111, 106, 0.25)',
                        borderColor: 'rgba(27, 111, 106, 0.8)'
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { display: false }
                    },
                    scales: {
                        y: { beginAtZero: true, ticks: { precision: 0 } }
                    }
                }
            });

            const load = async () => {
                const res = await fetch(buildUrl(), { headers: { 'Accept': 'application/json' } });
                const data = await res.json();
                const items = data.items || [];
                chart.data.labels = items.map(i => i.label);
                chart.data.datasets[0].data = items.map(i => i.count);
                chart.update();
            };

            document.getElementById('reportFilters').addEventListener('submit', async (e) => {
                e.preventDefault();
                await load();
            });

            load();
        });
    </script>
@endpush
