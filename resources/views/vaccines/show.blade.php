@extends('layouts.app')

@section('page_heading', 'Vaccine Details')

@section('content')
@php
    $childNames = $vaccine->children->pluck('name')->implode(', ');
@endphp

<div class="section-card">
    <div class="section-header">
        <div>
            <h2 class="section-title">{{ $vaccine->room?->name ?? 'All rooms' }}</h2>
        </div>
    </div>
    <div class="mb-3">
        <strong>Children:</strong>
        {{ $childNames ?: 'None' }}
    </div>
    <div class="mb-3">
        <strong>Vaccine:</strong>
        {{ $vaccine->vaccine ?: 'N/A' }}
    </div>
    <div class="mb-3">
        <strong>Reaction:</strong>
        {{ $vaccine->reaction ?: 'N/A' }}
    </div>
    <div class="mb-3">
        <strong>Note:</strong>
        {{ $vaccine->note ?: 'N/A' }}
    </div>
    <div class="mb-4">
        <strong>Extra Notes:</strong>
        <div class="message-body">
            {{ $vaccine->extra_note ?: 'No notes.' }}
        </div>
    </div>

    @if (!empty($vaccine->image_paths))
        <div class="mb-4">
            <strong>Attachments</strong>
            <div class="message-attachment-grid mt-2">
                @foreach ($vaccine->image_paths as $path)
                    <a class="message-attachment-link" href="{{ \App\Support\Uploads::url($path) }}" data-lightbox="vaccine-attachments">
                        <img src="{{ \App\Support\Uploads::url($path) }}" alt="Vaccine attachment">
                    </a>
                @endforeach
            </div>
        </div>
    @endif

    <div class="message-card-footer">
        <span>Posted by {{ $vaccine->user?->name ?? 'Unknown' }}</span>
        <span>{{ optional($vaccine->recorded_at ?? $vaccine->created_at)->format('l, d F, Y g:i A') }}</span>
    </div>
</div>
@endsection
