@extends('layouts.app')

@section('page_heading', 'Diary Details')

@section('content')
@php
    $childNames = $diary->children->pluck('name')->implode(', ');
@endphp

<div class="section-card">
    <div class="section-header">
        <div>
            <h2 class="section-title">{{ $diary->room?->name ?? 'All rooms' }}</h2>
        </div>
    </div>
    <div class="mb-3">
        <strong>Children:</strong>
        {{ $childNames ?: 'None' }}
    </div>
    <div class="mb-3">
        <strong>Title:</strong>
        {{ $diary->title ?: ($childNames ? $childNames . ' diary' : 'Diary entry') }}
        @if ($diary->add_to_portfolio)
            <span class="badge bg-success ms-2">Portfolio</span>
        @endif
    </div>
    <div class="mb-4">
        <strong>Notes:</strong>
        <div class="message-body">
            {{ $diary->notes ?: 'No notes.' }}
        </div>
    </div>

    @if (!empty($diary->image_paths))
        <div class="mb-4">
            <strong>Attachments</strong>
            <div class="message-attachment-grid mt-2">
                @foreach ($diary->image_paths as $path)
                    <a class="message-attachment-link" href="{{ \App\Support\Uploads::url($path) }}" data-lightbox="diary-attachments">
                        <img src="{{ \App\Support\Uploads::url($path) }}" alt="Diary attachment">
                    </a>
                @endforeach
            </div>
        </div>
    @endif

    <div class="message-card-footer">
        <span>Posted by {{ $diary->user?->name ?? 'Unknown' }}</span>
        <span>{{ optional($diary->entry_at ?? $diary->created_at)->format('l, d F, Y g:i A') }}</span>
    </div>
</div>
@endsection
