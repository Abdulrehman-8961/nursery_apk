@extends('layouts.app')

@section('page_heading', 'Pumping Details')

@section('content')
@php
    $childNames = $pumping->children->pluck('name')->implode(', ');
    $time = $pumping->recorded_at ?? $pumping->created_at;
    $durationMinutes = (int) ($pumping->duration_minutes ?? 0);
    $durationHours = intdiv($durationMinutes, 60);
    $durationRemainder = $durationMinutes % 60;
    $durationLabel = $durationMinutes > 0
        ? trim(($durationHours ? $durationHours . 'h ' : '') . ($durationRemainder ? $durationRemainder . 'm' : ''))
        : '0m';
@endphp

<div class="section-card">
    <div class="section-header">
        <div>
            <h2 class="section-title">Pumping</h2>
            <p class="section-subtitle">{{ $pumping->room?->name ?? 'All rooms' }}</p>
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
                <strong>Bottle label:</strong>
                {{ $pumping->bottle_label ?: 'N/A' }}
            </div>

            <div class="mb-3">
                <strong>Volume:</strong>
                @if ($pumping->volume !== null)
                    {{ (float) $pumping->volume }} {{ $pumping->unit ?: 'oz' }}
                @else
                    N/A
                @endif
            </div>

            <div class="mb-3">
                <strong>Side:</strong>
                {{ $pumping->side ? ucfirst($pumping->side) : 'N/A' }}
            </div>
        </div>

        <div class="col-12 col-lg-6">
            <div class="mb-3">
                <strong>Note:</strong>
                <div class="mt-2">{{ $pumping->note ?: 'No note' }}</div>
            </div>

            <div class="mb-4">
                <strong>Extra Notes:</strong>
                <div class="message-body">
                    {{ $pumping->extra_note ?: 'No notes.' }}
                </div>
            </div>

            @if (!empty($pumping->image_paths))
                <div class="mb-4">
                    <strong>Attachments</strong>
                    <div class="message-attachment-grid mt-2">
                        @foreach ($pumping->image_paths as $path)
                            <a class="message-attachment-link" href="{{ \App\Support\Uploads::url($path) }}" data-lightbox="pumping-attachments">
                                <img src="{{ \App\Support\Uploads::url($path) }}" alt="Pumping attachment">
                            </a>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>
    </div>

    <div class="message-card-footer">
        <span>Posted by {{ $pumping->user?->name ?? 'Unknown' }}</span>
        <span>{{ optional($time)->format('l, d F, Y g:i A') }}</span>
    </div>
</div>
@endsection

