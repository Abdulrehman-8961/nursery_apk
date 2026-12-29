@extends('layouts.app')

@section('page_heading', 'Bottle Details')

@section('content')
<div class="section-card">
    <div class="section-header">
        <div>
            <h2 class="section-title">Bottle</h2>
            <p class="section-subtitle">{{ $bottle->room?->name ?? 'All rooms' }}</p>
        </div>
    </div>

    <div class="mb-3">
        <strong>Children:</strong>
        {{ $bottle->children->pluck('name')->implode(', ') ?: 'None' }}
    </div>
    <div class="mb-3">
        <strong>Details:</strong>
        <div class="mt-2">
            {{ $bottle->quantity ?? '0' }} {{ $bottle->unit ?? 'oz' }} of {{ $bottle->type ?? 'milk' }}
        </div>
    </div>
    <div class="mb-3">
        <strong>Reaction:</strong> {{ $bottle->reaction ?? 'N/A' }}
    </div>
    <div class="mb-3">
        <strong>Note:</strong>
        <div class="mt-2">{{ $bottle->note ?? 'No note' }}</div>
    </div>

    @if (!empty($bottle->image_paths))
        <div class="mb-4">
            <strong>Attachments</strong>
            <div class="message-attachment-grid mt-2">
                @foreach ($bottle->image_paths as $path)
                    <a class="message-attachment-link" href="{{ \App\Support\Uploads::url($path) }}" data-lightbox="bottle-attachments">
                        <img src="{{ \App\Support\Uploads::url($path) }}" alt="Bottle attachment">
                    </a>
                @endforeach
            </div>
        </div>
    @endif

    <div class="message-card-footer">
        <span>Posted by {{ $bottle->user?->name ?? 'Unknown' }}</span>
        <span>{{ optional($bottle->served_at ?? $bottle->created_at)->format('l, d F, Y g:i A') }}</span>
    </div>
</div>
@endsection



