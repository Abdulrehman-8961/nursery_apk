@extends('layouts.app')

@section('page_heading', 'Observation Details')

@section('content')
@php
    $childNames = $observation->children->pluck('name')->implode(', ');
    $time = $observation->recorded_at ?? $observation->created_at;
    $topics = collect($observation->topics ?? [])->filter()->values();
@endphp

<div class="section-card">
    <div class="section-header">
        <div>
            <h2 class="section-title">Observation</h2>
            <p class="section-subtitle">{{ $observation->room?->name ?? 'All rooms' }}</p>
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
        <strong>Description:</strong>
        <div class="mt-2">{{ $observation->description ?: 'N/A' }}</div>
    </div>

    <div class="mb-3">
        <strong>Add to portfolio:</strong>
        <div class="mt-2">{{ $observation->add_to_portfolio ? 'Yes' : 'No' }}</div>
    </div>

    <div class="mb-3">
        <strong>Topics:</strong>
        <div class="mt-2">{{ $topics->isNotEmpty() ? $topics->implode(', ') : 'None selected' }}</div>
    </div>

    <div class="mb-3">
        <strong>Notes:</strong>
        <div class="message-body">{{ $observation->notes ?: 'No notes.' }}</div>
    </div>

    <div class="mb-3">
        <strong>Visibility:</strong>
        <div class="mt-2">{{ $observation->staff_only ? 'Only visible to staff (private)' : 'Visible to all' }}</div>
    </div>

    <div class="mb-3">
        <strong>Notes (private):</strong>
        <div class="message-body">{{ $observation->private_notes ?: 'No private notes.' }}</div>
    </div>

    @php
        $images = collect($observation->image_paths ?? [])->filter()->values();
    @endphp
    @if ($images->isNotEmpty())
        <div class="mb-4">
            <strong>Photos:</strong>
            <div class="message-preview-grid mt-2">
                @foreach ($images as $path)
                    <a href="{{ \App\Support\Uploads::url($path) }}" target="_blank" rel="noopener">
                        <img src="{{ \App\Support\Uploads::url($path) }}" alt="Observation photo">
                    </a>
                @endforeach
            </div>
        </div>
    @endif

    <div class="message-card-footer">
        <span>Posted by {{ $observation->user?->name ?? 'Unknown' }}</span>
        <span>{{ optional($time)->format('l, d F, Y g:i A') }}</span>
    </div>
</div>
@endsection

