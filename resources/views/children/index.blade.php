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
    {{-- Section 6: the list comes first; columns and export sit behind the "Export" button. --}}
    @php
        $exportPanelOpen = request()->hasAny(['columns', 'blank_columns']) || $textMessageStatus === 'opted_out';
    @endphp
    <form method="GET" action="{{ route('children.index') }}" class="section-card mb-3 collapse {{ $exportPanelOpen ? 'show' : '' }}" id="childrenExportPanel">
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
                <p class="section-subtitle">Open actions to edit a child profile, open the daily log, print the profile form, or print logs.</p>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <button class="btn btn-outline-secondary btn-sm" type="button" data-bs-toggle="collapse" data-bs-target="#childrenExportPanel"
                    aria-controls="childrenExportPanel" aria-expanded="{{ $exportPanelOpen ? 'true' : 'false' }}">
                    <i class="fa-solid fa-file-export me-1"></i>Export
                </button>
                <a class="btn btn-primary btn-sm" href="{{ route('reports.child-logs.index') }}"><i class="fa-solid fa-book-open me-1"></i>Daily Log</a>
                {{-- Parent login (section 8): conversations with parents. --}}
                @php
                    $parentUnread = \App\Http\Controllers\ParentAccessController::unreadCount();
                    $registrationNursery = auth()->user()?->nursery ?? auth()->user()?->ownedNursery;
                    $pendingRegistrations = $registrationNursery ? \App\Services\ChildRegistrations::pendingCount($registrationNursery) : 0;
                @endphp
                {{-- New child registrations: the link for new families and the ones waiting for approval. --}}
                <a class="btn btn-outline-primary btn-sm" href="{{ route('child-registrations.index') }}">
                    <i class="fa-solid fa-clipboard-user me-1" aria-hidden="true"></i>{{ __('New child registrations') }}@if ($pendingRegistrations > 0) <span class="badge bg-warning text-dark">{{ $pendingRegistrations }}</span>@endif
                </a>
                <a class="btn btn-outline-primary btn-sm" href="{{ route('parent-messages.index') }}">
                    <i class="fa-regular fa-comments me-1" aria-hidden="true"></i>{{ __('Parent messages') }}@if ($parentUnread > 0) <span class="badge bg-danger">{{ $parentUnread }}</span>@endif
                </a>
                {{-- Section 8: enquiries, waiting list and occupancy forecast. --}}
                <a class="btn btn-outline-primary btn-sm" href="{{ route('enquiries.index') }}">
                    <i class="fa-solid fa-user-plus me-1" aria-hidden="true"></i>{{ __('Enquiries & waiting list') }}
                </a>
                <a class="btn btn-outline-warning btn-sm" href="{{ route('children.no-text-contacts') }}">
                    <i class="fa-solid fa-triangle-exclamation me-1"></i>Contacts not receiving texts ({{ $noTextContactsCount }})
                </a>
            </div>
        </div>

        @if ($children->isEmpty())
            <div class="placeholder-box">
                <p class="mb-2">No children yet.</p>
                <span class="text-muted small">Add a child to start building room rosters.</span>
            </div>
        @else
            {{-- Phones (under 768px): only name, room and age, plus the actions menu (client fix list, point 5). --}}
            @php $phoneColumns = ['child', 'room', 'age']; @endphp
            <div class="table-responsive">
                <table class="table align-middle">
                    <thead>
                        <tr>
                            @foreach ($selectedColumns as $column)
                                <th class="{{ in_array($column, $phoneColumns, true) ? '' : 'd-none d-md-table-cell' }}">{{ $availableColumns[$column] ?? \Illuminate\Support\Str::headline($column) }}</th>
                            @endforeach
                            @foreach ($blankColumns as $blankColumn)
                                <th class="d-none d-md-table-cell">{{ $blankColumn }}</th>
                            @endforeach
                            @unless (in_array('age', $selectedColumns, true))
                                <th class="d-md-none">{{ __('Age') }}</th>
                            @endunless
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($children as $child)
                            @php
                                $about = $child->about_child_details ?? [];
                                $guardians = $child->parent_guardian_details ?? [];
                                $childInitial = $child->initials;
                                $childPhoto = $child->photoUrl();
                                $parentTextOptOut = filled($child->parent_phone) && !$child->parent_receives_text_messages;
                                $emergencyTextOptOut = filled($child->emergency_contact_phone) && !$child->emergency_contact_receives_text_messages;
                            @endphp
                            <tr>
                                @foreach ($selectedColumns as $column)
                                    <td class="{{ in_array($column, $phoneColumns, true) ? '' : 'd-none d-md-table-cell' }}">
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
                                                {{ $child->date_of_birth?->format('d/m/Y') ?? '—' }}
                                                @break
                                            @case('age')
                                                @php $listAge = \App\Support\ChildAge::label($child); @endphp
                                                @if ($listAge)
                                                    {{ $listAge }}
                                                @else
                                                    <a href="{{ route('children.edit', $child) }}" class="text-warning-emphasis">{{ __(\App\Support\ChildAge::MISSING) }}</a>
                                                @endif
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
                                                    <span class="badge bg-warning text-dark d-block mt-1"><i class="fa-solid fa-triangle-exclamation me-1"></i>Does not receive texts</span>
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
                                                @include('children.partials.list_guardian_phone', ['who' => 'mother'])
                                                @break
                                            @case('father_name')
                                                {{ data_get($guardians, 'father_name') ?: '—' }}
                                                @break
                                            @case('father_ni_number')
                                                {{ data_get($guardians, 'father_ni_number') ?: '—' }}
                                                @break
                                            @case('father_mobile')
                                                @include('children.partials.list_guardian_phone', ['who' => 'father'])
                                                @break
                                            @case('guardian_name')
                                                {{ data_get($guardians, 'guardian_name') ?: '—' }}
                                                @break
                                            @case('guardian_mobile')
                                                @include('children.partials.list_guardian_phone', ['who' => 'guardian'])
                                                @break
                                            @case('emergency_contact_name')
                                                {{ $child->emergency_contact_name ?: '—' }}
                                                @break
                                            @case('emergency_contact_phone')
                                                <span>{{ $child->emergency_contact_phone ?: '—' }}</span>
                                                @if ($emergencyTextOptOut)
                                                    <span class="badge bg-warning text-dark d-block mt-1"><i class="fa-solid fa-triangle-exclamation me-1"></i>Does not receive texts</span>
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
                                    <td class="text-muted d-none d-md-table-cell"> </td>
                                @endforeach
                                @unless (in_array('age', $selectedColumns, true))
                                    <td class="d-md-none">
                                        @php $phoneAge = \App\Support\ChildAge::label($child); @endphp
                                        @if ($phoneAge)
                                            {{ $phoneAge }}
                                        @else
                                            <a href="{{ route('children.edit', $child) }}" class="text-warning-emphasis">{{ __(\App\Support\ChildAge::MISSING) }}</a>
                                        @endif
                                    </td>
                                @endunless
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
                                                <a class="dropdown-item" href="{{ route('reports.child-logs.index', ['child_id' => $child->id]) }}">Daily log</a>
                                            </li>
                                            <li>
                                                <a class="dropdown-item" href="{{ route('children.about.download', $child) }}">Print About the child</a>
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
