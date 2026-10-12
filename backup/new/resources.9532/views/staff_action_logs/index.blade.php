@extends('layouts.app')

@section('content')
<div class="container py-4">
    <div class="d-flex align-items-start justify-content-between flex-wrap gap-2 mb-3">
        <div>
            <h3 class="mb-1">Staff activity logs</h3>
            <div class="text-muted small">Shows staff “Quick Actions” history for your nursery.</div>
        </div>
    </div>

    <div class="card shadow-sm mb-3">
        <div class="card-body">
            <form method="GET" action="{{ route('staff-action-logs.index') }}" class="row g-2 align-items-end">
                <div class="col-12 col-md-3">
                    <label class="form-label">Staff</label>
                    <select name="staff_user_id" class="form-select">
                        <option value="">All staff</option>
                        @foreach ($staffUsers as $staff)
                            <option value="{{ $staff->id }}" @selected(($filters['staff_user_id'] ?? null) == $staff->id)>{{ $staff->name }} ({{ $staff->email }})</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12 col-md-3">
                    <label class="form-label">Type</label>
                    <select name="entity_type" class="form-select">
                        <option value="">All types</option>
                        @foreach ($entityTypes as $type)
                            <option value="{{ $type }}" @selected(($filters['entity_type'] ?? null) === $type)>{{ ucfirst($type) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12 col-md-2">
                    <label class="form-label">Action</label>
                    <select name="action" class="form-select">
                        <option value="">All</option>
                        <option value="created" @selected(($filters['action'] ?? null) === 'created')>Created</option>
                        <option value="updated" @selected(($filters['action'] ?? null) === 'updated')>Updated</option>
                        <option value="deleted" @selected(($filters['action'] ?? null) === 'deleted')>Deleted</option>
                    </select>
                </div>
                <div class="col-12 col-md-2">
                    <label class="form-label">From</label>
                    <input type="date" name="date_from" class="form-control" value="{{ $filters['date_from'] ?? '' }}">
                </div>
                <div class="col-12 col-md-2">
                    <label class="form-label">To</label>
                    <input type="date" name="date_to" class="form-control" value="{{ $filters['date_to'] ?? '' }}">
                </div>
                <div class="col-12 col-md-4">
                    <label class="form-label">Child ID (optional)</label>
                    <input type="number" name="child_id" class="form-control" placeholder="e.g. 12" value="{{ $filters['child_id'] ?? '' }}">
                    <div class="form-text">Use a child ID to filter logs. (We can add a dropdown later.)</div>
                </div>
                <div class="col-12 col-md-8 d-flex gap-2 justify-content-end">
                    <a class="btn btn-outline-secondary" href="{{ route('staff-action-logs.index') }}">Reset</a>
                    <button type="submit" class="btn btn-primary">Apply filters</button>
                </div>
            </form>
        </div>
    </div>

    <div class="card shadow-sm">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-striped table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th style="width: 170px;">When</th>
                            <th style="width: 220px;">Staff</th>
                            <th style="width: 90px;">Action</th>
                            <th style="width: 120px;">Type</th>
                            <th>Children</th>
                            <th>Details</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($logs as $log)
                            @php
                                $when = $log->occurred_at ?? $log->created_at;
                                $meta = (array) ($log->meta ?? []);
                                $childNames = [];
                                foreach ((array) ($log->child_ids ?? []) as $cid) {
                                    $child = $childrenById->get((int) $cid);
                                    $childNames[] = $child ? $child->name : ('#' . (int) $cid);
                                }
                                $detailsParts = [];
                                if (!empty($meta['title'])) $detailsParts[] = 'Title: ' . $meta['title'];
                                if (!empty($meta['type'])) $detailsParts[] = 'Type: ' . $meta['type'];
                                if (!empty($meta['quantity'])) {
                                    $detailsParts[] = 'Qty: ' . $meta['quantity'] . (!empty($meta['unit']) ? (' ' . $meta['unit']) : '');
                                }
                                if (!empty($meta['sign_type'])) $detailsParts[] = 'Sign: ' . $meta['sign_type'];
                                if (!empty($meta['start_time'])) $detailsParts[] = 'Start: ' . \Carbon\Carbon::parse($meta['start_time'])->format('Y-m-d H:i');
                                if (!empty($meta['end_time'])) $detailsParts[] = 'End: ' . \Carbon\Carbon::parse($meta['end_time'])->format('Y-m-d H:i');
                                if (!empty($meta['note'])) $detailsParts[] = 'Note: ' . \Illuminate\Support\Str::limit($meta['note'], 120);
                                if (!empty($meta['body'])) $detailsParts[] = 'Body: ' . \Illuminate\Support\Str::limit($meta['body'], 120);
                            @endphp
                            <tr>
                                <td class="text-nowrap">{{ $when ? $when->format('Y-m-d H:i') : '-' }}</td>
                                <td>
                                    <div class="fw-semibold">{{ $log->user->name ?? ('User #' . $log->user_id) }}</div>
                                    <div class="text-muted small">{{ $log->user->email ?? '' }}</div>
                                </td>
                                <td class="text-uppercase small fw-semibold">{{ $log->action }}</td>
                                <td class="text-capitalize">{{ $log->entity_type }}</td>
                                <td>
                                    @if (!empty($childNames))
                                        {{ implode(', ', $childNames) }}
                                    @else
                                        <span class="text-muted">—</span>
                                    @endif
                                </td>
                                <td>
                                    @if (!empty($detailsParts))
                                        <div class="small">{{ implode(' | ', $detailsParts) }}</div>
                                    @else
                                        <span class="text-muted">—</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center text-muted py-4">No logs found for selected filters.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        @if ($logs->hasPages())
            <div class="card-footer">
                {{ $logs->links() }}
            </div>
        @endif
    </div>
</div>
@endsection

