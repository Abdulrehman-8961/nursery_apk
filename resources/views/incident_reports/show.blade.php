@extends('layouts.app')

@section('page_heading', 'Incident Report Details')

@section('content')
@php
    $childNames = $incident->children->pluck('name')->implode(', ');
    $time = $incident->recorded_at ?? $incident->created_at;
    $durationMinutes = (int) ($incident->duration_minutes ?? 0);
    $durationHours = intdiv($durationMinutes, 60);
    $durationRemainder = $durationMinutes % 60;
    $durationLabel = $durationMinutes > 0
        ? trim(($durationHours ? $durationHours . 'h ' : '') . ($durationRemainder ? $durationRemainder . 'm' : ''))
        : '0m';
    $isClosed = ($incident->status ?? 'open') === 'closed';
@endphp

<div class="section-card">
    <div class="section-header">
        <div>
            <h2 class="section-title">Incident Report</h2>
            <p class="section-subtitle">{{ $incident->room?->name ?? 'All rooms' }}</p>
        </div>
        <div class="d-flex align-items-center gap-2">
            <span class="badge {{ $isClosed ? 'bg-success' : 'bg-warning text-dark' }}">
                {{ $isClosed ? 'Closed' : 'Open' }}
            </span>
            <a class="btn btn-outline-secondary btn-sm" href="{{ route('home.alerts', ['date' => optional($time)->toDateString()]) }}">Back to alerts</a>
        </div>
    </div>

    @if (session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif

    @if (!$isClosed)
        <form method="POST" action="{{ route('incident-reports.close', $incident) }}" class="mb-4"
            onsubmit="return confirm('Are you sure you want to close this incident case?');">
            @csrf
            <button type="submit" class="btn btn-success">Close case</button>
        </form>
    @else
        <div class="alert alert-success mb-4">
            Closed {{ optional($incident->closed_at)->format('d/m/Y g:i A') }}
            @if ($incident->closedBy)
                by {{ $incident->closedBy->name }}
            @endif
        </div>
    @endif

    <div class="mb-3">
        <strong>Children:</strong>
        {{ $childNames ?: 'None' }}
    </div>

    <div class="mb-3">
        <strong>When:</strong>
        {{ optional($time)->format('l, d F, Y g:i A') }}
    </div>

    <div class="mb-3">
        <strong>Duration:</strong>
        {{ $durationLabel }}
    </div>

    <div class="mb-3">
        <strong>Title:</strong>
        {{ $incident->title ?: 'N/A' }}
    </div>

    @if($incident->place_occurred || $incident->injury_description)
        <div class="mb-3"><strong>Record type:</strong> {{ str($incident->record_type)->replace('_', ' ')->title() }}</div>
        <div class="mb-3"><strong>Place:</strong> {{ $incident->place_occurred ?: 'N/A' }}</div>
        <div class="mb-3"><strong>How it occurred:</strong><div class="message-body">{{ $incident->how_occurred ?: 'N/A' }}</div></div>
        <div class="mb-3"><strong>Injury:</strong><div class="message-body">{{ $incident->injury_description ?: 'N/A' }}</div></div>
        <div class="mb-3"><strong>Actions taken:</strong><div class="message-body">{{ $incident->form_actions_taken ?: 'N/A' }}</div></div>
        <a class="btn btn-outline-primary mb-4" href="{{ route('compliance.incidents.download', $incident) }}">Download completed form</a>
    @endif

    <div class="mb-4">
        <strong>Notes:</strong>
        <div class="message-body">
            {{ $incident->notes ?: 'No notes.' }}
        </div>
    </div>

    <div class="mb-3">
        <strong>Only visible to staff (private):</strong>
        {{ $incident->staff_only ? 'Yes' : 'No' }}
    </div>

    <div class="mb-4">
        <strong>Notes (private):</strong>
        <div class="message-body">
            {{ $incident->private_notes ?: 'None' }}
        </div>
    </div>

    @if (!empty($incident->image_paths))
        <div class="mb-4">
            <strong>Attachments</strong>
            <div class="message-attachment-grid mt-2">
                @foreach ($incident->image_paths as $path)
                    <a class="message-attachment-link" href="{{ \App\Support\Uploads::url($path) }}" data-lightbox="incident-attachments">
                        <img src="{{ \App\Support\Uploads::url($path) }}" alt="Incident attachment">
                    </a>
                @endforeach
            </div>
        </div>
    @endif

    <div class="message-card-footer">
        <span>Posted by {{ $incident->user?->name ?? 'Unknown' }}</span>
        <span>{{ optional($time)->format('l, d F, Y g:i A') }}</span>
    </div>
</div>
@endsection
