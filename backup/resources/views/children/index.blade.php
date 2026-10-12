@extends('layouts.app')

@section('page_heading', 'Children')

@section('content')
<div class="container py-4">
    <div class="page-hero">
        <div>
            <span class="hero-tag">Children</span>
            <h1 class="display-6 fw-bold mb-2">Child profiles</h1>
            <p class="text-muted mb-0">Manage children enrolled in {{ $nursery->name }}.</p>
        </div>
        <div class="d-flex gap-2">
            <a class="btn btn-primary btn-lg" href="{{ route('children.create') }}">Add child</a>
        </div>
    </div>

    @if (session('status'))
        <div class="alert alert-success">{{ session('status') }}</div>
    @endif
    <div class="row">
        <div class="col-12">
            <div class="text-right mb-3" style="text-align: right"><a href="{{ route('children.create') }}" class="btn btn-primary"  data-bs-target="#inviteStaffModal">Add Child</a></div>
        </div>
    </div>
    <div class="section-card">
        <div class="section-header">
            <div>
                <h2 class="section-title">Enrolled children</h2>
                <p class="section-subtitle">View child details and room assignments.</p>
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
                            <th style="width:5px"></th>
                            <th>Child</th>
                            <th>Room</th>
                            <th>Date of birth</th>
                            <th>Parent</th>
                            <th>Contact</th>
                            <th>Emergency</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($children as $child)
                            <tr>
                                <td>
                                    @php
                                    $childInitial = strtoupper(substr($child->name ?? 'C', 0, 1));
                                    $childPhoto = $child->photo_path ? asset('public/' . $child->photo_path) : null;
                                @endphp
                                <label class="message-child">
                                    <span class="message-child-avatar" style="border: none">
                                        @if ($childPhoto)
                                            <img src="{{ $childPhoto }}" alt="{{ $child->name }}">
                                        @else
                                            {{ $childInitial }}
                                        @endif
                                    </span>
                                </label>
                                </td>
                                <td>{{ $child->name }}</td>
                                <td>{{ $child->room?->name ?? 'Unassigned' }}</td>
                                <td>{{ $child->date_of_birth?->format('M d, Y') ?? '—' }}</td>
                                <td>{{ $child->parent_name ?? '—' }}</td>
                                <td>
                                    <div>{{ $child->parent_email ?? '—' }}</div>
                                    <div class="text-muted small">{{ $child->parent_phone ?? '' }}</div>
                                </td>
                                <td>
                                    <div>{{ $child->emergency_contact_name ?? '—' }}</div>
                                    <div class="text-muted small">{{ $child->emergency_contact_phone ?? '' }}</div>
                                </td>
                                <td class="text-end">
                                    <div class="dropdown">
                                        <button class="action-menu-btn" type="button" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Actions">
                                            <span class="action-dots" aria-hidden="true">⋯</span>
                                        </button>
                                        <ul class="dropdown-menu dropdown-menu-end">
                                            <li>
                                                <a class="dropdown-item" href="{{ route('children.edit', $child) }}">Edit</a>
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
