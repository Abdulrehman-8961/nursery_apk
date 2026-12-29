@extends('layouts.app')

@section('page_heading', 'Behaviour Details')

@section('content')
@php
    $childNames = $behavior->children->pluck('name')->implode(', ');
    $time = $behavior->recorded_at ?? $behavior->created_at;
    $typeMap = [
        'uh_oh' => 'Uh-oh!',
        'good' => 'Good',
        'warning' => 'Warning',
        'excellent' => 'Excellent',
    ];
    $typeLabel = $typeMap[$behavior->behavior_type] ?? ($behavior->behavior_type ?: 'Behaviour');
@endphp

<div class="section-card">
    <div class="section-header">
        <div>
            <h2 class="section-title">Behaviour</h2>
            <p class="section-subtitle">{{ $behavior->room?->name ?? 'All rooms' }}</p>
        </div>
    </div>

    <div class="mb-3">
        <strong>Children:</strong>
        {{ $childNames ?: 'None' }}
    </div>

    <div class="mb-3">
        <strong>When:</strong>
        {{ optional($time)->format('l, d F, Y g:i A') }}
        @if ($behavior->all_day)
            <span class="text-muted">(All day)</span>
        @endif
    </div>

    <div class="mb-3">
        <strong>Type:</strong>
        <div class="mt-2">{{ $typeLabel }}</div>
    </div>

    <div class="mb-3">
        <strong>Behaviour:</strong>
        <div class="mt-2">{{ $behavior->note ?: 'N/A' }}</div>
    </div>

    <div class="mb-3">
        <strong>Notes:</strong>
        <div class="message-body">{{ $behavior->extra_note ?: 'No notes.' }}</div>
    </div>

    <div class="mb-3">
        <strong>Visibility:</strong>
        <div class="mt-2">
            {{ $behavior->staff_only ? 'Only visible to staff (private)' : 'Visible to all' }}
        </div>
    </div>

    <div class="mb-4">
        <strong>Notes (private):</strong>
        <div class="message-body">{{ $behavior->private_notes ?: 'No private notes.' }}</div>
    </div>

    @php
        $images = collect($behavior->image_paths ?? [])->filter()->values();
    @endphp
    @if ($images->isNotEmpty())
        <div class="mb-4">
            <strong>Photos:</strong>
            <div class="message-preview-grid mt-2">
                @foreach ($images as $path)
                    <a href="{{ \App\Support\Uploads::url($path) }}" target="_blank" rel="noopener">
                        <img src="{{ \App\Support\Uploads::url($path) }}" alt="Behaviour photo">
                    </a>
                @endforeach
            </div>
        </div>
    @endif

    <div class="message-card-footer">
        <span>Posted by {{ $behavior->user?->name ?? 'Unknown' }}</span>
        <span>{{ optional($time)->format('l, d F, Y g:i A') }}</span>
    </div>
</div>
@endsection

