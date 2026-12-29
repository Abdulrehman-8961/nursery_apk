<!doctype html>
<html>
<head>
    <meta charset="utf-8">
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #111827; }
        .wrap { padding: 8px; }
        h2 { font-size: 14px; margin: 16px 0 6px; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 10px; }
        th, td { border: 1px solid #d1d5db; padding: 7px; vertical-align: top; }
        th { width: 28%; background: #f3f4f6; text-align: left; }
        .grid { width: 100%; }
        .grid td { width: 50%; }
        .muted { color: #6b7280; }
        .line { border-bottom: 1px solid #111827; height: 22px; }
        .small { font-size: 10px; }
    </style>
</head>
<body>
@php
    $about = $child->about_child_details ?? [];
    $guardians = $child->parent_guardian_details ?? [];
    $getting = $child->getting_to_know ?? [];
    $permissions = $child->consent_permissions ?? [];
    $requiredItems = $child->requiredItems ?? collect();
@endphp
<div class="wrap">
    @include('partials.nursery_print_header', [
        'nursery' => $nursery,
        'mode' => 'pdf',
        'title' => 'Child profile form',
        'meta' => $child->name . ' - Generated ' . $generatedAt->format('d/m/Y'),
    ])

    <h2>General details</h2>
    <table>
        <tr><th>Child name</th><td>{{ $child->name ?: '-' }}</td></tr>
        <tr><th>Surname</th><td>{{ data_get($about, 'surname') ?: '-' }}</td></tr>
        <tr><th>Hebrew name</th><td>{{ data_get($about, 'hebrew_name') ?: '-' }}</td></tr>
        <tr><th>Date of birth</th><td>{{ $child->date_of_birth?->format('d/m/Y') ?: '-' }}</td></tr>
        <tr><th>Age</th><td>{{ \App\Support\ChildAge::label($child) ?: '-' }}</td></tr>
        <tr><th>Room</th><td>{{ $child->room?->name ?: '-' }}</td></tr>
        <tr><th>Country of birth</th><td>{{ $child->country_of_birth ?: '-' }}</td></tr>
        <tr><th>Gender</th><td>{{ $child->gender ?: '-' }}</td></tr>
        <tr><th>First language</th><td>{{ $child->first_language ?: '-' }}</td></tr>
        <tr><th>Second language</th><td>{{ $child->second_language ?: '-' }}</td></tr>
        <tr><th>Home number</th><td>{{ data_get($about, 'home_number') ?: '-' }}</td></tr>
        <tr><th>Funding code</th><td>{{ data_get($about, 'funding_code') ?: '-' }}</td></tr>
    </table>

    <h2>Parents, guardians, and emergency contacts</h2>
    <table>
        <tr><th>Primary parent</th><td>{{ $child->parent_name ?: '-' }}</td></tr>
        <tr><th>Email</th><td>{{ $child->parent_email ?: '-' }}</td></tr>
        <tr><th>Phone</th><td>{{ $child->parent_phone ?: '-' }}</td></tr>
        <tr><th>Primary contact receives text messages</th><td>{{ $child->parent_phone ? ($child->parent_receives_text_messages ? 'Yes' : 'No - flagged') : 'No phone recorded' }}</td></tr>
        <tr><th>Address</th><td>{{ $child->parent_address ?: '-' }}</td></tr>
        <tr><th>Mother</th><td>{{ data_get($guardians, 'mother_name') ?: '-' }}</td></tr>
        <tr><th>Mother NI</th><td>{{ data_get($guardians, 'mother_ni_number') ?: '-' }}</td></tr>
        <tr><th>Mother mobile</th><td>{{ data_get($guardians, 'mother_mobile') ?: '-' }}</td></tr>
        <tr><th>Father</th><td>{{ data_get($guardians, 'father_name') ?: '-' }}</td></tr>
        <tr><th>Father NI</th><td>{{ data_get($guardians, 'father_ni_number') ?: '-' }}</td></tr>
        <tr><th>Father mobile</th><td>{{ data_get($guardians, 'father_mobile') ?: '-' }}</td></tr>
        <tr><th>Guardian</th><td>{{ data_get($guardians, 'guardian_name') ?: '-' }}</td></tr>
        <tr><th>Guardian mobile</th><td>{{ data_get($guardians, 'guardian_mobile') ?: '-' }}</td></tr>
        <tr><th>Emergency contact</th><td>{{ $child->emergency_contact_name ?: '-' }}</td></tr>
        <tr><th>Emergency phone</th><td>{{ $child->emergency_contact_phone ?: '-' }}</td></tr>
        <tr><th>Emergency contact receives text messages</th><td>{{ $child->emergency_contact_phone ? ($child->emergency_contact_receives_text_messages ? 'Yes' : 'No - flagged') : 'No phone recorded' }}</td></tr>
    </table>

    <h2>Collection details</h2>
    <table>
        <tr><th>Usual collector</th><td>{{ data_get($about, 'usual_collector') ?: $child->collection_name ?: '-' }}</td></tr>
        <tr><th>Occasional collector</th><td>{{ data_get($about, 'occasional_collector') ?: '-' }}</td></tr>
        <tr><th>Relationship</th><td>{{ $child->collection_relationship ?: '-' }}</td></tr>
        <tr><th>Phone</th><td>{{ $child->collection_phone ?: '-' }}</td></tr>
        <tr><th>Address</th><td>{{ $child->collection_address ?: '-' }}</td></tr>
        <tr><th>Notes</th><td>{{ $child->collection_notes ?: '-' }}</td></tr>
    </table>

    <h2>Medical and health</h2>
    <table>
        <tr><th>Immunised</th><td>{{ $child->is_immunised ? 'Yes' : 'No / not recorded' }}</td></tr>
        <tr><th>Anaphylaxis risk</th><td>{{ $child->anaphylaxis_risk ? 'Yes' : 'No / not recorded' }}</td></tr>
        <tr><th>Allergies</th><td>
            @forelse (($child->allergies ?? []) as $allergy)
                <div>{{ $allergy['name'] ?? 'Allergy' }} {{ !empty($allergy['severity']) ? '(' . $allergy['severity'] . ')' : '' }}</div>
            @empty
                -
            @endforelse
        </td></tr>
        <tr><th>Medical conditions</th><td>
            @forelse (($child->medical_conditions ?? []) as $condition)
                <div>{{ $condition['name'] ?? 'Condition' }}</div>
            @empty
                -
            @endforelse
        </td></tr>
        <tr><th>Dietary requirements</th><td>{{ implode(', ', (array) data_get($child->dietary_requirements ?? [], 'types', [])) ?: '-' }}</td></tr>
        <tr><th>Medical notes</th><td>{{ $child->medical_notes ?: '-' }}</td></tr>
    </table>

    <h2>Getting to know the child</h2>
    <table>
        <tr><th>Additional information</th><td>{{ $child->child_additional_info ?: data_get($getting, 'additional_information') ?: '-' }}</td></tr>
        <tr><th>Fears</th><td>{{ implode(', ', $child->child_fears ?? []) ?: '-' }}</td></tr>
        <tr><th>Enjoys</th><td>{{ implode(', ', $child->child_enjoys ?? []) ?: '-' }}</td></tr>
    </table>

    <h2>Required documents</h2>
    <table>
        @forelse ($requiredItems as $item)
            <tr>
                <th>{{ $item->name ?: 'Required document' }}</th>
                <td>
                    @forelse ($item->files as $file)
                        <div>{{ $file->original_name ?: basename($file->file_path) }}</div>
                    @empty
                        <span class="muted">No uploaded files.</span>
                    @endforelse
                </td>
            </tr>
        @empty
            <tr><th>Documents</th><td>No required documents uploaded.</td></tr>
        @endforelse
    </table>

    <h2>Parent / guardian declaration</h2>
    <table class="grid">
        <tr>
            <td><div class="small muted">Parent / guardian name</div><div class="line"></div></td>
            <td><div class="small muted">Signature</div><div class="line"></div></td>
        </tr>
        <tr>
            <td><div class="small muted">Date</div><div class="line"></div></td>
            <td><div class="small muted">Staff checked by</div><div class="line"></div></td>
        </tr>
    </table>
</div>
</body>
</html>
