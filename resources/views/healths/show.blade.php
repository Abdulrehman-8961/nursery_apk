@extends('layouts.app')

@section('page_heading', 'Health Details')

@section('content')
@php
    $childNames = $health->children->pluck('name')->implode(', ');
@endphp

<div class="section-card">
    <div class="section-header">
        <div>
            <h2 class="section-title">{{ $health->room?->name ?? 'All rooms' }}</h2>
        </div>
    </div>
    <div class="mb-3">
        <strong>Children:</strong>
        {{ $childNames ?: 'None' }}
    </div>
    <div class="mb-3">
        <strong>Type:</strong>
        {{ $health->health_type ?: 'N/A' }}
    </div>
    <div class="mb-3">
        <strong>Note:</strong>
        {{ $health->note ?: 'N/A' }}
    </div>
    <div class="mb-3">
        <strong>Staff only:</strong>
        {{ $health->staff_only ? 'Yes' : 'No' }}
    </div>
    <div class="mb-4">
        <strong>Extra Notes:</strong>
        <div class="message-body">
            {{ $health->extra_note ?: 'No notes.' }}
        </div>
    </div>
    <div class="mb-4">
        <strong>Private Notes:</strong>
        <div class="message-body">
            {{ $health->private_notes ?: 'None' }}
        </div>
    </div>

    @if (!empty($health->image_paths))
        <div class="mb-4">
            <strong>Attachments</strong>
            <div class="message-attachment-grid mt-2">
                @foreach ($health->image_paths as $path)
                    <a class="message-attachment-link" href="{{ \App\Support\Uploads::url($path) }}" data-lightbox="health-attachments">
                        <img src="{{ \App\Support\Uploads::url($path) }}" alt="Health attachment">
                    </a>
                @endforeach
            </div>
        </div>
    @endif

    <div class="message-card-footer">
        <span>Posted by {{ $health->user?->name ?? 'Unknown' }}</span>
        <span>{{ optional($health->recorded_at ?? $health->created_at)->format('l, d F, Y g:i A') }}</span>
    </div>
</div>
@endsection
