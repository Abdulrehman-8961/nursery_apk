@extends('layouts.app')

@section('page_heading', 'Height Details')

@section('content')
@php
    $childNames = $height->children->pluck('name')->implode(', ');
@endphp

<div class="section-card">
    <div class="section-header">
        <div>
            <h2 class="section-title">{{ $height->room?->name ?? 'All rooms' }}</h2>
        </div>
    </div>
    <div class="mb-3">
        <strong>Children:</strong>
        {{ $childNames ?: 'None' }}
    </div>
    <div class="mb-3">
        <strong>Height:</strong>
        {{ $height->value ?: 'N/A' }} {{ $height->unit ?: '' }}
    </div>
    <div class="mb-3">
        <strong>Note:</strong>
        {{ $height->note ?: 'N/A' }}
    </div>
    <div class="mb-4">
        <strong>Extra Notes:</strong>
        <div class="message-body">
            {{ $height->extra_note ?: 'No notes.' }}
        </div>
    </div>

    @if (!empty($height->image_paths))
        <div class="mb-4">
            <strong>Attachments</strong>
            <div class="message-attachment-grid mt-2">
                @foreach ($height->image_paths as $path)
                    <a class="message-attachment-link" href="{{ \App\Support\Uploads::url($path) }}" data-lightbox="height-attachments">
                        <img src="{{ \App\Support\Uploads::url($path) }}" alt="Height attachment">
                    </a>
                @endforeach
            </div>
        </div>
    @endif

    <div class="message-card-footer">
        <span>Posted by {{ $height->user?->name ?? 'Unknown' }}</span>
        <span>{{ optional($height->recorded_at ?? $height->created_at)->format('l, d F, Y g:i A') }}</span>
    </div>
</div>
@endsection
