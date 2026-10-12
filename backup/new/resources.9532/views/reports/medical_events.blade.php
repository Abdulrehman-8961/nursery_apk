@extends('layouts.app')

@section('page_heading', 'Medical Events')

@section('content')
<div class="container py-4">
    <div class="page-hero">
        <div>
            <span class="hero-tag">Reports</span>
            <h1 class="display-6 fw-bold mb-2">Medical events</h1>
            <p class="text-muted mb-0">Health, temperature, medicine, vaccines, and doctor visits.</p>
        </div>
    </div>

    <div class="section-card">
        <div class="section-header">
            <div>
                <h2 class="section-title">Filters</h2>
                <p class="section-subtitle">Select child + date range.</p>
            </div>
        </div>

        <form method="GET" action="{{ route('reports.medical-events.index') }}" class="row g-3 align-items-end">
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
                <a class="btn btn-outline-secondary" href="{{ route('reports.medical-events.index') }}">Reset</a>
                <button type="submit" class="btn btn-primary">Apply</button>
            </div>
        </form>

        <div class="d-flex flex-wrap gap-2 justify-content-end mt-3">
            <a class="btn btn-outline-secondary btn-sm" href="{{ route('reports.medical-events.export.csv', request()->query()) }}">Export CSV</a>
            <a class="btn btn-outline-secondary btn-sm" href="{{ route('reports.medical-events.export.pdf', request()->query()) }}">Export PDF</a>
        </div>
    </div>

    <div class="section-card mt-3">
        <div class="section-header">
            <div>
                <h2 class="section-title">Events</h2>
                <p class="section-subtitle">{{ count($events) }} record(s) found.</p>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table table-striped align-middle mb-0">
                <thead>
                    <tr>
                        <th style="width:160px;">When</th>
                        <th style="width:120px;">Type</th>
                        <th style="width:200px;">User</th>
                        <th style="width:140px;">Room</th>
                        <th style="width:220px;">Children</th>
                        <th>Details</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($events as $e)
                        <tr>
                            <td class="text-nowrap">{{ optional($e['when'])->format('Y-m-d H:i') }}</td>
                            <td class="text-capitalize">{{ str_replace('_', ' ', $e['type']) }}</td>
                            <td>
                                <div class="fw-semibold">{{ $e['user'] ?: '—' }}</div>
                                <div class="text-muted small">{{ $e['role'] ?: '' }}</div>
                            </td>
                            <td>{{ $e['room'] ?: '—' }}</td>
                            <td>{{ $e['children'] ?: '—' }}</td>
                            <td class="small">{{ $e['details'] ?: '—' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-muted py-4">No events found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection

