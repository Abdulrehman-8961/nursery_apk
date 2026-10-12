@extends('layouts.app')

@section('page_heading', 'Sleep Report')

@section('content')
<div class="container py-4">
    <div class="page-hero">
        <div>
            <span class="hero-tag">Reports</span>
            <h1 class="display-6 fw-bold mb-2">Sleep report</h1>
            <p class="text-muted mb-0">Sleep sessions and totals.</p>
        </div>
    </div>

    <div class="section-card">
        <div class="section-header">
            <div>
                <h2 class="section-title">Filters</h2>
                <p class="section-subtitle">Select child + date range.</p>
            </div>
        </div>

        <form method="GET" action="{{ route('reports.sleep.index') }}" class="row g-3 align-items-end">
            <div class="col-md-6">
                <label class="form-label">Child</label>
                <select name="child_id" class="form-select">
                    <option value="">All children</option>
                    @foreach ($children as $child)
                        <option value="{{ $child->id }}" @selected((string) ($filters['child_id'] ?? '') === (string) $child->id)>{{ $child->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label">From</label>
                <input type="date" name="from" class="form-control" value="{{ $filters['from'] ?? '' }}">
            </div>
            <div class="col-md-3">
                <label class="form-label">To</label>
                <input type="date" name="to" class="form-control" value="{{ $filters['to'] ?? '' }}">
            </div>
            <div class="col-12 d-flex gap-2 justify-content-end">
                <a class="btn btn-outline-secondary" href="{{ route('reports.sleep.index') }}">Reset</a>
                <button type="submit" class="btn btn-primary">Apply</button>
            </div>
        </form>

        <div class="d-flex flex-wrap gap-2 justify-content-end mt-3">
            <a class="btn btn-outline-secondary btn-sm" href="{{ route('reports.sleep.export.csv', request()->query()) }}">Export CSV</a>
            <a class="btn btn-outline-secondary btn-sm" href="{{ route('reports.sleep.export.pdf', request()->query()) }}">Export PDF</a>
        </div>
    </div>

    <div class="row g-3 mt-3">
        <div class="col-lg-4">
            <div class="section-card h-100">
                <div class="section-header">
                    <div>
                        <h2 class="section-title">Totals by day</h2>
                        <p class="section-subtitle">Minutes slept.</p>
                    </div>
                </div>
                <div class="table-responsive">
                    <table class="table table-sm mb-0">
                        <thead><tr><th>Date</th><th class="text-end">Minutes</th></tr></thead>
                        <tbody>
                            @forelse ($totalsByDay as $day => $mins)
                                <tr><td class="text-nowrap">{{ $day }}</td><td class="text-end fw-semibold">{{ $mins }}</td></tr>
                            @empty
                                <tr><td colspan="2" class="text-center text-muted py-3">No data</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <div class="col-lg-8">
            <div class="section-card">
                <div class="section-header">
                    <div>
                        <h2 class="section-title">Sessions</h2>
                        <p class="section-subtitle">{{ $sleeps->count() }} record(s) found.</p>
                    </div>
                </div>
                <div class="table-responsive">
                    <table class="table table-striped align-middle mb-0">
                        <thead>
                            <tr>
                                <th style="width:150px;">Start</th>
                                <th style="width:150px;">End</th>
                                <th style="width:110px;">Duration</th>
                                <th style="width:160px;">User</th>
                                <th style="width:140px;">Room</th>
                                <th>Children</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($sleeps as $s)
                                <tr>
                                    <td class="text-nowrap">{{ optional($s->start_time)->format('Y-m-d H:i') }}</td>
                                    <td class="text-nowrap">{{ optional($s->end_time)->format('Y-m-d H:i') }}</td>
                                    <td class="text-nowrap">{{ (int) ($s->duration_minutes ?? 0) }} min</td>
                                    <td>
                                        <div class="fw-semibold">{{ $s->user?->name ?? '—' }}</div>
                                        <div class="text-muted small">{{ $s->user?->role ?? '' }}</div>
                                    </td>
                                    <td>{{ $s->room?->name ?? '—' }}</td>
                                    <td>{{ $s->children->pluck('name')->implode(', ') }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="6" class="text-center text-muted py-4">No sessions found.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

