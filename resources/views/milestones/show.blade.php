@extends('layouts.app')

@section('page_heading', 'Milestone Details')

@section('content')
@php
    $childNames = $milestone->children->pluck('name')->implode(', ');
    $time = $milestone->recorded_at ?? $milestone->created_at;
    $durationMinutes = (int) ($milestone->duration_minutes ?? 0);
    $durationHours = intdiv($durationMinutes, 60);
    $durationRemainder = $durationMinutes % 60;
    $durationLabel = $durationMinutes > 0
        ? trim(($durationHours ? $durationHours . 'h ' : '') . ($durationRemainder ? $durationRemainder . 'm' : ''))
        : '0m';
@endphp

<div class="section-card">
    <div class="section-header">
        <div>
            <h2 class="section-title">Milestone</h2>
            <p class="section-subtitle">{{ $milestone->room?->name ?? 'All rooms' }}</p>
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
        <strong>Milestone:</strong>
        {{ $milestone->milestone_type ? ucwords(str_replace('_', ' ', $milestone->milestone_type)) : 'N/A' }}
    </div>

    <div class="mb-3">
        <strong>Note:</strong>
        <div class="mt-2">{{ $milestone->note ?: 'No note' }}</div>
    </div>

    <div class="mb-4">
        <strong>Extra Notes:</strong>
        <div class="message-body">
            {{ $milestone->extra_note ?: 'No notes.' }}
        </div>
    </div>

    <div class="mb-3">
        <strong>Add to portfolio:</strong>
        {{ $milestone->add_to_portfolio ? 'Yes' : 'No' }}
    </div>

    @if (!empty($milestone->image_paths))
        <div class="mb-4">
            <strong>Attachments</strong>
            <div class="message-attachment-grid mt-2">
                @foreach ($milestone->image_paths as $path)
                    <a class="message-attachment-link" href="{{ \App\Support\Uploads::url($path) }}" data-lightbox="milestone-attachments">
                        <img src="{{ \App\Support\Uploads::url($path) }}" alt="Milestone attachment">
                    </a>
                @endforeach
            </div>
        </div>
    @endif

    <div class="message-card-footer">
        <span>Posted by {{ $milestone->user?->name ?? 'Unknown' }}</span>
        <span>{{ optional($time)->format('l, d F, Y g:i A') }}</span>
    </div>
</div>
@endsection

