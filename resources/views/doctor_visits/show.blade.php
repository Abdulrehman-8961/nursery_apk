@extends('layouts.app')

@section('page_heading', 'GP visit Details')

@section('content')
@php
    $childNames = $doctorVisit->children->pluck('name')->implode(', ');
@endphp

<div class="section-card">
    <div class="section-header">
        <div>
            <h2 class="section-title">{{ $doctorVisit->room?->name ?? 'All rooms' }}</h2>
        </div>
    </div>
    <div class="mb-3">
        <strong>Children:</strong>
        {{ $childNames ?: 'None' }}
    </div>
    <div class="mb-3">
        <strong>Doctor:</strong>
        {{ $doctorVisit->doctor ?: 'N/A' }}
    </div>
    <div class="mb-3">
        <strong>Reaction:</strong>
        {{ $doctorVisit->reaction ?: 'N/A' }}
    </div>
    <div class="mb-4">
        <strong>Notes:</strong>
        <div class="message-body">
            {{ $doctorVisit->notes ?: 'No notes.' }}
        </div>
    </div>

    @if (!empty($doctorVisit->image_paths))
        <div class="mb-4">
            <strong>Attachments</strong>
            <div class="message-attachment-grid mt-2">
                @foreach ($doctorVisit->image_paths as $path)
                    <a class="message-attachment-link" href="{{ \App\Support\Uploads::url($path) }}" data-lightbox="doctor-visit-attachments">
                        <img src="{{ \App\Support\Uploads::url($path) }}" alt="GP visit attachment">
                    </a>
                @endforeach
            </div>
        </div>
    @endif

    <div class="message-card-footer">
        <span>Posted by {{ $doctorVisit->user?->name ?? 'Unknown' }}</span>
        <span>{{ optional($doctorVisit->recorded_at ?? $doctorVisit->created_at)->format('l, d F, Y g:i A') }}</span>
    </div>
</div>
@endsection
