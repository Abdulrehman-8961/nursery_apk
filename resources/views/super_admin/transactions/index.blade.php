@extends('layouts.app')

@section('page_heading', 'Super Admin • Transactions')

@push('styles')
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/datatables.net-bs5@2.0.8/css/dataTables.bootstrap5.min.css">
@endpush

@section('content')
    <div class="container-fluid">
        <div class="section-card">
            <div class="section-header">
                <div>
                    <h2 class="section-title">Transactions</h2>
                    <p class="section-subtitle mb-0">All subscription payments across all nurseries.</p>
                </div>
            </div>
            <div class="table-responsive">
                <table class="table align-middle mb-0" id="superAdminTransactionsTable">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Paid at</th>
                            <th>Nursery</th>
                            <th>Amount</th>
                            <th>Status</th>
                            <th>Method</th>
                            <th>Payment / Reference</th>
                            <th>Description</th>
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

            const $table = jQuery('#superAdminTransactionsTable');
            if (!$table.length) {
                return;
            }

            $table.DataTable({
                processing: true,
                serverSide: true,
                searching: true,
                lengthChange: true,
                pageLength: 25,
                order: [[0, 'desc']],
                ajax: {
                    url: @json(route('super_admin.transactions.data')),
                    type: 'GET',
                },
                columns: [
                    { data: 'id', name: 'id' },
                    { data: 'paid_at', name: 'paid_at' },
                    { data: 'nursery', name: 'nursery', orderable: false, searchable: true },
                    { data: 'amount', name: 'amount' },
                    { data: 'status', name: 'status' },
                    { data: 'method', name: 'method', orderable: false, searchable: false },
                    { data: 'intent', name: 'intent', orderable: false, searchable: true },
                    { data: 'description', name: 'description', orderable: false, searchable: true },
                    { data: 'actions', name: 'actions', orderable: false, searchable: false, className: 'text-end' },
                ],
                columnDefs: [
                    { targets: [2, 4, 6], render: function (data) { return data; } },
                    {
                        targets: 8,
                        render: function (data) {
                            const href = (data || '').toString();
                            return `<a class="btn btn-sm btn-primary" href="${href}">View</a>`;
                        }
                    },
                ],
            });
        });
    </script>
@endpush
