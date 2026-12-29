@extends('layouts.app')

@section('page_heading', 'Child Records')

@section('content')
@php
    $consentKeys = [
        'local_outings',
        'wider_outings_transport',
        'photos_internal',
        'photos_external',
        'observation_sharing',
        'emergency_medical_treatment',
        'first_aid',
        'medication',
        'sunscreen',
        'nappy_cream',
        'food_tasting',
        'face_paint',
    ];
@endphp
<div class="container">
    <div class="section-card mb-3">
        <div class="section-header align-items-start">
            <div>
                <h2 class="section-title">Child records</h2>
                <p class="section-subtitle mb-0">Profiles, attendance, learning journey, medical details, required ID, and funding code checks for {{ $nursery->name }}.</p>
            </div>
            <div class="d-flex flex-wrap gap-2 phase-four-card-actions">
                <a class="btn btn-primary btn-sm" href="{{ route('children.index') }}">List of children</a>
                <a class="btn btn-outline-primary btn-sm" href="{{ route('reports.attendance.sheet') }}">Attendance</a>
                <a class="btn btn-outline-primary btn-sm" href="{{ route('reports.child-logs.index') }}">Child Logs</a>
                <a class="btn btn-outline-primary btn-sm" href="{{ route('reports.meals-intake.index') }}">Meals &amp; Intake</a>
            </div>
        </div>

        <div class="row g-3">
            <div class="col-6 col-lg">
                <div class="border rounded-3 p-3 h-100">
                    <div class="text-muted small">Children</div>
                    <div class="h4 mb-0">{{ $stats['total'] }}</div>
                </div>
            </div>
            <div class="col-6 col-lg">
                <div class="border rounded-3 p-3 h-100">
                    <div class="text-muted small">Funding codes</div>
                    <div class="h4 mb-0">{{ $stats['with_funding_codes'] }}</div>
                </div>
            </div>
            <div class="col-6 col-lg">
                <div class="border rounded-3 p-3 h-100">
                    <div class="text-muted small">Medical alerts</div>
                    <div class="h4 mb-0">{{ $stats['with_medical_alerts'] }}</div>
                </div>
            </div>
            <div class="col-6 col-lg">
                <div class="border rounded-3 p-3 h-100">
                    <div class="text-muted small">Required uploads</div>
                    <div class="h4 mb-0">{{ $stats['with_required_uploads'] }}</div>
                </div>
            </div>
            <div class="col-6 col-lg">
                <div class="border rounded-3 p-3 h-100">
                    <div class="text-muted small">Consent</div>
                    <div class="h4 mb-0">{{ $stats['with_consent_permissions'] }}</div>
                </div>
            </div>
            <div class="col-6 col-lg">
                <div class="border rounded-3 p-3 h-100">
                    <div class="text-muted small">Parent forms</div>
                    <div class="h4 mb-0">{{ $stats['parent_forms_submitted'] }} / {{ $stats['parent_forms_enabled'] }}</div>
                </div>
            </div>
        </div>
    </div>

    <div class="section-card">
        <div class="section-header">
            <div>
                <h2 class="section-title">Record checklist</h2>
                <p class="section-subtitle mb-0">Open the exact child profile tab needed for the document workflow.</p>
            </div>
            <a class="btn btn-outline-secondary btn-sm" href="{{ route('reports.print-customisation') }}">Print Options</a>
        </div>

        @if ($children->isEmpty())
            <div class="placeholder-box">
                <p class="mb-2">No children yet.</p>
                <span class="text-muted small">Add children before reviewing child records.</span>
            </div>
        @else
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Child</th>
                            <th>Room</th>
                            <th>Funding code</th>
                            <th>Medical alerts</th>
                            <th>Required files</th>
                            <th>Consent</th>
                            <th>Parent form</th>
                            <th class="text-end">Open</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($children as $child)
                            @php
                                $fundingCode = trim((string) data_get($child->about_child_details ?? [], 'funding_code', ''));
                                $alerts = $child->medicalAlertSummary();
                                $requiredFileCount = $child->requiredItems->sum(function ($item) {
                                    return ($item->file_path ? 1 : 0) + $item->files->count();
                                });
                                $consentCount = collect($consentKeys)->filter(fn ($key) => !empty(($child->consent_permissions ?? [])[$key]))->count();
                            @endphp
                            <tr>
                                <td class="fw-semibold">{{ $child->name }}</td>
                                <td>{{ $child->room?->name ?? 'No room' }}</td>
                                <td>
                                    @if ($fundingCode !== '')
                                        <span class="badge bg-success">{{ $fundingCode }}</span>
                                    @else
                                        <span class="text-muted">Missing</span>
                                    @endif
                                </td>
                                <td>
                                    @if (count($alerts) > 0)
                                        <span class="badge bg-warning text-dark">{{ count($alerts) }}</span>
                                    @else
                                        <span class="text-muted">None</span>
                                    @endif
                                </td>
                                <td>{{ $requiredFileCount }}</td>
                                <td>
                                    @if ($consentCount > 0)
                                        <span class="badge bg-success">{{ $consentCount }} / {{ count($consentKeys) }}</span>
                                    @else
                                        <span class="text-muted">Missing</span>
                                    @endif
                                </td>
                                <td>
                                    @if ($child->parent_form_submitted_at)
                                        <span class="badge bg-success">Submitted</span>
                                        <div class="small text-muted">{{ $child->parent_form_submitted_at->format('d/m/Y') }}</div>
                                    @elseif ($child->allow_parent_edit && $child->parent_form_token)
                                        <span class="badge bg-warning text-dark">Pending</span>
                                    @elseif ($child->allow_parent_edit)
                                        <span class="badge bg-secondary">Save profile</span>
                                    @else
                                        <span class="text-muted">Off</span>
                                    @endif
                                </td>
                                <td>
                                    <div class="d-flex flex-wrap justify-content-end gap-1">
                                        <a class="btn btn-outline-primary btn-sm" href="{{ route('children.edit', $child) }}?tab=about">About</a>
                                        <a class="btn btn-outline-primary btn-sm" href="{{ route('children.edit', $child) }}?tab=getting-to-know">All About Me</a>
                                        <a class="btn btn-outline-primary btn-sm" href="{{ route('children.edit', $child) }}?tab=consent">Consent</a>
                                        <a class="btn btn-outline-primary btn-sm" href="{{ route('children.edit', $child) }}?tab=medical">Medical</a>
                                        <a class="btn btn-outline-primary btn-sm" href="{{ route('children.edit', $child) }}?tab=required">Required ID</a>
                                        <a class="btn btn-outline-primary btn-sm" href="{{ route('children.edit', $child) }}?tab=booking">Booking</a>
                                        @if ($child->allow_parent_edit && $child->parent_form_token)
                                            <a class="btn btn-outline-secondary btn-sm" href="{{ route('parent.children.edit', $child->parent_form_token) }}" target="_blank" rel="noopener">Parent Form</a>
                                        @endif
                                    </div>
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
