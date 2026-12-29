<!doctype html>
<html>
<head>
    <meta charset="utf-8">
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 11px; color: #111827; }
        .wrap { padding: 8px; }
        h2 { font-size: 14px; margin: 16px 0 6px; padding-bottom: 4px; border-bottom: 2px solid #1f6f63; }
        h3 { font-size: 12px; margin: 12px 0 4px; color: #1f6f63; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 8px; page-break-inside: auto; }
        tr { page-break-inside: avoid; }
        th, td { border: 1px solid #d1d5db; padding: 6px 7px; vertical-align: top; }
        th { width: 38%; background: #f3f4f6; text-align: left; font-weight: bold; }
        td { min-height: 18px; }
        .blank { height: 16px; }
        .photo { float: right; width: 90px; height: 90px; border: 1px solid #d1d5db; border-radius: 6px; margin: 0 0 8px 12px; }
        .muted { color: #6b7280; }
        .grid { width: 100%; }
        .grid td { width: 50%; }
        .line { border-bottom: 1px solid #111827; height: 22px; }
        .small { font-size: 10px; }
    </style>
</head>
<body>
@php
    $about = $child->about_child_details ?? [];
    $guardians = $child->parent_guardian_details ?? [];
    $getting = $child->getting_to_know ?? [];
    $yesNo = ['yes' => 'Yes', 'no' => 'No'];
    $date = fn ($value) => $value ? \Illuminate\Support\Carbon::parse($value)->format('d/m/Y') : null;
    // Unanswered questions print as an empty row so the form can be filled in by hand.
    $value = fn ($text) => filled($text) ? e($text) : '<div class="blank"></div>';
    $photoPath = $child->photo_path ? \App\Support\Uploads::path($child->photo_path) : null;
    $hasPhoto = $photoPath && is_file($photoPath) && preg_match('/\.(jpe?g|png|gif)$/i', $photoPath);
@endphp
<div class="wrap">
    @include('partials.nursery_print_header', [
        'nursery' => $nursery,
        'mode' => 'pdf',
        'title' => 'About the child - Getting to know your child',
        'meta' => $child->name . ' - Generated ' . $generatedAt->format('d/m/Y'),
    ])

    <h2>About the child</h2>
    @if ($hasPhoto)
        <img class="photo" src="{{ $photoPath }}" alt="Child photo">
    @endif
    <table>
        <tr><th>Name</th><td>{!! $value($child->name) !!}</td></tr>
        <tr><th>Surname</th><td>{!! $value(data_get($about, 'surname')) !!}</td></tr>
        <tr><th>Child's Hebrew name</th><td>{!! $value(data_get($about, 'hebrew_name')) !!}</td></tr>
        <tr><th>Date of birth</th><td>{!! $value($child->date_of_birth?->format('d/m/Y')) !!}</td></tr>
        <tr><th>Age</th><td>{!! $value(\App\Support\ChildAge::label($child)) !!}</td></tr>
        <tr><th>Room</th><td>{!! $value($child->room?->name) !!}</td></tr>
        <tr><th>Country of birth</th><td>{!! $value($child->country_of_birth) !!}</td></tr>
        <tr><th>Gender</th><td>{!! $value($child->gender ? ucfirst($child->gender) : null) !!}</td></tr>
        <tr><th>First language</th><td>{!! $value($child->first_language) !!}</td></tr>
        <tr><th>Second language</th><td>{!! $value($child->second_language) !!}</td></tr>
        <tr><th>Home number</th><td>{!! $value(data_get($about, 'home_number')) !!}</td></tr>
        <tr><th>Child funding code</th><td>{!! $value(data_get($about, 'funding_code')) !!}</td></tr>
        <tr><th>Funding code expiry / reconfirmation date</th><td>{!! $value($date(data_get($about, 'funding_expiry_date'))) !!}</td></tr>
        <tr><th>Funding information</th><td>{!! $value(data_get($about, 'funding_information')) !!}</td></tr>
        <tr><th>Who will usually collect the child?</th><td>{!! $value(data_get($about, 'usual_collector')) !!}</td></tr>
        <tr><th>Who may sometimes fetch the child?</th><td>{!! $value(data_get($about, 'occasional_collector')) !!}</td></tr>
    </table>

    <h2>Parents or guardians</h2>
    <table>
        <tr><th>Name</th><td>{!! $value($child->parent_name) !!}</td></tr>
        <tr><th>Title</th><td>{!! $value($child->parent_title) !!}</td></tr>
        <tr><th>Relationship to child</th><td>{!! $value($child->parent_relationship ? ucfirst($child->parent_relationship) : null) !!}</td></tr>
        <tr><th>Email</th><td>{!! $value($child->parent_email) !!}</td></tr>
        <tr><th>Phone</th><td>{!! $value($child->parent_phone) !!}</td></tr>
        <tr><th>Street address</th><td>{!! $value($child->parent_address) !!}</td></tr>
        <tr><th>Mother's name</th><td>{!! $value(data_get($guardians, 'mother_name')) !!}</td></tr>
        <tr><th>Mother's NI number</th><td>{!! $value(data_get($guardians, 'mother_ni_number')) !!}</td></tr>
        <tr><th>Mother's mobile number</th><td>{!! $value(data_get($guardians, 'mother_mobile')) !!}</td></tr>
        <tr><th>Father's name</th><td>{!! $value(data_get($guardians, 'father_name')) !!}</td></tr>
        <tr><th>Father's NI number</th><td>{!! $value(data_get($guardians, 'father_ni_number')) !!}</td></tr>
        <tr><th>Father's mobile number</th><td>{!! $value(data_get($guardians, 'father_mobile')) !!}</td></tr>
        <tr><th>Guardian name</th><td>{!! $value(data_get($guardians, 'guardian_name')) !!}</td></tr>
        <tr><th>Guardian mobile number</th><td>{!! $value(data_get($guardians, 'guardian_mobile')) !!}</td></tr>
        <tr><th>Emergency contact name</th><td>{!! $value($child->emergency_contact_name) !!}</td></tr>
        <tr><th>Emergency contact phone</th><td>{!! $value($child->emergency_contact_phone) !!}</td></tr>
    </table>

    <h2>Getting to know your child</h2>
    <table>
        <tr><th>Is your child toilet trained?</th><td>{{ $child->child_toilet_trained ? 'Yes' : 'No' }}</td></tr>
    </table>
    @foreach ($sections as $sectionKey => [$title, $questions])
        <h3>{{ $title }}</h3>
        <table>
            @foreach ($questions as $field => $question)
                @php
                    $answer = data_get($getting, $sectionKey . '.' . $field);
                    if ($sectionKey === 'additional_information' && $field === 'anything_else') {
                        $answer = $answer ?: $child->child_additional_info;
                    }
                    if (in_array($field, ['attended_before', 'twenty_seven_month_check_completed'], true)) {
                        $answer = $yesNo[$answer] ?? $answer;
                    }
                    if ($field === 'due_date') {
                        $answer = $date($answer);
                    }
                @endphp
                <tr><th>{{ $question }}</th><td>{!! $value($answer) !!}</td></tr>
            @endforeach
        </table>
    @endforeach

    @php $questions = collect($child->child_questions ?? [])->filter(fn ($row) => filled($row['label'] ?? null) || filled($row['answer'] ?? null)); @endphp
    @if ($questions->isNotEmpty())
        <h3>Other questions</h3>
        <table>
            @foreach ($questions as $row)
                <tr><th>{{ $row['label'] ?? 'Question' }}</th><td>{!! $value($row['answer'] ?? null) !!}</td></tr>
            @endforeach
        </table>
    @endif

    <h2>Parent / guardian declaration</h2>
    <table class="grid">
        <tr>
            <td><div class="small muted">Parent / guardian name</div><div class="line"></div></td>
            <td><div class="small muted">Signature</div><div class="line"></div></td>
        </tr>
        <tr>
            <td><div class="small muted">Date</div><div class="line"></div></td>
            <td><div class="small muted">Key person</div><div class="line"></div></td>
        </tr>
    </table>
</div>
</body>
</html>
