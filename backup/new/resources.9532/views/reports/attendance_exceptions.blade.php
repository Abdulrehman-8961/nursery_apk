@extends('layouts.app')

@section('page_heading', 'Attendance Exceptions')

@section('content')
<div class="container py-4">
    <div class="page-hero">
        <div>
            <span class="hero-tag">Reports</span>
            <h1 class="display-6 fw-bold mb-2">Attendance exceptions</h1>
            <p class="text-muted mb-0">Find missing sign-in/sign-out entries by date and child.</p>
        </div>
    </div>

    <div class="section-card">
        <div class="section-header">
            <div>
                <h2 class="section-title">Filters</h2>
                <p class="section-subtitle">Select child + date range.</p>
            </div>
        </div>

        <form method="GET" action="{{ route('reports.attendance-exceptions.index') }}" class="row g-3 align-items-end">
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
                <a class="btn btn-outline-secondary" href="{{ route('reports.attendance-exceptions.index') }}">Reset</a>
                <button type="submit" class="btn btn-primary">Apply</button>
            </div>
        </form>

        <div class="d-flex flex-wrap gap-2 justify-content-end mt-3">
            <a class="btn btn-outline-secondary btn-sm" href="{{ route('reports.attendance-exceptions.export.csv', request()->query()) }}">Export CSV</a>
            <a class="btn btn-outline-secondary btn-sm" href="{{ route('reports.attendance-exceptions.export.pdf', request()->query()) }}">Export PDF</a>
        </div>
    </div>

    <div class="section-card mt-3">
        <div class="section-header">
            <div>
                <h2 class="section-title">Exceptions</h2>
                <p class="section-subtitle">{{ count($rows) }} record(s) found.</p>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table table-striped align-middle mb-0">
                <thead>
                    <tr>
                        <th style="width:120px;">Date</th>
                        <th>Child</th>
                        <th style="width:90px;">Arrive</th>
                        <th style="width:90px;">Depart</th>
                        <th style="width:90px;" class="text-center">In</th>
                        <th style="width:90px;" class="text-center">Out</th>
                        <th style="width:180px;">Issue</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($rows as $r)
                        <tr>
                            <td class="text-nowrap">{{ $r['day'] }}</td>
                            <td class="fw-semibold">{{ $r['child_name'] }}</td>
                            <td class="text-nowrap">{{ $r['arrive'] ?: '—' }}</td>
                            <td class="text-nowrap">{{ $r['depart'] ?: '—' }}</td>
                            <td class="text-center">{{ $r['in_count'] }}</td>
                            <td class="text-center">{{ $r['out_count'] }}</td>
                            <td>{{ $r['issue'] }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="text-center text-muted py-4">No exceptions found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection

