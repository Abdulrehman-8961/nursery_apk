@extends('layouts.app')

@section('page_heading', 'Super Admin')

@push('styles')
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/datatables.net-bs5@2.0.8/css/dataTables.bootstrap5.min.css">
@endpush

@section('content')
    <div class="container-fluid">
        <div class="row g-3 mb-4">
            <div class="col-6 col-lg-3">
                <div class="form-section mb-0 d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted small">Nurseries</div>
                        <div class="h3 fw-bold mb-0">{{ number_format($stats['nurseries'] ?? 0) }}</div>
                    </div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="form-section mb-0 d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted small">Users</div>
                        <div class="h3 fw-bold mb-0">{{ number_format($stats['users'] ?? 0) }}</div>
                    </div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="form-section mb-0 d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted small">Staff</div>
                        <div class="h3 fw-bold mb-0">{{ number_format($stats['staff'] ?? 0) }}</div>
                    </div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="form-section mb-0 d-flex align-items-center justify-content-between">
                    <div>
                        <div class="text-muted small">Children</div>
                        <div class="h3 fw-bold mb-0">{{ number_format($stats['children'] ?? 0) }}</div>
                    </div>
                </div>
            </div>
        </div>

        <div class="section-card">
            <div class="section-header">
                <div>
                    <h2 class="section-title">Nurseries</h2>
                    <p class="section-subtitle">Latest nurseries with room, staff, and child counts.</p>
                </div>
            </div>
            <div class="table-responsive">
                <table class="table align-middle mb-0" id="superAdminNurseriesTable">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Nursery</th>
                            <th>Owner</th>
                            <th class="text-center">Rooms</th>
                            <th class="text-center">Staff</th>
                            <th class="text-center">Children</th>
                            <th></th>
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
            if (!window.jQuery || !jQuery.fn.DataTable) {
                return;
            }

            const $table = jQuery('#superAdminNurseriesTable');
            if (!$table.length) {
                return;
            }

            $table.DataTable({
                processing: true,
                serverSide: true,
                searching: true,
                lengthChange: true,
                pageLength: 15,
                order: [[0, 'desc']],
                ajax: {
                    url: @json(route('super_admin.nurseries.data')),
                    type: 'GET',
                },
                columns: [
                    { data: 'id', name: 'id' },
                    { data: 'nursery', name: 'nursery' },
                    { data: 'owner', name: 'owner', orderable: false, searchable: true },
                    { data: 'rooms', name: 'rooms', className: 'text-center' },
                    { data: 'staff', name: 'staff', className: 'text-center' },
                    { data: 'children', name: 'children', className: 'text-center' },
                    { data: 'actions', name: 'actions', orderable: false, searchable: false, className: 'text-end' },
                ],
                columnDefs: [
                    { targets: 2, render: function (data) { return data; } },
                    {
                        targets: 6,
                        render: function (data) {
                            const href = (data || '').toString();
                            return `<a class="btn btn-sm btn-primary" href="${href}">Details</a>`;
                        }
                    },
                ],
            });
        });
    </script>
@endpush
