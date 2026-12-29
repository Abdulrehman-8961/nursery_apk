@extends('layouts.app')

@section('page_heading', 'Bath Details')

@section('content')
@php
    $childNames = $bath->children->pluck('name')->implode(', ');
    $time = $bath->recorded_at ?? $bath->created_at;
    $durationMinutes = (int) ($bath->duration_minutes ?? 0);
    $durationHours = intdiv($durationMinutes, 60);
    $durationRemainder = $durationMinutes % 60;
    $durationLabel = $durationMinutes > 0
        ? trim(($durationHours ? $durationHours . 'h ' : '') . ($durationRemainder ? $durationRemainder . 'm' : ''))
        : '0m';
    $items = collect($bath->bath_items ?? []);
    $labelMap = [
        'hair_wash' => 'Hair wash',
        'cut_nails' => 'Cut nails',
        'ear_cleaning' => 'Ear cleaning',
        'tooth_brushing' => 'Tooth brushing',
    ];
    $itemsLabel = $items->map(fn ($k) => $labelMap[$k] ?? $k)->implode(', ');
@endphp

<div class="section-card">
    <div class="section-header">
        <div>
            <h2 class="section-title">Bath</h2>
            <p class="section-subtitle">{{ $bath->room?->name ?? 'All rooms' }}</p>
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
                <strong>Items:</strong>
                {{ $itemsLabel ?: 'N/A' }}
            </div>

            <div class="mb-3">
                <strong>Reaction:</strong>
                {{ $bath->reaction ? ucfirst($bath->reaction) : 'N/A' }}
            </div>
        </div>

        <div class="col-12 col-lg-6">
            <div class="mb-3">
                <strong>Note:</strong>
                <div class="mt-2">{{ str_replace('<name>',$childNames, $bath->note) ?: 'No note' }}</div>
            </div>

            <div class="mb-4">
                <strong>Extra Notes:</strong>
                <div class="message-body">
                    {{ $bath->extra_note ?: 'No notes.' }}
                </div>
            </div>

            @if (!empty($bath->image_paths))
                <div class="mb-4">
                    <strong>Attachments</strong>
                    <div class="message-attachment-grid mt-2">
                        @foreach ($bath->image_paths as $path)
                            <a class="message-attachment-link" href="{{ \App\Support\Uploads::url($path) }}" data-lightbox="bath-attachments">
                                <img src="{{ \App\Support\Uploads::url($path) }}" alt="Bath attachment">
                            </a>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>
    </div>

    <div class="message-card-footer">
        <span>Posted by {{ $bath->user?->name ?? 'Unknown' }}</span>
        <span>{{ optional($time)->format('l, d F, Y g:i A') }}</span>
    </div>
</div>
@endsection

