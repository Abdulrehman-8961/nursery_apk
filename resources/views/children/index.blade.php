@extends('layouts.app')

@section('page_heading', 'List of children')

@section('content')
<div class="container">
    <div class="page-hero">
        <div>
            <span class="hero-tag">Children</span>
            <h1 class="display-6 fw-bold mb-2">List of children</h1>
            <p class="text-muted mb-0">View, edit, and manage children enrolled in {{ $nursery->name }}.</p>
        </div>
        @php
            $flagColumns = [
                'child', 'room', 'parent_name', 'parent_phone', 'parent_text_messages',
                'emergency_contact_name', 'emergency_contact_phone', 'emergency_text_messages',
            ];
            $flagQuery = ['text_message_status' => 'opted_out', 'columns' => $flagColumns];
        @endphp
        <div class="d-flex flex-wrap gap-2">
            <a class="btn btn-outline-warning btn-lg" href="{{ route('children.index', $flagQuery) }}">
                Text-message flags ({{ $flaggedTextMessageContactsCount }})
            </a>
            <a class="btn btn-primary btn-lg" href="{{ route('children.create') }}">Add child</a>
        </div>
    </div>

    @if (session('status'))
        <div class="alert alert-success">{{ session('status') }}</div>
    @endif
    <form method="GET" action="{{ route('children.index') }}" class="section-card mb-3">
        <div class="section-header align-items-start">
            <div>
                <h2 class="section-title">List of children</h2>
                <p class="section-subtitle">Choose the columns you need, add blank marking columns, then export.</p>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <button class="btn btn-outline-primary btn-sm" type="submit">Apply columns</button>
                <button class="btn btn-outline-secondary btn-sm" type="submit" formaction="{{ route('children.export.csv') }}">Export CSV</button>
                <button class="btn btn-outline-secondary btn-sm" type="submit" formaction="{{ route('children.export.pdf') }}">Export PDF</button>
            </div>
        </div>
        <div class="row g-3">
            <div class="col-12 col-lg-3">
                <label class="form-label" for="textMessageStatus">Contact text-message status</label>
                <select class="form-select" id="textMessageStatus" name="text_message_status">
                    <option value="all" @selected($textMessageStatus === 'all')>All contacts</option>
                    <option value="opted_out" @selected($textMessageStatus === 'opted_out')>Not receiving text messages</option>
                </select>
                @if ($textMessageStatus === 'opted_out')
                    <div class="d-flex flex-wrap gap-2 mt-2">
                        <a class="btn btn-outline-secondary btn-sm" href="{{ route('children.export.csv', $flagQuery) }}">Download flagged CSV</a>
                        <a class="btn btn-outline-secondary btn-sm" href="{{ route('children.export.pdf', $flagQuery) }}">Print flagged PDF</a>
                    </div>
                @endif
            </div>
            <div class="col-12 col-lg-6">
                <div class="d-flex flex-wrap gap-3">
                    @foreach ($availableColumns as $key => $label)
                        <label class="form-check form-check-inline mb-0">
                            <input class="form-check-input" type="checkbox" name="columns[]" value="{{ $key }}" @checked(in_array($key, $selectedColumns, true))>
                            <span class="form-check-label">{{ $label }}</span>
                        </label>
                    @endforeach
                </div>
            </div>
            <div class="col-12 col-lg-3">
                <label class="form-label">Blank column titles</label>
                <textarea name="blank_columns" class="form-control" rows="3" placeholder="e.g. Marked&#10;Paid&#10;Permission slip">{{ implode("\n", $blankColumns) }}</textarea>
                <div class="field-hint">Use one title per line. Up to 6 blank columns.</div>
            </div>
        </div>
    </form>

    @if ($textMessageStatus === 'opted_out')
        <div class="alert alert-warning d-flex align-items-center gap-2" role="alert">
            <span aria-hidden="true">&#9873;</span>
            <span>Showing {{ $children->count() }} child contact record(s) flagged as not receiving text messages.</span>
        </div>
    @endif

    <div class="section-card">
        <div class="section-header">
            <div>
                <h2 class="section-title">List of children</h2>
                <p class="section-subtitle">Open actions to edit a child profile, print the profile form, or print logs.</p>
            </div>
        </div>

        @if ($children->isEmpty())
            <div class="placeholder-box">
                <p class="mb-2">No children yet.</p>
                <span class="text-muted small">Add a child to start building room rosters.</span>
            </div>
        @else
            <div class="table-responsive">
                <table class="table align-middle">
                    <thead>
                        <tr>
                            @foreach ($selectedColumns as $column)
                                <th>{{ $availableColumns[$column] ?? \Illuminate\Support\Str::headline($column) }}</th>
                            @endforeach
                            @foreach ($blankColumns as $blankColumn)
                                <th>{{ $blankColumn }}</th>
                            @endforeach
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($children as $child)
                            @php
                                $about = $child->about_child_details ?? [];
                                $guardians = $child->parent_guardian_details ?? [];
                                $childInitial = strtoupper(substr($child->name ?? 'C', 0, 1));
                                $childPhoto = $child->photo_path ? asset('public/' . $child->photo_path) : null;
                                $parentTextOptOut = filled($child->parent_phone) && !$child->parent_receives_text_messages;
                                $emergencyTextOptOut = filled($child->emergency_contact_phone) && !$child->emergency_contact_receives_text_messages;
                            @endphp
                            <tr>
                                @foreach ($selectedColumns as $column)
                                    <td>
                                        @switch($column)
                                            @case('child')
                                                <a class="d-flex align-items-center gap-2 text-decoration-none" href="{{ route('children.edit', $child) }}">
                                                    <span class="message-child-avatar" style="border: none">
                                                        @if ($childPhoto)
                                                            <img src="{{ $childPhoto }}" alt="{{ $child->name }}">
                                                        @else
                                                            {{ $childInitial }}
                                                        @endif
                                                    </span>
                                                    <span>
                                                        <span class="fw-semibold d-block">{{ $child->name }}</span>
                                                        @if ($parentTextOptOut || $emergencyTextOptOut)
                                                            <span class="badge bg-warning text-dark">&#9873; Text-message flag</span>
                                                        @endif
                                                        @include('partials.child_medical_alert', ['child' => $child, 'compact' => true])
                                                    </span>
                                                </a>
                                                @break
                                            @case('surname')
                                                {{ data_get($about, 'surname') ?: '—' }}
                                                @break
                                            @case('hebrew_name')
                                                {{ data_get($about, 'hebrew_name') ?: '—' }}
                                                @break
                                            @case('room')
                                                {{ $child->room?->name ?? 'Unassigned' }}
                                                @break
                                            @case('date_of_birth')
                                                {{ $child->date_of_birth?->format('M d, Y') ?? '—' }}
                                                @break
                                            @case('age')
                                                {{ $child->age ?: '—' }}
                                                @break
                                            @case('parent_name')
                                                {{ $child->parent_name ?: '—' }}
                                                @break
                                            @case('parent_email')
                                                {{ $child->parent_email ?: '—' }}
                                                @break
                                            @case('parent_phone')
                                                <span>{{ $child->parent_phone ?: '—' }}</span>
                                                @if ($parentTextOptOut)
                                                    <span class="badge bg-warning text-dark d-block mt-1">Does not receive texts</span>
                                                @endif
                                                @break
                                            @case('parent_text_messages')
                                                <span class="badge {{ $parentTextOptOut ? 'bg-warning text-dark' : 'bg-success' }}">
                                                    {{ filled($child->parent_phone) ? ($parentTextOptOut ? 'No - flagged' : 'Yes') : 'No phone' }}
                                                </span>
                                                @break
                                            @case('mother_name')
                                                {{ data_get($guardians, 'mother_name') ?: '—' }}
                                                @break
                                            @case('mother_ni_number')
                                                {{ data_get($guardians, 'mother_ni_number') ?: '—' }}
                                                @break
                                            @case('mother_mobile')
                                                {{ data_get($guardians, 'mother_mobile') ?: '—' }}
                                                @break
                                            @case('father_name')
                                                {{ data_get($guardians, 'father_name') ?: '—' }}
                                                @break
                                            @case('father_ni_number')
                                                {{ data_get($guardians, 'father_ni_number') ?: '—' }}
                                                @break
                                            @case('father_mobile')
                                                {{ data_get($guardians, 'father_mobile') ?: '—' }}
                                                @break
                                            @case('guardian_name')
                                                {{ data_get($guardians, 'guardian_name') ?: '—' }}
                                                @break
                                            @case('guardian_mobile')
                                                {{ data_get($guardians, 'guardian_mobile') ?: '—' }}
                                                @break
                                            @case('emergency_contact_name')
                                                {{ $child->emergency_contact_name ?: '—' }}
                                                @break
                                            @case('emergency_contact_phone')
                                                <span>{{ $child->emergency_contact_phone ?: '—' }}</span>
                                                @if ($emergencyTextOptOut)
                                                    <span class="badge bg-warning text-dark d-block mt-1">Does not receive texts</span>
                                                @endif
                                                @break
                                            @case('emergency_text_messages')
                                                <span class="badge {{ $emergencyTextOptOut ? 'bg-warning text-dark' : 'bg-success' }}">
                                                    {{ filled($child->emergency_contact_phone) ? ($emergencyTextOptOut ? 'No - flagged' : 'Yes') : 'No phone' }}
                                                </span>
                                                @break
                                            @default
                                                —
                                        @endswitch
                                    </td>
                                @endforeach
                                @foreach ($blankColumns as $blankColumn)
                                    <td class="text-muted"> </td>
                                @endforeach
                                <td class="text-end">
                                    <div class="dropdown">
                                        <button class="action-menu-btn" type="button" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Actions">
                                            <span class="action-dots" aria-hidden="true">⋯</span>
                                        </button>
                                        <ul class="dropdown-menu dropdown-menu-end">
                                            <li>
                                                <a class="dropdown-item" href="{{ route('children.edit', $child) }}">Edit child</a>
                                            </li>
                                            <li>
                                                <a class="dropdown-item" href="{{ route('children.profile.download', $child) }}">Print profile form</a>
                                            </li>
                                            <li>
                                                <a class="dropdown-item" href="{{ route('children.logs.today.download', $child) }}">Print logs</a>
                                            </li>
                                            <li>
                                                <form method="POST" action="{{ route('children.destroy', $child) }}" onsubmit="return confirm('Remove this child?');">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="dropdown-item text-danger">Delete</button>
                                                </form>
                                            </li>
                                        </ul>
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
