@extends('layouts.app')

@section('page_heading', 'Incident Report')

@section('content')
    <div class="container">
        <div class="page-hero">
            <div>
                <span class="hero-tag">Reports</span>
                <h1 class="display-6 fw-bold mb-2">Incident report</h1>
                <p class="text-muted mb-0">Incident-only activity logs for a child (or all children) between dates.</p>
            </div>
        </div>

        <div class="section-card">
            <div class="section-header">
                <div>
                    <h2 class="section-title">Filters</h2>
                    <p class="section-subtitle">Use date range + child to generate the report.</p>
                </div>
            </div>

            <form method="GET" action="{{ route('reports.incidents.index') }}" class="row g-3 align-items-end">
                {{-- <div class="col-md-4">
                <label class="form-label">Child</label>
                <select name="child_id" class="form-select">
                    <option value="">All children</option>
                    @foreach ($children as $child)
                        <option value="{{ $child->id }}" @selected((string) ($filters['child_id'] ?? '') === (string) $child->id)>{{ $child->name }}</option>
                    @endforeach
                </select>
            </div> --}}
                <div class="col-md-4">
                    <label class="form-label">User</label>
                    <select name="user_id" class="form-select">
                        <option value="">All users</option>
                        @foreach ($users as $u)
                            <option value="{{ $u->id }}" @selected((string) ($filters['user_id'] ?? '') === (string) $u->id)>{{ $u->name }}
                                ({{ $u->role }})</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label">From</label>
                    <input type="date" name="from" class="form-control" value="{{ $filters['from'] ?? '' }}">
                </div>
                <div class="col-md-4">
                    <label class="form-label">To</label>
                    <input type="date" name="to" class="form-control" value="{{ $filters['to'] ?? '' }}">
                </div>
                <div class="col-md-6 d-f lex gap- 2 justify-co ntent-end">
                    <a class="btn btn-outline-secondary" href="{{ route('reports.incidents.index') }}">Reset</a>
                    <button type="submit" class="btn btn-primary">Apply</button>
                </div>
            </form>

            @if (!empty($filters['default_range']))
                <div class="alert alert-info d-flex flex-wrap align-items-center gap-2 mt-3 mb-0" data-incident-range-notice>
                    <span>Showing the last 7 days.</span>
                    <a class="fw-semibold" href="{{ route('reports.incidents.index', array_filter(['all' => 1, 'user_id' => $filters['user_id'] ?? null])) }}">Show all</a>
                </div>
            @elseif (!empty($filters['all']))
                <div class="alert alert-light border d-flex flex-wrap align-items-center gap-2 mt-3 mb-0" data-incident-range-notice>
                    <span>Showing all dates.</span>
                    <a class="fw-semibold" href="{{ route('reports.incidents.index') }}">Last 7 days</a>
                </div>
            @endif

            <div class="d-flex flex-wrap gap-2 justify-content-end mt-3">
                <a class="btn btn-outline-secondary btn-sm"
                    href="{{ route('reports.incidents.export.csv', request()->query()) }}">Export CSV</a>
                <a class="btn btn-outline-secondary btn-sm"
                    href="{{ route('reports.incidents.export.pdf', request()->query()) }}">Export PDF</a>
            </div>
        </div>

        <div class="section-card mt-3">
            <div class="section-header">
                <div>
                    <h2 class="section-title">Incident</h2>
                    <p class="section-subtitle">{{ $logs->total() }} record(s) found.</p>
                </div>
            </div>

            <div class="table-responsive">
                <table class="table table-striped align-middle mb-0">
                    <thead>
                        <tr>
                            <th style="width:160px;">When</th>
                            <th>Title</th>
                            <th>Notes</th>
                            <th>Children</th>
                            <th>Room</th>
                            <th>User</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($logs as $log)
                            @php
                                $when = $log->occurred_at ?? $log->created_at;
                            @endphp
                            <tr>
                                <td class="text-nowrap">{{ optional($when)->format('Y-m-d H:i') }}</td>
                                <td>{{ $log->title ?? '' }}</td>
                                <td>{{ $log->notes ?? '' }}</td>
                                <td>
                                    {{ $log->children?->pluck('name')->implode(', ') ?: '-' }}
                                </td>
                                <td>{{ $log->room?->name ?? '-' }}</td>
                                <td>
                                    <div class="fw-semibold">{{ $log->user?->name ?? 'User #' . $log->user_id }}</div>
                                    <div class="text-muted small">{{ $log->user?->role ?? '' }}</div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center text-muted py-4">No incident found.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="mt-3">
                {{ $logs->links() }}
            </div>

            @if ($logs->hasPages())
                <div class="mt-3">
                    {{ $logs->links() }}
                </div>
            @endif
        </div>
    </div>
@endsection
