@extends('layouts.app')

@section('page_heading', 'Contacts not receiving texts')

@push('styles')
    <style>
        @media print {
            .dashboard-sidebar, .dashboard-topbar, .no-text-actions { display: none !important; }
            .dashboard-main { padding: 0 !important; }
            .section-card { border: 0 !important; box-shadow: none !important; padding: 0 !important; }
        }
    </style>
@endpush

@section('content')
    <div class="container">
        <div class="section-card">
            <div class="section-header">
                <div>
                    <h2 class="section-title"><i class="fa-solid fa-triangle-exclamation text-warning me-2"></i>Contacts not receiving texts</h2>
                    <p class="section-subtitle">
                        {{ $nursery->name }}: parent / guardian contacts marked as not receiving text messages. Send these contacts printed copies instead.
                    </p>
                </div>
                <div class="no-text-actions d-flex flex-wrap gap-2">
                    <a class="btn btn-outline-secondary btn-sm" href="{{ route('children.index') }}"><i class="fa-solid fa-arrow-left me-1"></i>List of children</a>
                    <button type="button" class="btn btn-outline-secondary btn-sm" onclick="window.print()"><i class="fa-solid fa-print me-1"></i>Print</button>
                    <a class="btn btn-outline-secondary btn-sm" href="{{ route('children.no-text-contacts.pdf') }}"><i class="fa-solid fa-file-pdf me-1"></i>Download PDF</a>
                    <a class="btn btn-outline-secondary btn-sm" href="{{ route('children.no-text-contacts.csv') }}"><i class="fa-solid fa-file-csv me-1"></i>Download CSV</a>
                </div>
            </div>

            @if (empty($contacts))
                <div class="placeholder-box">Every contact with a phone number receives text messages.</div>
            @else
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead>
                            <tr>
                                <th>Child</th>
                                <th>Room</th>
                                <th>Contact</th>
                                <th>Name</th>
                                <th>Phone</th>
                                <th class="no-text-actions"></th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($contacts as $contact)
                                <tr>
                                    <td class="fw-semibold">{{ $contact['child_name'] }}</td>
                                    <td>{{ $contact['room'] }}</td>
                                    <td>{{ $contact['relationship'] }}</td>
                                    <td>{{ $contact['name'] ?: '—' }}</td>
                                    <td>
                                        <i class="fa-solid fa-triangle-exclamation text-warning me-1" title="Does not receive text messages"></i>{{ $contact['phone'] }}
                                    </td>
                                    <td class="no-text-actions text-end">
                                        <a class="btn btn-outline-primary btn-sm" href="{{ route('children.edit', $contact['child_id']) }}">Edit</a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>
    </div>
@endsection
