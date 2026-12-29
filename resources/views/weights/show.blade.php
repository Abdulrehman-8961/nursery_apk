@extends('layouts.app')

@section('page_heading', 'Weight Details')

@section('content')
@php
    $childNames = $weight->children->pluck('name')->implode(', ');
@endphp

<div class="section-card">
    <div class="section-header">
        <div>
            <h2 class="section-title">{{ $weight->room?->name ?? 'All rooms' }}</h2>
        </div>
    </div>
    <div class="mb-3">
        <strong>Children:</strong>
        {{ $childNames ?: 'None' }}
    </div>
    <div class="mb-3">
        <strong>Weight:</strong>
        {{ $weight->value ?: 'N/A' }} {{ $weight->unit ?: '' }}
    </div>
    <div class="mb-3">
        <strong>Note:</strong>
        {{ $weight->note ?: 'N/A' }}
    </div>
    <div class="mb-4">
        <strong>Extra Notes:</strong>
        <div class="message-body">
            {{ $weight->extra_note ?: 'No notes.' }}
        </div>
    </div>

    @if (!empty($weight->image_paths))
        <div class="mb-4">
            <strong>Attachments</strong>
            <div class="message-attachment-grid mt-2">
                @foreach ($weight->image_paths as $path)
                    <a class="message-attachment-link" href="{{ \App\Support\Uploads::url($path) }}" data-lightbox="weight-attachments">
                        <img src="{{ \App\Support\Uploads::url($path) }}" alt="Weight attachment">
                    </a>
                @endforeach
            </div>
        </div>
    @endif

    <div class="message-card-footer">
        <span>Posted by {{ $weight->user?->name ?? 'Unknown' }}</span>
        <span>{{ optional($weight->recorded_at ?? $weight->created_at)->format('l, d F, Y g:i A') }}</span>
    </div>
</div>
@endsection
