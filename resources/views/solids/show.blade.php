@extends('layouts.app')

@section('page_heading', 'Solid Details')

@section('content')
@php
    $childNames = $solid->children->pluck('name')->implode(', ');
    $durationMinutes = (int) ($solid->duration_minutes ?? 0);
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
            <h2 class="section-title">{{ $solid->room?->name ?? 'All rooms' }}</h2>
        </div>
    </div>
    <div class="mb-3">
        <strong>Children:</strong>
        {{ $childNames ?: 'None' }}
    </div>
    <div class="mb-3">
        <strong>Entry:</strong>
        {{ $solid->note ?: ($childNames ? $childNames . ' ate solid' : 'Solid entry') }}
    </div>
    <div class="mb-3">
        <strong>Type:</strong>
        {{ $solid->solid_type ?: 'N/A' }}
    </div>
    <div class="mb-3">
        <strong>Food / menu item:</strong>
        {{ $solid->food_item ?: 'N/A' }}
    </div>
    <div class="mb-3">
        <strong>Quantity:</strong>
        {{ $solid->quantity_amount ?: 'N/A' }} {{ $solid->quantity_unit ?: '' }}
    </div>
    <div class="mb-3">
        <strong>Menu Type:</strong>
        {{ $solid->menu_type ?: 'N/A' }}
    </div>
    <div class="mb-3">
        <strong>Reaction:</strong>
        {{ $solid->reaction ?: 'N/A' }}
    </div>
    <div class="mb-4">
        <strong>Extra Notes:</strong>
        <div class="message-body">
            {{ $solid->extra_note ?: 'No notes.' }}
        </div>
    </div>

    @if (!empty($solid->image_paths))
        <div class="mb-4">
            <strong>Attachments</strong>
            <div class="message-attachment-grid mt-2">
                @foreach ($solid->image_paths as $path)
                    <a class="message-attachment-link" href="{{ \App\Support\Uploads::url($path) }}" data-lightbox="solid-attachments">
                        <img src="{{ \App\Support\Uploads::url($path) }}" alt="Solid attachment">
                    </a>
                @endforeach
            </div>
        </div>
    @endif

    <div class="message-card-footer">
        <span>Posted by {{ $solid->user?->name ?? 'Unknown' }}</span>
        <span>
            {{ optional($solid->start_time ?? $solid->created_at)->format('l, d F, Y g:i A') }}
            @if ($durationLabel)
                ({{ $durationLabel }})
            @endif
        </span>
    </div>
</div>
@endsection
