@extends('layouts.app')

@section('page_heading', 'Nursing Details')

@section('content')
@php
    $childNames = $nursing->children->pluck('name')->implode(', ');
    $time = $nursing->recorded_at ?? $nursing->created_at;
    $durationMinutes = (int) ($nursing->duration_minutes ?? 0);
    $durationHours = intdiv($durationMinutes, 60);
    $durationRemainder = $durationMinutes % 60;
    $durationLabel = $durationMinutes > 0
        ? trim(($durationHours ? $durationHours . 'h ' : '') . ($durationRemainder ? $durationRemainder . 'm' : ''))
        : '0m';
@endphp

<div class="section-card">
    <div class="section-header">
        <div>
            <h2 class="section-title">Nursing</h2>
            <p class="section-subtitle">{{ $nursing->room?->name ?? 'All rooms' }}</p>
        </div>
    </div>

    <div class="row g-3">
        <div class="col-12 col-lg-6">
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
                <strong>Left:</strong>
                {{ $nursing->left_minutes !== null ? ((int) $nursing->left_minutes . 'm') : 'N/A' }}
            </div>

            <div class="mb-3">
                <strong>Right:</strong>
                {{ $nursing->right_minutes !== null ? ((int) $nursing->right_minutes . 'm') : 'N/A' }}
            </div>

            <div class="mb-3">
                <strong>Last side:</strong>
                {{ $nursing->last_side ? ucfirst($nursing->last_side) : 'N/A' }}
            </div>

            <div class="mb-3">
                <strong>Reaction:</strong>
                {{ $nursing->reaction ? ucfirst($nursing->reaction) : 'N/A' }}
            </div>
        </div>

        <div class="col-12 col-lg-6">
            <div class="mb-3">
                <strong>Note:</strong>
                <div class="mt-2">{{ $nursing->note ?: 'No note' }}</div>
            </div>

            <div class="mb-4">
                <strong>Extra Notes:</strong>
                <div class="message-body">
                    {{ $nursing->extra_note ?: 'No notes.' }}
                </div>
            </div>

            @if (!empty($nursing->image_paths))
                <div class="mb-4">
                    <strong>Attachments</strong>
                    <div class="message-attachment-grid mt-2">
                        @foreach ($nursing->image_paths as $path)
                            <a class="message-attachment-link" href="{{ \App\Support\Uploads::url($path) }}" data-lightbox="nursing-attachments">
                                <img src="{{ \App\Support\Uploads::url($path) }}" alt="Nursing attachment">
                            </a>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>
    </div>

    <div class="message-card-footer">
        <span>Posted by {{ $nursing->user?->name ?? 'Unknown' }}</span>
        <span>{{ optional($time)->format('l, d F, Y g:i A') }}</span>
    </div>
</div>
@endsection

