@extends('layouts.app')

@section('page_heading', 'Termly Reminders')

@section('content')
<div class="container">
    <div class="section-card mb-3">
        <div class="section-header align-items-start">
            <div>
                <h2 class="section-title">Termly Reminders</h2>
                <p class="section-subtitle mb-0">Funding code reconfirmation, booking-period checks, and 27 month review reminders.</p>
            </div>
            <div class="d-flex flex-wrap gap-2 phase-four-card-actions">
                <a class="btn btn-primary btn-sm" href="{{ route('tracking.termly-tracking') }}">Termly Tracking</a>
                <a class="btn btn-outline-primary btn-sm" href="{{ route('tracking.27-month-check') }}">27 Month Check</a>
                <a class="btn btn-outline-secondary btn-sm" href="{{ route('finance.funding-codes') }}">Finance Funding Codes</a>
            </div>
        </div>

        <div class="row g-3">
            <div class="col-6 col-lg-3">
                <div class="border rounded-3 p-3 h-100">
                    <div class="text-muted small">Children</div>
                    <div class="h4 mb-0">{{ $stats['children'] }}</div>
                    <div class="text-muted small mt-1">Profiles checked</div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="border rounded-3 p-3 h-100">
                    <div class="text-muted small">Missing codes</div>
                    <div class="h4 mb-0">{{ $stats['funding_missing'] }}</div>
                    <div class="text-muted small mt-1">Need finance follow-up</div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="border rounded-3 p-3 h-100">
                    <div class="text-muted small">Reconfirm due</div>
                    <div class="h4 mb-0">{{ $stats['reconfirm_due'] }}</div>
                    <div class="text-muted small mt-1">Next 45 days</div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="border rounded-3 p-3 h-100">
                    <div class="text-muted small">27 month window</div>
                    <div class="h4 mb-0">{{ $stats['review_window'] }}</div>
                    <div class="text-muted small mt-1">Tracking reviews</div>
                </div>
            </div>
        </div>
    </div>

    <div class="section-card">
        <div class="section-header">
            <div>
                <h2 class="section-title">Reminder checks</h2>
                <p class="section-subtitle mb-0">Open the child booking tab to update funding code and booking period details.</p>
            </div>
            <a class="btn btn-outline-secondary btn-sm" href="{{ route('tracking.termly-tracking') }}">Termly Tracking</a>
        </div>

        @if ($rows->isEmpty())
            <div class="placeholder-box">
                <p class="mb-2">No children to review yet.</p>
                <span class="text-muted small">Add children before using termly reminders.</span>
            </div>
        @else
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Child</th>
                            <th>Reminder detail</th>
                            <th>Status</th>
                            <th class="text-end">Open</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($rows as $row)
                            <tr>
                                <td class="fw-semibold">{{ $row['child']->name }}</td>
                                <td>{{ $row['detail'] }}</td>
                                <td><span class="badge {{ $row['badge_class'] }}">{{ $row['status'] }}</span></td>
                                <td class="text-end">
                                    <a class="btn btn-outline-primary btn-sm" href="{{ route('children.edit', $row['child']) }}?tab=booking">Open</a>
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
