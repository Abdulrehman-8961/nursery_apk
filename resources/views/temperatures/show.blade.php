@extends('layouts.app')

@section('page_heading', 'Temperature Details')

@section('content')
@php
    $childNames = $temperature->children->pluck('name')->implode(', ');
    $tempValue = $temperature->value !== null ? number_format((float) $temperature->value, 1) : null;
@endphp

<div class="section-card">
    <div class="section-header">
        <div>
            <h2 class="section-title">{{ $temperature->room?->name ?? 'All rooms' }}</h2>
        </div>
    </div>
    <div class="mb-3">
        <strong>Children:</strong>
        {{ $childNames ?: 'None' }}
    </div>
    <div class="mb-3">
        <strong>Temperature:</strong>
        {{ $tempValue ? $tempValue . ' ' . strtoupper($temperature->unit ?? '') : 'N/A' }}
    </div>
    <div class="mb-3">
        <strong>Note:</strong>
        {{ $temperature->note ?: 'N/A' }}
    </div>
    <div class="mb-3">
        <strong>Staff only:</strong>
        {{ $temperature->staff_only ? 'Yes' : 'No' }}
    </div>
    <div class="mb-4">
        <strong>Extra Notes:</strong>
        <div class="message-body">
            {{ $temperature->extra_note ?: 'No notes.' }}
        </div>
    </div>
    <div class="mb-4">
        <strong>Private Notes:</strong>
        <div class="message-body">
            {{ $temperature->private_notes ?: 'None' }}
        </div>
    </div>

    @if (!empty($temperature->image_paths))
        <div class="mb-4">
            <strong>Attachments</strong>
            <div class="message-attachment-grid mt-2">
                @foreach ($temperature->image_paths as $path)
                    <a class="message-attachment-link" href="{{ \App\Support\Uploads::url($path) }}" data-lightbox="temperature-attachments">
                        <img src="{{ \App\Support\Uploads::url($path) }}" alt="Temperature attachment">
                    </a>
                @endforeach
            </div>
        </div>
    @endif

    <div class="message-card-footer">
        <span>Posted by {{ $temperature->user?->name ?? 'Unknown' }}</span>
        <span>{{ optional($temperature->recorded_at ?? $temperature->created_at)->format('l, d F, Y g:i A') }}</span>
    </div>
</div>
@endsection
