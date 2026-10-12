<!doctype html>
<html>
<head>
    <meta charset="utf-8">
    <style>
        @page { margin: 20pt; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 9pt; color: #111827; }
        h1 { font-size: 19pt; margin: 0 0 8pt; }
        h2 { font-size: 13pt; background: #dbeafe; padding: 6pt; margin: 12pt 0 6pt; }
        .emergency-page { page-break-after: always; }
        .emergency-heading { font-size: 11pt; font-weight: bold; text-align: center; margin: 0 0 8pt; }
        .cards { width: 100%; border-collapse: collapse; table-layout: fixed; }
        .cards td { width: 50%; height: 150pt; border: 1px solid #374151; padding: 4pt; vertical-align: top; font-size: 8pt; }
        .card-line { margin: 0 0 2.5pt; line-height: 1.12; }
        .card-label { color: #374151; }
        .permission-title { font-weight: bold; margin: 3pt 0 1.5pt; }
        .permission-copy { margin: 0 0 2.5pt; line-height: 1.15; }
        .permission-granted { color: #166534; font-weight: bold; }
        .permission-missing { color: #991b1b; font-weight: bold; }
        .empty-card { background: #f9fafb; }
        .confidential { font-size: 7.5pt; color: #6b7280; text-align: center; margin-top: 3pt; }
        .grid { width: 100%; border-collapse: collapse; }
        .grid td, .grid th { border: 1px solid #9ca3af; padding: 6pt; vertical-align: top; }
        .grid th { text-align: left; background: #f3f4f6; }
        .yes { color: #166534; font-weight: bold; }
        .no { color: #991b1b; font-weight: bold; }
        .summary-page { page-break-inside: avoid; font-size: 7.5pt; }
        .summary-page h1 { font-size: 15pt; margin-bottom: 5pt; }
        .summary-page h2 { font-size: 10pt; padding: 4pt; margin: 6pt 0 4pt; }
        .summary-page .grid td, .summary-page .grid th { padding: 3pt; }
        .summary-page p { margin: 3pt 0; }
    </style>
</head>
<body>
@php
    $childPages = $outing->children->values()->chunk(6)->map(fn($children) => $children->values());
@endphp

@foreach($childPages as $pageChildren)
    <div class="emergency-page">
        <p class="emergency-heading">Please use the emergency records/contact details when taking children off the premises.</p>
        <table class="cards">
            <colgroup><col style="width: 50%"><col style="width: 50%"></colgroup>
            @for($row = 0; $row < 3; $row++)
                <tr>
                    @for($column = 0; $column < 2; $column++)
                        @php
                            $child = $pageChildren->get(($row * 2) + $column);
                        @endphp
                        @if($child)
                            @php
                                $permissions = $child->consent_permissions ?? [];
                                $permissionGranted = !empty($permissions['emergency_medical_treatment']);
                                $signedAt = data_get($permissions, 'signed_at');
                                $telephone = collect([$child->parent_phone, $child->emergency_contact_phone])->filter()->unique()->join(' / ');
                            @endphp
                            <td>
                                <p class="card-line"><span class="card-label">Child's name</span><br><strong>{{ $child->name ?: '____________________________' }}</strong></p>
                                <p class="card-line"><span class="card-label">Address</span><br>{{ $child->parent_address ?: '____________________________' }}</p>
                                <p class="card-line"><span class="card-label">Tel no.</span> {{ $telephone ?: '____________________' }}</p>
                                <p class="card-line"><span class="card-label">DOB</span> {{ $child->date_of_birth?->format('d M Y') ?: '____________________' }}</p>
                                <p class="card-line"><span class="card-label">Name of GP</span> {{ $child->outingCardDoctorName() ?: '____________________' }}</p>

                                <p class="permission-title">Permission to seek Emergency Medical Treatment.</p>
                                <p class="permission-copy">I authorise in my absence for <strong>{{ $nursery->name }}</strong> to seek/give medical/hospital treatment or advice in the event of an emergency.</p>
                                <p class="card-line {{ $permissionGranted ? 'permission-granted' : 'permission-missing' }}">{{ $permissionGranted ? 'PERMISSION GRANTED' : 'PERMISSION NOT RECORDED' }}</p>
                                <p class="card-line"><span class="card-label">Name of child</span> {{ $child->name ?: '____________________' }}</p>
                                <p class="card-line"><span class="card-label">Name of parent</span> {{ $child->parent_name ?: '____________________' }}</p>
                                <p class="card-line"><span class="card-label">Signature / signed by</span> {{ data_get($permissions, 'signed_by') ?: '____________________' }}</p>
                                <p class="card-line"><span class="card-label">Date</span> {{ $signedAt ? \Carbon\Carbon::parse($signedAt)->format('d M Y') : '____________________' }}</p>
                            </td>
                        @else
                            <td class="empty-card">&nbsp;</td>
                        @endif
                    @endfor
                </tr>
            @endfor
        </table>
        <div class="confidential">Confidential emergency information · {{ $outing->title }} · {{ $outing->outing_date->format('d M Y') }} · Page {{ $loop->iteration }} of {{ $childPages->count() }}</div>
    </div>
@endforeach

<div class="summary-page">
    <h1>Outing operational sheet — {{ $outing->title }}</h1>
    <table class="grid">
        <tr><th>Date/time</th><td>{{ $outing->outing_date->format('d M Y') }} {{ $outing->departure_time ? substr($outing->departure_time,0,5) : '' }}–{{ $outing->return_time ? substr($outing->return_time,0,5) : '' }}</td><th>Location</th><td>{{ $outing->location ?: '—' }}</td></tr>
        <tr><th>Staff in charge</th><td>{{ $outing->staffInCharge?->name ?? '—' }}</td><th>Phone / emergency</th><td>{{ $outing->phone ?: '—' }} / {{ $outing->emergency_contact ?: '—' }}</td></tr>
        <tr><th>Children</th><td>{{ $outing->children->pluck('name')->join(', ') ?: 'No children selected' }}</td><th>Risk assessment</th><td>{{ $outing->riskAssessmentItem?->title ?? 'Not linked' }}</td></tr>
    </table>

    <h2>Operational card</h2>
    <table class="grid">
        @foreach(['group_leader'=>'Group leader / meeting point','transport'=>'Transport arrangements','route'=>'Route and headcount points','first_aid'=>'First-aid arrangements','supplies'=>'Food, water and supplies','special_instructions'=>'Special instructions'] as $key=>$label)
            <tr><th>{{ $label }}</th><td>{{ data_get($outing->card_details,$key) ?: '—' }}</td></tr>
        @endforeach
    </table>

    <h2>Preparation checklist</h2>
    <table class="grid">
        @foreach($checklistLabels as $key=>$label)
            <tr><td>{{ $label }}</td><td class="{{ data_get($outing->checklist,$key) ? 'yes' : 'no' }}">{{ data_get($outing->checklist,$key) ? 'YES' : 'NOT CONFIRMED' }}</td></tr>
        @endforeach
    </table>

    <h2>Essential child information</h2>
    <table class="grid">
        <thead><tr><th>Child</th><th>Contacts</th><th>Medical / allergies</th><th>Emergency card</th></tr></thead>
        <tbody>
        @forelse($outing->children as $child)
            <tr>
                <td>{{ $child->name }}</td>
                <td>{{ $child->parent_phone ?: '—' }} / {{ $child->emergency_contact_phone ?: '—' }}</td>
                <td>{{ collect($child->medicalAlertSummary())->join('; ') ?: 'None recorded' }}</td>
                <td class="{{ $child->outingCardIsReady() ? 'yes' : 'no' }}">{{ $child->outingCardIsReady() ? 'READY' : 'REVIEW: '.implode(', ', $child->outingCardMissingFields()) }}</td>
            </tr>
        @empty
            <tr><td colspan="4">No children selected.</td></tr>
        @endforelse
        </tbody>
    </table>

    <h2>Notes</h2>
    <p>{{ $outing->notes ?: '—' }}</p>
</div>
</body>
</html>
