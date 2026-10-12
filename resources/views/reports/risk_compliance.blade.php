@extends('layouts.app')

@section('page_heading', 'Risk Assessment Compliance')

@section('content')
<div class="container">
    <div class="page-hero">
        <div>
            <span class="hero-tag">Compliance / Risk</span>
            <h1 class="display-6 fw-bold mb-2">Risk assessment compliance</h1>
            <p class="text-muted mb-0">Daily summary based on the weekly risk assessment sheet.</p>
        </div>
    </div>

    @include('risk_assessments._nav')

    <div class="section-card">
        <div class="section-header">
            <div>
                <h2 class="section-title">Filters</h2>
                <p class="section-subtitle">Select date range.</p>
            </div>
        </div>

        <form method="GET" action="{{ route('reports.risk-compliance.index') }}" class="row g-3 align-items-end">
            <div class="col-md-3">
                <label class="form-label">From</label>
                <input type="date" name="from" class="form-control" value="{{ $filters['from'] ?? '' }}">
            </div>
            <div class="col-md-3">
                <label class="form-label">To</label>
                <input type="date" name="to" class="form-control" value="{{ $filters['to'] ?? '' }}">
            </div>
            <div class="col-md-6 d-flex gap-2 justify-content-end">
                <a class="btn btn-outline-secondary" href="{{ route('reports.risk-compliance.index') }}">Reset</a>
                <button type="submit" class="btn btn-primary">Apply</button>
            </div>
        </form>

        <div class="d-flex flex-wrap gap-2 justify-content-end mt-3">
            <a class="btn btn-outline-secondary btn-sm" href="{{ route('reports.risk-compliance.export.csv', request()->query()) }}">Export CSV</a>
            <a class="btn btn-outline-secondary btn-sm" href="{{ route('reports.risk-compliance.export.pdf', request()->query()) }}">Export PDF</a>
        </div>
    </div>

    <div class="section-card mt-3">
        <div class="section-header">
            <div>
                <h2 class="section-title">Daily summary</h2>
                <p class="section-subtitle">{{ count($reportRows) }} day(s).</p>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table table-striped align-middle mb-0">
                <thead>
                    <tr>
                        <th style="width:120px;">Date</th>
                        <th style="width:120px;" class="text-center">Total items</th>
                        <th style="width:120px;" class="text-center">Ticked</th>
                        <th style="width:140px;" class="text-center">Completion</th>
                        <th style="width:180px;" class="text-center">Updated by</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($reportRows as $row)
                        <tr>
                            <td class="text-nowrap">{{ $row['date'] }}</td>
                            <td class="text-center">{{ $row['total_items'] }}</td>
                            <td class="text-center">
                                @if ($row['is_trackable'])
                                    {{ $row['ticked'] }}
                                @else
                                    <span class="text-muted">-</span>
                                @endif
                            </td>
                            <td class="text-center fw-semibold">
                                @if ($row['is_trackable'])
                                    {{ $row['completion_percent'] }}%
                                @else
                                    <span class="text-muted">-</span>
                                @endif
                            </td>
                            <td class="text-center">
                                @if ($row['is_trackable'])
                                    {{ $row['updated_by_users'] }}
                                @else
                                    <span class="text-muted">-</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center text-muted py-4">No data.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
