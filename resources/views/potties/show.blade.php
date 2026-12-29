@extends('layouts.app')

@section('page_heading', 'Potty Details')

@section('content')
@php
    $childNames = $potty->children->pluck('name')->implode(', ');
    $durationMinutes = (int) ($potty->duration_minutes ?? 0);
    $durationHours = intdiv($durationMinutes, 60);
    $durationRemainder = $durationMinutes % 60;
    $durationLabel = '';
    if ($durationMinutes > 0) {
        $durationLabel = trim(($durationHours ? $durationHours . 'h ' : '') . ($durationRemainder ? $durationRemainder . 'm' : ''));
    }
    $tags = [];
    if ($potty->poo) {
        $tags[] = 'Poo';
    }
    if ($potty->pee) {
        $tags[] = 'Pee';
    }
    if ($potty->empty) {
        $tags[] = 'Empty';
    }
    if ($potty->accident) {
        $tags[] = 'Accident';
    }
@endphp

<div class="section-card">
    <div class="section-header">
        <div>
            <h2 class="section-title">{{ $potty->room?->name ?? 'All rooms' }}</h2>
        </div>
    </div>
    <div class="mb-3">
        <strong>Children:</strong>
        {{ $childNames ?: 'None' }}
    </div>
    <div class="mb-3">
        <strong>Details:</strong>
        {{ $tags ? implode(', ', $tags) : 'N/A' }}
    </div>
    <div class="mb-4">
        <strong>Extra Notes:</strong>
        <div class="message-body">
            {{ $potty->extra_note ?: 'No notes.' }}
        </div>
    </div>

    @if (!empty($potty->image_paths))
        <div class="mb-4">
            <strong>Attachments</strong>
            <div class="message-attachment-grid mt-2">
                @foreach ($potty->image_paths as $path)
                    <a class="message-attachment-link" href="{{ \App\Support\Uploads::url($path) }}" data-lightbox="potty-attachments">
                        <img src="{{ \App\Support\Uploads::url($path) }}" alt="Potty attachment">
                    </a>
                @endforeach
            </div>
        </div>
    @endif

    <div class="message-card-footer">
        <span>Posted by {{ $potty->user?->name ?? 'Unknown' }}</span>
        <span>
            {{ optional($potty->start_time ?? $potty->created_at)->format('l, d F, Y g:i A') }}
            @if ($durationLabel)
                ({{ $durationLabel }})
            @endif
        </span>
    </div>
</div>
@endsection
