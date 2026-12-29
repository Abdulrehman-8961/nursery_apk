@extends('layouts.app')

@section('page_heading', 'Photo Details')

@section('content')
@php
    $childNames = $photo->children->pluck('name')->implode(', ');
@endphp

<div class="section-card">
    <div class="section-header">
        <div>
            <h2 class="section-title">{{ $photo->room?->name ?? 'All rooms' }}</h2>
        </div>
    </div>
    <div class="mb-3">
        <strong>Children:</strong>
        {{ $childNames ?: 'None' }}
    </div>
    <div class="mb-4">
        <strong>Title:</strong>
        {{ $photo->title ?: ($childNames ? $childNames . ' photos' : 'Photo update') }}
        @if ($photo->add_to_portfolio)
            <span class="badge bg-success ms-2">Portfolio</span>
        @endif
    </div>

    @if (!empty($photo->image_paths))
        <div class="mb-4">
            <strong>Attachments</strong>
            <div class="message-attachment-grid mt-2">
                @foreach ($photo->image_paths as $path)
                    <a class="message-attachment-link" href="{{ \App\Support\Uploads::url($path) }}" data-lightbox="photo-attachments">
                        <img src="{{ \App\Support\Uploads::url($path) }}" alt="Photo attachment">
                    </a>
                @endforeach
            </div>
        </div>
    @else
        <div class="text-muted">No photos uploaded yet.</div>
    @endif

    <div class="message-card-footer">
        <span>Posted by {{ $photo->user?->name ?? 'Unknown' }}</span>
        <span>{{ optional($photo->taken_at ?? $photo->created_at)->format('l, d F, Y g:i A') }}</span>
    </div>
</div>
@endsection
