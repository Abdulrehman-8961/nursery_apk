@extends('layouts.app')

@section('page_heading', 'Parent Communication Summary')

@section('content')
<div class="container py-4">
    <div class="page-hero">
        <div>
            <span class="hero-tag">Reports</span>
            <h1 class="display-6 fw-bold mb-2">Parent communication summary</h1>
            <p class="text-muted mb-0">Counts of messages, photos and diaries created for each child.</p>
        </div>
    </div>

    <div class="section-card">
        <div class="section-header">
            <div>
                <h2 class="section-title">Filters</h2>
                <p class="section-subtitle">Select child + date range.</p>
            </div>
        </div>

        <form method="GET" action="{{ route('reports.parent-communication.index') }}" class="row g-3 align-items-end">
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
                <a class="btn btn-outline-secondary" href="{{ route('reports.parent-communication.index') }}">Reset</a>
                <button type="submit" class="btn btn-primary">Apply</button>
            </div>
        </form>

        <div class="d-flex flex-wrap gap-2 justify-content-end mt-3">
            <a class="btn btn-outline-secondary btn-sm" href="{{ route('reports.parent-communication.export.csv', request()->query()) }}">Export CSV</a>
            <a class="btn btn-outline-secondary btn-sm" href="{{ route('reports.parent-communication.export.pdf', request()->query()) }}">Export PDF</a>
        </div>
    </div>

    <div class="section-card mt-3">
        <div class="section-header">
            <div>
                <h2 class="section-title">Summary</h2>
                <p class="section-subtitle">{{ count($rows) }} record(s) found.</p>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table table-striped align-middle mb-0">
                <thead>
                    <tr>
                        <th style="width:120px;">Date</th>
                        <th>Child</th>
                        <th style="width:220px;">Parent email</th>
                        <th style="width:160px;">Parent phone</th>
                        <th class="text-center" style="width:90px;">Msgs</th>
                        <th class="text-center" style="width:90px;">Photos</th>
                        <th class="text-center" style="width:90px;">Diaries</th>
                        <th class="text-center" style="width:90px;">Total</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($rows as $r)
                        <tr>
                            <td class="text-nowrap">{{ $r['day'] }}</td>
                            <td class="fw-semibold">{{ $r['child_name'] }}</td>
                            <td>{{ $r['parent_email'] ?: '—' }}</td>
                            <td>{{ $r['parent_phone'] ?: '—' }}</td>
                            <td class="text-center">{{ $r['messages'] }}</td>
                            <td class="text-center">{{ $r['photos'] }}</td>
                            <td class="text-center">{{ $r['diaries'] }}</td>
                            <td class="text-center fw-semibold">{{ $r['total'] }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="8" class="text-center text-muted py-4">No data.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection

