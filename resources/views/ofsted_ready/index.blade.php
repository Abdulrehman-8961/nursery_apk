@extends('layouts.app')

@section('page_heading', 'Ofsted Ready')

@section('content')
<div class="container">
    <div class="section-card mb-3">
        <div class="section-header align-items-start">
            <div>
                <h2 class="section-title">Ofsted ready</h2>
                <p class="section-subtitle mb-0">One-click access to child files, staff files, policies, risk assessments, registers, training records, and fire drill evidence.</p>
            </div>
            <div class="d-flex flex-wrap gap-2 phase-four-card-actions">
                <a class="btn btn-primary btn-sm" href="{{ route('ofsted-ready.inspection-dashboard') }}">Readiness Dashboard</a>
                <a class="btn btn-outline-primary btn-sm" href="{{ route('ofsted-ready.policies') }}">Policies</a>
                <a class="btn btn-outline-primary btn-sm" href="{{ route('ofsted-ready.checklist') }}">Checklist</a>
                <a class="btn btn-outline-primary btn-sm" href="{{ route('risk-assessment.index') }}">Risk Assessments</a>
            </div>
        </div>

        <div class="row g-3">
            <div class="col-6 col-lg-3">
                <div class="border rounded-3 p-3 h-100">
                    <div class="text-muted small">Child files</div>
                    <div class="h4 mb-0">{{ $stats['child_files_with_uploads'] }} / {{ $stats['children'] }}</div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="border rounded-3 p-3 h-100">
                    <div class="text-muted small">Consent</div>
                    <div class="h4 mb-0">{{ $stats['child_consent_permissions'] }} / {{ $stats['children'] }}</div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="border rounded-3 p-3 h-100">
                    <div class="text-muted small">Staff files</div>
                    <div class="h4 mb-0">{{ $stats['staff'] }}</div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="border rounded-3 p-3 h-100">
                    <div class="text-muted small">Expiring staff docs</div>
                    <div class="h4 mb-0">{{ $stats['staff_expiring'] }}</div>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <div class="border rounded-3 p-3 h-100">
                    <div class="text-muted small">Risk items</div>
                    <div class="h4 mb-0">{{ $stats['risk_items'] }}</div>
                </div>
            </div>
        </div>
    </div>

    <div class="section-card">
        <div class="section-header">
            <div>
                <h2 class="section-title">Inspection checklist</h2>
                <p class="section-subtitle mb-0">Each row opens the active part of the system that stores the evidence.</p>
            </div>
            <a class="btn btn-outline-secondary btn-sm" href="{{ route('reports.index') }}">Reports</a>
        </div>

        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Area</th>
                        <th>Evidence source</th>
                        <th>Status</th>
                        <th class="text-end">Open</th>
                    </tr>
                </thead>
                <tbody>
                    <tr>
                        <td class="fw-semibold">Child files</td>
                        <td>Profiles, required ID, medical alerts, funding codes</td>
                        <td>{{ $stats['child_files_with_uploads'] }} child file upload set{{ $stats['child_files_with_uploads'] === 1 ? '' : 's' }}</td>
                        <td class="text-end"><a class="btn btn-outline-primary btn-sm" href="{{ route('children.records') }}">Open</a></td>
                    </tr>
                    <tr>
                        <td class="fw-semibold">Consent and permissions</td>
                        <td>Outings, photos, medical, care routine, and activity permissions</td>
                        <td>{{ $stats['child_consent_permissions'] }} consent record{{ $stats['child_consent_permissions'] === 1 ? '' : 's' }} started</td>
                        <td class="text-end"><a class="btn btn-outline-primary btn-sm" href="{{ route('children.records.consent-permissions') }}">Open</a></td>
                    </tr>
                    <tr>
                        <td class="fw-semibold">Staff files</td>
                        <td>Profiles, DBS dates, training dates, staff logs</td>
                        <td>{{ $stats['staff_expiring'] }} expiring document reminder{{ $stats['staff_expiring'] === 1 ? '' : 's' }}</td>
                        <td class="text-end"><a class="btn btn-outline-primary btn-sm" href="{{ route('ofsted-ready.expiring-certificates') }}">Open</a></td>
                    </tr>
                    <tr>
                        <td class="fw-semibold">Policies and procedures</td>
                        <td>Ofsted checklist hub and report exports</td>
                        <td>Ready for policy review dates and evidence notes</td>
                        <td class="text-end"><a class="btn btn-outline-primary btn-sm" href="{{ route('ofsted-ready.policies') }}">Open</a></td>
                    </tr>
                    <tr>
                        <td class="fw-semibold">Risk assessments</td>
                        <td>Daily/weekly risk assessments and compliance report</td>
                        <td>{{ $stats['risk_items'] }} active item{{ $stats['risk_items'] === 1 ? '' : 's' }}</td>
                        <td class="text-end"><a class="btn btn-outline-primary btn-sm" href="{{ route('risk-assessment.index') }}">Open</a></td>
                    </tr>
                    <tr>
                        <td class="fw-semibold">Registers</td>
                        <td>Attendance sheet and attendance reports</td>
                        <td>Printable attendance register available</td>
                        <td class="text-end"><a class="btn btn-outline-primary btn-sm" href="{{ route('reports.attendance.sheet') }}">Open</a></td>
                    </tr>
                    <tr>
                        <td class="fw-semibold">Fire drill records</td>
                        <td>Compliance evidence and action notes</td>
                        <td>Use Ofsted action list with risk assessment evidence</td>
                        <td class="text-end"><a class="btn btn-outline-primary btn-sm" href="{{ route('ofsted-ready.fire-drills') }}">Open</a></td>
                    </tr>
                    <tr>
                        <td class="fw-semibold">Parent feedback</td>
                        <td>Parent communication summary</td>
                        <td>Report available for review</td>
                        <td class="text-end"><a class="btn btn-outline-primary btn-sm" href="{{ route('ofsted-ready.parent-feedback') }}">Open</a></td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection
