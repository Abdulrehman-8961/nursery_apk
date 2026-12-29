@extends('layouts.app')

@section('page_heading', 'Cup Details')

@section('content')
@php
    $childNames = $cup->children->pluck('name')->implode(', ');
    $durationMinutes = (int) ($cup->duration_minutes ?? 0);
    $durationHours = intdiv($durationMinutes, 60);
    $durationRemainder = $durationMinutes % 60;
    $durationLabel = '';
    if ($durationMinutes > 0) {
        $durationLabel = trim(($durationHours ? $durationHours . 'h ' : '') . ($durationRemainder ? $durationRemainder . 'm' : ''));
    }
@endphp

<div class="section-card">
    <div class="section-header">
        <div>
            <h2 class="section-title">{{ $cup->room?->name ?? 'All rooms' }}</h2>
        </div>
    </div>
    <div class="mb-3">
        <strong>Children:</strong>
        {{ $childNames ?: 'None' }}
    </div>
    <div class="mb-3">
        <strong>Entry:</strong>
        {{ $cup->note ?: ($childNames ? $childNames . ' cup' : 'Cup') }}
    </div>
    <div class="mb-3">
        <strong>Type:</strong>
        {{ $cup->cup_type ?: 'N/A' }}
    </div>
    <div class="mb-3">
        <strong>Quantity:</strong>
        {{ $cup->quantity ?: 'N/A' }} {{ $cup->unit ?: '' }}
    </div>
    <div class="mb-3">
        <strong>Reaction:</strong>
        {{ $cup->reaction ?: 'N/A' }}
    </div>
    <div class="mb-4">
        <strong>Extra Notes:</strong>
        <div class="message-body">
            {{ $cup->extra_note ?: 'No notes.' }}
        </div>
    </div>

    @if (!empty($cup->image_paths))
        <div class="mb-4">
            <strong>Attachments</strong>
            <div class="message-attachment-grid mt-2">
                @foreach ($cup->image_paths as $path)
                    <a class="message-attachment-link" href="{{ \App\Support\Uploads::url($path) }}" data-lightbox="cup-attachments">
                        <img src="{{ \App\Support\Uploads::url($path) }}" alt="Cup attachment">
                    </a>
                @endforeach
            </div>
        </div>
    @endif

    <div class="message-card-footer">
        <span>Posted by {{ $cup->user?->name ?? 'Unknown' }}</span>
        <span>
            {{ optional($cup->start_time ?? $cup->created_at)->format('l, d F, Y g:i A') }}
            @if ($durationLabel)
                ({{ $durationLabel }})
            @endif
        </span>
    </div>
</div>
@endsection
