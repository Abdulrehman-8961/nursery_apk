@extends('layouts.app')

@section('page_heading', 'Mood Details')

@section('content')
@php
    $childNames = $mood->children->pluck('name')->implode(', ');
    $time = $mood->recorded_at ?? $mood->created_at;
    $durationMinutes = (int) ($mood->duration_minutes ?? 0);
    $durationHours = intdiv($durationMinutes, 60);
    $durationRemainder = $durationMinutes % 60;
    $durationLabel = $durationMinutes > 0
        ? trim(($durationHours ? $durationHours . 'h ' : '') . ($durationRemainder ? $durationRemainder . 'm' : ''))
        : '0m';
@endphp

<div class="section-card">
    <div class="section-header">
        <div>
            <h2 class="section-title">Mood</h2>
            <p class="section-subtitle">{{ $mood->room?->name ?? 'All rooms' }}</p>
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
        <strong>Mood:</strong>
        {{ $mood->mood_type ? ucfirst($mood->mood_type) : 'N/A' }}
    </div>

    <div class="mb-3">
        <strong>Reaction:</strong>
        {{ $mood->reaction ? ucfirst($mood->reaction) : 'N/A' }}
    </div>

    <div class="mb-3">
        <strong>Note:</strong>
        <div class="mt-2">{{ str_replace('<name>',$childNames, $mood->note) ?: 'No note' }}</div>
    </div>

    <div class="mb-4">
        <strong>Extra Notes:</strong>
        <div class="message-body">
            {{ $mood->extra_note ?: 'No notes.' }}
        </div>
    </div>

    @if (!empty($mood->image_paths))
        <div class="mb-4">
            <strong>Attachments</strong>
            <div class="message-attachment-grid mt-2">
                @foreach ($mood->image_paths as $path)
                    <a class="message-attachment-link" href="{{ \App\Support\Uploads::url($path) }}" data-lightbox="mood-attachments">
                        <img src="{{ \App\Support\Uploads::url($path) }}" alt="Mood attachment">
                    </a>
                @endforeach
            </div>
        </div>
    @endif

    <div class="message-card-footer">
        <span>Posted by {{ $mood->user?->name ?? 'Unknown' }}</span>
        <span>{{ optional($time)->format('l, d F, Y g:i A') }}</span>
    </div>
</div>
@endsection
