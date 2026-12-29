@extends('layouts.app')

@section('page_heading', 'Head Size Details')

@section('content')
@php
    $childNames = $headSize->children->pluck('name')->implode(', ');
@endphp

<div class="section-card">
    <div class="section-header">
        <div>
            <h2 class="section-title">{{ $headSize->room?->name ?? 'All rooms' }}</h2>
        </div>
    </div>
    <div class="mb-3">
        <strong>Children:</strong>
        {{ $childNames ?: 'None' }}
    </div>
    <div class="mb-3">
        <strong>Head Size:</strong>
        {{ $headSize->value ?: 'N/A' }} {{ $headSize->unit ?: '' }}
    </div>
    <div class="mb-3">
        <strong>Note:</strong>
        {{ $headSize->note ?: 'N/A' }}
    </div>
    <div class="mb-4">
        <strong>Extra Notes:</strong>
        <div class="message-body">
            {{ $headSize->extra_note ?: 'No notes.' }}
        </div>
    </div>

    @if (!empty($headSize->image_paths))
        <div class="mb-4">
            <strong>Attachments</strong>
            <div class="message-attachment-grid mt-2">
                @foreach ($headSize->image_paths as $path)
                    <a class="message-attachment-link" href="{{ \App\Support\Uploads::url($path) }}" data-lightbox="head-size-attachments">
                        <img src="{{ \App\Support\Uploads::url($path) }}" alt="Head size attachment">
                    </a>
                @endforeach
            </div>
        </div>
    @endif

    <div class="message-card-footer">
        <span>Posted by {{ $headSize->user?->name ?? 'Unknown' }}</span>
        <span>{{ optional($headSize->recorded_at ?? $headSize->created_at)->format('l, d F, Y g:i A') }}</span>
    </div>
</div>
@endsection
