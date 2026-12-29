@extends('layouts.app')

@section('page_heading', 'Medicine Details')

@section('content')
@php
    $childNames = $medicine->children->pluck('name')->implode(', ');
@endphp

<div class="section-card">
    <div class="section-header">
        <div>
            <h2 class="section-title">{{ $medicine->room?->name ?? 'All rooms' }}</h2>
        </div>
    </div>
    <div class="mb-3">
        <strong>Children:</strong>
        {{ $childNames ?: 'None' }}
    </div>
    <div class="mb-3">
        <strong>Medicine:</strong>
        {{ $medicine->medicine ?: 'N/A' }}
    </div>
    <div class="mb-3">
        <strong>Quantity:</strong>
        {{ $medicine->quantity ?: 'N/A' }} {{ $medicine->unit ?: '' }}
    </div>
    <div class="mb-4">
        <strong>Extra Notes:</strong>
        <div class="message-body">
            {{ $medicine->extra_note ?: 'No notes.' }}
        </div>
    </div>

    @if (!empty($medicine->image_paths))
        <div class="mb-4">
            <strong>Attachments</strong>
            <div class="message-attachment-grid mt-2">
                @foreach ($medicine->image_paths as $path)
                    <a class="message-attachment-link" href="{{ \App\Support\Uploads::url($path) }}" data-lightbox="medicine-attachments">
                        <img src="{{ \App\Support\Uploads::url($path) }}" alt="Medicine attachment">
                    </a>
                @endforeach
            </div>
        </div>
    @endif

    <div class="message-card-footer">
        <span>Posted by {{ $medicine->user?->name ?? 'Unknown' }}</span>
        <span>{{ optional($medicine->recorded_at ?? $medicine->created_at)->format('l, d F, Y g:i A') }}</span>
    </div>
</div>
@endsection
