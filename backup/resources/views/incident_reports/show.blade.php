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
@endphp

<div class="section-card">
    <div class="section-header">
        <div>
            <h2 class="section-title">Incident Report</h2>
            <p class="section-subtitle">{{ $incident->room?->name ?? 'All rooms' }}</p>
        </div>
    </div>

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
                    <a class="message-attachment-link" href="{{ asset('public/' . $path) }}" data-lightbox="incident-attachments">
                        <img src="{{ asset('public/' . $path) }}" alt="Incident attachment">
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

