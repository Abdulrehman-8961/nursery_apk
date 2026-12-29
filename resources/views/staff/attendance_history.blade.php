@extends('layouts.app')

@section('page_heading', 'Staff Sign History')

@section('content')
<div class="container">
    <div class="section-card mb-3">
        <div class="section-header align-items-start">
            <div>
                <h2 class="section-title">Sign history</h2>
                <p class="section-subtitle mb-0">{{ $staff->name }} - {{ \Carbon\Carbon::parse($selectedDate)->format('d/m/Y') }}</p>
            </div>
            <div class="d-flex flex-wrap gap-2 phase-four-card-actions">
                <a class="btn btn-outline-secondary btn-sm" href="{{ route('staff.records.sign-in-out', ['date' => $selectedDate]) }}">Back</a>
                <a class="btn btn-outline-primary btn-sm" href="{{ route('reports.staff-activity.index', ['user_id' => $staff->id]) }}">Staff Report</a>
            </div>
        </div>

        <form method="GET" action="{{ route('staff.records.attendance-history', $staff) }}" class="d-flex flex-wrap gap-2 align-items-end mb-3">
            <div>
                <label class="form-label small mb-1">Date</label>
                <input type="date" class="form-control form-control-sm" name="date" value="{{ $selectedDate }}">
            </div>
            <button type="submit" class="btn btn-outline-secondary btn-sm">Apply</button>
        </form>

        <div class="row g-3">
            <div class="col-6 col-lg-4">
                <div class="border rounded-3 p-3 h-100">
                    <div class="text-muted small">Cycles</div>
                    <div class="h4 mb-0">{{ $stats['cycles'] }}</div>
                </div>
            </div>
            <div class="col-6 col-lg-4">
                <div class="border rounded-3 p-3 h-100">
                    <div class="text-muted small">Completed</div>
                    <div class="h4 mb-0">{{ $stats['completed'] }}</div>
                </div>
            </div>
            <div class="col-12 col-lg-4">
                <div class="border rounded-3 p-3 h-100">
                    <div class="text-muted small">Open</div>
                    <div class="h4 mb-0">{{ $stats['open'] }}</div>
                </div>
            </div>
        </div>
    </div>

    <div class="section-card">
        <div class="section-header">
            <div>
                <h2 class="section-title">All sign in/out entries</h2>
                <p class="section-subtitle mb-0">Every recorded cycle for the selected date.</p>
            </div>
        </div>

        @if ($sessions->isEmpty())
            <div class="placeholder-box">
                <p class="mb-2">No sign in/out entries found.</p>
                <span class="text-muted small">Choose another date or create a staff sign-in entry.</span>
            </div>
        @else
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Period</th>
                            <th>Cycle</th>
                            <th>Room</th>
                            <th>Sign In</th>
                            <th>Sign Out</th>
                            <th>Duration</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($sessions as $session)
                            @php
                                $duration = null;
                                if ($session->checked_in_at && $session->checked_out_at) {
                                    $minutes = (int) abs($session->checked_in_at->diffInMinutes($session->checked_out_at));
                                    $hours = intdiv($minutes, 60);
                                    $remaining = $minutes % 60;
                                    $duration = trim(($hours ? $hours . 'h ' : '') . ($remaining ? $remaining . 'm' : ''));
                                }
                            @endphp
                            <tr>
                                <td class="fw-semibold">{{ strtoupper($session->period) }}</td>
                                <td>Cycle #{{ $session->sequence }}</td>
                                <td>{{ $session->room?->name ?? 'No room' }}</td>
                                <td>{{ $session->checked_in_at?->format('H:i') ?? '-' }}</td>
                                <td>{{ $session->checked_out_at?->format('H:i') ?? '-' }}</td>
                                <td>{{ $duration ?: '-' }}</td>
                                <td>
                                    @if ($session->checked_in_at && !$session->checked_out_at)
                                        <span class="badge bg-success">Currently in</span>
                                    @elseif ($session->checked_in_at && $session->checked_out_at)
                                        <span class="badge bg-secondary">Completed</span>
                                    @else
                                        <span class="badge bg-warning text-dark">Incomplete</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>
@endsection
