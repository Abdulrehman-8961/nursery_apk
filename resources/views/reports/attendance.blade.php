@extends('layouts.app')

@section('page_heading', 'Attendance')

@push('styles')
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/datatables.net-bs5@2.0.8/css/dataTables.bootstrap5.min.css">
    <style>
        .report-filter-grid {
            display: grid;
            grid-template-columns: repeat(12, minmax(0, 1fr));
            gap: 0.75rem;
        }
        .rf-col-12 { grid-column: span 12; }
        .rf-col-6 { grid-column: span 6; }
        .rf-col-4 { grid-column: span 4; }
        .rf-col-3 { grid-column: span 3; }
        .rf-col-2 { grid-column: span 2; }
        @media (max-width: 991.98px) {
            .rf-col-6, .rf-col-4, .rf-col-3, .rf-col-2 { grid-column: span 12; }
        }
    </style>
@endpush

@section('content')
    <div class="container">
        <div class="section-card mb-3">
            <div class="section-header">
                <div>
                    <h2 class="section-title">Attendance</h2>
                    <p class="section-subtitle mb-0">Who came in and went home, by room and date. Print the weekly sheet or export the list.</p>
                </div>
                <div class="d-flex gap-2 flex-wrap">
                    <a class="btn btn-primary" href="{{ route('reports.attendance.sheet') }}">Print weekly sheet</a>
                    <a class="btn btn-outline-primary" href="{{ route('reports.attendance.export.csv', $filters) }}">Export</a>
                </div>
            </div>

            <form id="attendanceFilters" class="report-filter-grid">
                <div class="rf-col-3">
                    <label class="form-label">Room</label>
                    <select class="form-select" name="room_id">
                        <option value="">All rooms</option>
                        @foreach ($rooms as $room)
                            <option value="{{ $room->id }}" {{ (string) ($filters['room_id'] ?? '') === (string) $room->id ? 'selected' : '' }}>{{ $room->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="rf-col-3">
                    <label class="form-label">Child</label>
                    <select class="form-select" name="child_id">
                        <option value="">All children</option>
                        @foreach ($children as $child)
                            <option value="{{ $child->id }}" {{ (string) ($filters['child_id'] ?? '') === (string) $child->id ? 'selected' : '' }}>{{ $child->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="rf-col-3">
                    <label class="form-label">Staff</label>
                    <select class="form-select" name="staff_id">
                        <option value="">All staff</option>
                        @foreach ($staffUsers as $staff)
                            <option value="{{ $staff->id }}" {{ (string) ($filters['staff_id'] ?? '') === (string) $staff->id ? 'selected' : '' }}>{{ $staff->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="rf-col-3">
                    <label class="form-label">Type</label>
                    <select class="form-select" name="sign_type">
                        <option value="">All</option>
                        <option value="sign_in" {{ ($filters['sign_type'] ?? '') === 'sign_in' ? 'selected' : '' }}>Sign in</option>
                        <option value="sign_out" {{ ($filters['sign_type'] ?? '') === 'sign_out' ? 'selected' : '' }}>Sign out</option>
                    </select>
                </div>
                <div class="rf-col-3">
                    <label class="form-label">From</label>
                    <input type="date" class="form-control" name="date_from" value="{{ $filters['date_from'] ?? '' }}">
                </div>
                <div class="rf-col-3">
                    <label class="form-label">To</label>
                    <input type="date" class="form-control" name="date_to" value="{{ $filters['date_to'] ?? '' }}">
                </div>
                <div class="rf-col-6">
                    <label class="form-label">Notes contains</label>
                    <input type="text" class="form-control" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Search within notes">
                </div>
            </form>
        </div>

        <div class="section-card">
            <div class="section-header">
                <div>
                    <h2 class="section-title">Results</h2>
                    <p class="section-subtitle mb-0">Use the search box and column sorting for deep exploration.</p>
                </div>
            </div>
            <div class="table-responsive">
                <table class="table align-middle mb-0" id="attendanceTable">
                    <thead>
                        <tr>
                            <th>Time</th>
                            <th>Child</th>
                            <th>Room</th>
                            <th>Type</th>
                            <th>Staff</th>
                            <th>Notes</th>
                        </tr>
                    </thead>
                </table>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/datatables.net@2.0.8/js/dataTables.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/datatables.net-bs5@2.0.8/js/dataTables.bootstrap5.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            if (!window.jQuery || !jQuery.fn.DataTable) return;

            const $table = jQuery('#attendanceTable');
            if (!$table.length) return;

            const $filters = jQuery('#attendanceFilters');

            const dt = $table.DataTable({
                processing: true,
                serverSide: true,
                searching: true,
                lengthChange: true,
                pageLength: 25,
                order: [[0, 'desc']],
                ajax: {
                    url: @json(route('reports.attendance.data')),
                    type: 'GET',
                    data: function (d) {
                        const formData = new FormData($filters.get(0));
                        for (const [key, value] of formData.entries()) {
                            d[key] = value;
                        }
                    }
                },
                columns: [
                    { data: 'time', name: 'time' },
                    { data: 'child', name: 'child', orderable: false, searchable: true },
                    { data: 'room', name: 'room' },
                    { data: 'type', name: 'type' },
                    { data: 'staff', name: 'staff', orderable: false, searchable: true },
                    { data: 'notes', name: 'notes', orderable: false, searchable: true },
                ],
                columnDefs: [
                    { targets: [1, 3, 4], render: function (data) { return data; } },
                ],
            });

            // Apply advanced filters without page reload.
            $filters.find('input, select').on('change keyup', function () {
                // Small debounce for typing.
                clearTimeout(window.__attendanceFilterTimer);
                window.__attendanceFilterTimer = setTimeout(() => dt.ajax.reload(), 250);
            });
        });
    </script>
@endpush

