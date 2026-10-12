@extends('layouts.app')

@section('page_heading', 'Print Customisation')

@section('content')
@php
    $sectionLabels = [
        'staff_details' => 'Staff details',
        'child_details' => 'Child details',
        'consent_permissions' => 'Consent permissions',
        'attendance' => 'Attendance',
        'medical_alerts' => 'Medical alerts',
        'emergency_contacts' => 'Emergency contacts',
    ];
    $permissionLabels = [
        'local_outings' => 'Local outings',
        'wider_outings_transport' => 'Transport outings',
        'photos_internal' => 'Internal photos',
        'photos_external' => 'External photos',
        'observation_sharing' => 'Observation sharing',
        'emergency_medical_treatment' => 'Emergency treatment',
        'first_aid' => 'First aid',
        'medication' => 'Medication',
        'sunscreen' => 'Sunscreen',
        'nappy_cream' => 'Nappy cream',
        'food_tasting' => 'Food tasting',
        'face_paint' => 'Face paint',
    ];
    $isIncluded = fn (string $key) => in_array($key, $includedSections, true);
@endphp

<div class="container print-customisation">
    <div class="section-card mb-3 no-print">
        <div class="section-header">
            <div>
                <h2 class="section-title">Print Customisation</h2>
                <p class="section-subtitle mb-0">Choose the nursery information to include in a printable pack.</p>
            </div>
            <div class="phase-four-card-actions">
                <button type="button" class="btn btn-primary" onclick="window.print()">Print</button>
            </div>
        </div>

        <form class="row g-3 align-items-end" method="GET" action="{{ route('reports.print-customisation') }}">
            <div class="col-md-3">
                <label class="form-label">Date</label>
                <input type="date" class="form-control" name="date" value="{{ $selectedDate }}">
            </div>
            <div class="col-md-3">
                <label class="form-label">Room</label>
                <select class="form-select" name="room_id">
                    <option value="">All rooms</option>
                    @foreach ($rooms as $room)
                        <option value="{{ $room->id }}" @selected((string) $selectedRoomId === (string) $room->id)>{{ $room->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-6">
                <label class="form-label">Include</label>
                <div class="d-flex flex-wrap gap-3">
                    @foreach ($sectionLabels as $value => $label)
                        <label class="form-check mb-0">
                            <input class="form-check-input" type="checkbox" name="include[]" value="{{ $value }}" @checked($isIncluded($value))>
                            <span class="form-check-label">{{ $label }}</span>
                        </label>
                    @endforeach
                </div>
            </div>
            <div class="col-12">
                <button type="submit" class="btn btn-outline-primary">Apply</button>
                <a class="btn btn-outline-secondary" href="{{ route('reports.index') }}">Back to reports</a>
            </div>
        </form>
    </div>

    <div class="print-pack">
        @include('partials.nursery_print_header', [
            'nursery' => $nursery,
            'title' => 'Printable Nursery Pack',
            'meta' => \Carbon\Carbon::parse($selectedDate)->format('d M Y') . ($selectedRoomId ? ' | ' . optional($rooms->firstWhere('id', (int) $selectedRoomId))->name : ' | All rooms'),
        ])

        @if (empty($includedSections))
            <div class="print-section">
                <p class="text-muted mb-0">No sections selected.</p>
            </div>
        @endif

        @if ($isIncluded('staff_details'))
            <div class="print-section">
                <h3>Staff Details</h3>
                <table class="print-table">
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Email</th>
                            <th>Rooms</th>
                            <th>DBS Expiry</th>
                            <th>Training Expiry</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($staff as $member)
                            <tr>
                                <td>{{ $member->name }}</td>
                                <td>{{ $member->email }}</td>
                                <td>{{ $member->rooms->pluck('name')->join(', ') ?: '—' }}</td>
                                <td>{{ optional($member->dbs_expiry_date)->format('d M Y') ?: '—' }}</td>
                                <td>{{ optional($member->training_certificate_expiry_date)->format('d M Y') ?: '—' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5">No staff found.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        @endif

        @if ($isIncluded('child_details'))
            <div class="print-section">
                <h3>Child Details</h3>
                <table class="print-table">
                    <thead>
                        <tr>
                            <th>Name</th>
                            <th>Room</th>
                            <th>Date of Birth</th>
                            <th>Parent / Guardian</th>
                            <th>Funding Code</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($children as $child)
                            <tr>
                                <td>{{ $child->name }}</td>
                                <td>{{ $child->room?->name ?? 'Unassigned' }}</td>
                                <td>{{ optional($child->date_of_birth)->format('d M Y') ?: '—' }}</td>
                                <td>{{ $child->parent_name ?: data_get($child->parent_guardian_details, 'guardian_name', '—') }}</td>
                                <td>{{ data_get($child->about_child_details, 'funding_code', '—') ?: '—' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5">No children found.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        @endif

        @if ($isIncluded('attendance'))
            <div class="print-section">
                <h3>Attendance</h3>
                <table class="print-table">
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
                    <tbody>
                        @forelse ($attendanceRows as $row)
                            <tr>
                                <td>{{ \Carbon\Carbon::parse($row->signed_at)->format('g:i A') }}</td>
                                <td>{{ $row->child_name }}</td>
                                <td>{{ $row->room_name ?: '—' }}</td>
                                <td>{{ \Illuminate\Support\Str::headline($row->sign_type ?? '') }}</td>
                                <td>{{ $row->staff_name ?: '—' }}</td>
                                <td>{{ trim(($row->note ?? '') . ' ' . ($row->extra_note ?? '')) ?: '—' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="6">No attendance records for this date.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        @endif

        @if ($isIncluded('consent_permissions'))
            <div class="print-section">
                <h3>Consent Permissions</h3>
                <table class="print-table">
                    <thead>
                        <tr>
                            <th>Child</th>
                            <th>Room</th>
                            <th>Permissions</th>
                            <th>Signed</th>
                            <th>Notes</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($children as $child)
                            @php
                                $permissions = $child->consent_permissions ?? [];
                                $selectedPermissions = collect($permissionLabels)
                                    ->filter(fn ($label, $key) => !empty($permissions[$key]))
                                    ->values()
                                    ->all();
                            @endphp
                            <tr>
                                <td>{{ $child->name }}</td>
                                <td>{{ $child->room?->name ?? 'Unassigned' }}</td>
                                <td>{{ $selectedPermissions ? implode(' | ', $selectedPermissions) : 'No permissions recorded' }}</td>
                                <td>
                                    {{ data_get($permissions, 'signed_by') ?: 'Unsigned' }}
                                    @if (data_get($permissions, 'signed_at'))
                                        <br>{{ \Carbon\Carbon::parse(data_get($permissions, 'signed_at'))->format('d M Y') }}
                                    @endif
                                </td>
                                <td>{{ data_get($permissions, 'notes') ?: '—' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5">No children found.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        @endif

        @if ($isIncluded('medical_alerts'))
            <div class="print-section">
                <h3>Medical Alerts</h3>
                <table class="print-table">
                    <thead>
                        <tr>
                            <th>Child</th>
                            <th>Room</th>
                            <th>Alerts</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($children->filter(fn ($child) => !empty($child->medicalAlertSummary())) as $child)
                            <tr>
                                <td>{{ $child->name }}</td>
                                <td>{{ $child->room?->name ?? 'Unassigned' }}</td>
                                <td>{{ implode(' | ', $child->medicalAlertSummary()) }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="3">No medical alerts.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        @endif

        @if ($isIncluded('emergency_contacts'))
            <div class="print-section">
                <h3>Emergency Contacts</h3>
                <table class="print-table">
                    <thead>
                        <tr>
                            <th>Child</th>
                            <th>Parent / Guardian</th>
                            <th>Parent Phone</th>
                            <th>Emergency Contact</th>
                            <th>Emergency Phone</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($children as $child)
                            <tr>
                                <td>{{ $child->name }}</td>
                                <td>{{ $child->parent_name ?: data_get($child->parent_guardian_details, 'guardian_name', '—') }}</td>
                                <td>{{ $child->parent_phone ?: data_get($child->parent_guardian_details, 'guardian_mobile', '—') }}</td>
                                <td>{{ $child->emergency_contact_name ?: '—' }}</td>
                                <td>{{ $child->emergency_contact_phone ?: '—' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5">No children found.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>

<style>
    .print-pack {
        background: #fff;
        border: 1px solid rgba(31, 42, 55, 0.12);
        padding: 18px;
    }
    .print-section {
        margin-top: 18px;
        break-inside: avoid;
    }
    .print-section h3 {
        font-size: 1rem;
        font-weight: 800;
        margin: 0 0 8px;
    }
    .print-table {
        width: 100%;
        border-collapse: collapse;
        font-size: 0.82rem;
    }
    .print-table th,
    .print-table td {
        border: 1px solid #111827;
        padding: 7px 8px;
        vertical-align: top;
    }
    .print-table th {
        background: #f3f4f6;
        font-weight: 800;
    }
    @media print {
        @page { margin: 10mm; }
        body { background: #fff !important; }
        .dashboard-sidebar, .dashboard-topbar, .no-print { display: none !important; }
        .dashboard-main { padding: 0 !important; }
        .print-customisation { padding: 0 !important; max-width: none !important; }
        .print-pack { border: 0; padding: 0; }
        .print-table th { background: #e5e7eb !important; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
    }
</style>
@endsection
