@extends('layouts.app')

@section('page_heading', 'Child Log Report')

@section('content')
<div class="container">
    <div class="page-hero">
        <div>
            <span class="hero-tag">Reports</span>
            <h1 class="display-6 fw-bold mb-2">Child log report</h1>
            <p class="text-muted mb-0">All Quick Actions entries for a child between dates (exportable).</p>
        </div>
    </div>

    <div class="section-card">
        <div class="section-header">
            <div>
                <h2 class="section-title">Filters</h2>
                <p class="section-subtitle">Select child and date range.</p>
            </div>
        </div>

        <form method="GET" action="{{ route('reports.child-logs.index') }}" class="row g-3 align-items-end">
            <div class="col-md-3">
                <label class="form-label">Child</label>
                <select name="child_id" class="form-select">
                    <option value="">All children</option>
                    @foreach ($children as $child)
                        <option value="{{ $child->id }}" @selected((string) ($filters['child_id'] ?? '') === (string) $child->id)>{{ $child->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label">Type</label>
                <select name="entity_type" class="form-select">
                    <option value="">All types</option>
                    @foreach ($entityTypes as $t)
                        <option value="{{ $t }}" @selected(($filters['entity_type'] ?? '') === $t)>{{ $t === 'diaper' ? __('Nappy') : ucfirst($t) }}</option>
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
            <div class="col-md-12 d-flex flex-wrap gap-2 justify-content-end nf-filter-actions">
                <a class="btn btn-outline-secondary" href="{{ route('reports.child-logs.index') }}">Reset</a>
                <button type="submit" class="btn btn-primary">Apply</button>
                <a class="btn btn-outline-secondary btn-sm align-content-center" href="{{ route('reports.child-logs.export.csv', request()->query()) }}">Export CSV</a>
                <a class="btn btn-outline-secondary btn-sm align-content-center" href="{{ route('reports.child-logs.export.pdf', request()->query()) }}">Export PDF</a>
            </div>
        </form>

        {{-- <div class="d-flex flex-wrap gap-2 justify-content-end mt-3">
        </div> --}}
    </div>

    <div class="section-card mt-3">
        <div class="section-header">
            <div>
                <h2 class="section-title">Logs</h2>
                <p class="section-subtitle">{{ $logs->total() }} record(s) found.</p>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table table-striped align-middle mb-0">
                <thead>
                    <tr>
                        <th style="width:160px;">When</th>
                        <th style="width:220px;">User</th>
                        <th style="width:100px;">Action</th>
                        <th style="width:120px;">Type</th>
                        <th>Children</th>
                        <th>Details</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($logs as $log)
                        @php
                            $when = $log->occurred_at ?? $log->created_at;
                            $meta = (array) ($log->meta ?? []);
                            $detailsParts = [];
                            if (!empty($meta['title'])) $detailsParts[] = 'Title: ' . $meta['title'];
                            if (!empty($meta['type'])) $detailsParts[] = 'Type: ' . $meta['type'];
                            if (!empty($meta['quantity'])) $detailsParts[] = 'Qty: ' . $meta['quantity'] . (!empty($meta['unit']) ? (' ' . $meta['unit']) : '');
                            if (!empty($meta['sign_type'])) $detailsParts[] = 'Sign: ' . $meta['sign_type'];
                            if (!empty($meta['note'])) $detailsParts[] = 'Note: ' . \Illuminate\Support\Str::limit($meta['note'], 120);
                            if (!empty($meta['body'])) $detailsParts[] = 'Body: ' . \Illuminate\Support\Str::limit($meta['body'], 120);
                            $childNames = collect($log->child_ids ?? [])->map(function ($id) use ($childrenById) {
                                $c = $childrenById->get((int) $id);
                                return $c ? $c->name : ('#' . (int) $id);
                            })->implode(', ');
                        @endphp
                        <tr>
                            <td class="text-nowrap">{{ optional($when)->format('Y-m-d H:i') }}</td>
                            <td>
                                <div class="fw-semibold">{{ $log->user?->name ?? ('User #' . $log->user_id) }}</div>
                                <div class="text-muted small">{{ $log->user?->role ?? '' }}</div>
                            </td>
                            <td class="text-uppercase small fw-semibold">{{ $log->action }}</td>
                            <td class="text-capitalize">{{ $log->entity_type === 'diaper' ? __('Nappy') : $log->entity_type }}</td>
                            <td>{{ $childNames ?: '—' }}</td>
                            <td class="small">{{ !empty($detailsParts) ? implode(' | ', $detailsParts) : '—' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center text-muted py-4">No logs found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($logs->hasPages())
            <div class="mt-3">
                {{ $logs->links() }}
            </div>
        @endif
    </div>
</div>
@endsection

