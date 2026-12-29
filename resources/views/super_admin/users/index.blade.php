@extends('layouts.app')

@section('page_heading', 'Super Admin • Users')

@push('styles')
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/datatables.net-bs5@2.0.8/css/dataTables.bootstrap5.min.css">
@endpush

@section('content')
    <div class="container-fluid">
        @if (session('status'))
            <div class="alert alert-success">{{ session('status') }}</div>
        @endif

        @if ($errors->any())
            <div class="alert alert-danger">{{ $errors->first() }}</div>
        @endif

        <div class="section-card">
            <div class="section-header">
                <div>
                    <h2 class="section-title">Users</h2>
                    <p class="section-subtitle mb-0">Role, email, and nursery association.</p>
                </div>
                <div>
                    <label class="form-label small mb-1" for="superAdminUsersVerified">{{ __('Email verified') }}</label>
                    <select class="form-select form-select-sm" id="superAdminUsersVerified">
                        <option value="">{{ __('All users') }}</option>
                        <option value="unverified">{{ __('Unverified') }}</option>
                        <option value="verified">{{ __('Verified') }}</option>
                    </select>
                </div>
            </div>
            <div class="table-responsive">
                <table class="table align-middle mb-0" id="superAdminUsersTable">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>User</th>
                            <th>Role</th>
                            <th>Nursery</th>
                            <th>Email verified</th>
                            <th>Signed up</th>
                            <th class="text-end">Actions</th>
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

            const $table = jQuery('#superAdminUsersTable');
            if (!$table.length) {
                return;
            }

            const verifiedFilter = document.getElementById('superAdminUsersVerified');
            const usersTable = $table.DataTable({
                processing: true,
                serverSide: true,
                searching: true,
                lengthChange: true,
                pageLength: 25,
                order: [[0, 'desc']],
                ajax: {
                    url: @json(route('super_admin.users.data')),
                    type: 'GET',
                    data: (params) => { params.verified = verifiedFilter?.value || ''; },
                },
                columns: [
                    { data: 'id', name: 'id' },
                    { data: 'user', name: 'user', orderable: false, searchable: true },
                    { data: 'role', name: 'role' },
                    { data: 'nursery', name: 'nursery' },
                    { data: 'verified', name: 'verified', searchable: false },
                    { data: 'signed_up', name: 'signed_up', searchable: false },
                    { data: 'actions', name: 'actions', orderable: false, searchable: false, className: 'text-end' },
                ],
                columnDefs: [
                    { targets: [1, 2, 4, 6], render: function (data) { return data; } },
                ],
            });
            verifiedFilter?.addEventListener('change', () => usersTable.ajax.reload());
        });
    </script>
@endpush
