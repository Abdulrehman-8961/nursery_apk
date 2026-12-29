@extends('layouts.app')

@section('page_heading', 'Document Details')

@section('content')
@php
    $childNames = $document->children->pluck('name')->implode(', ');
    $time = $document->recorded_at ?? $document->created_at;
    $isImage = $document->mime_type ? str_starts_with($document->mime_type, 'image/') : false;
@endphp

<div class="section-card">
    <div class="section-header">
        <div>
            <h2 class="section-title">Document</h2>
            <p class="section-subtitle">{{ $document->room?->name ?? 'All rooms' }}</p>
        </div>
    </div>

    <div class="mb-3">
        <strong>Children:</strong>
        {{ $childNames ?: 'None' }}
    </div>

    <div class="mb-3">
        <strong>When:</strong>
        {{ optional($time)->format('l, d F, Y g:i A') }}
    </div>

    <div class="mb-3">
        <strong>Title:</strong>
        {{ $document->title ?: 'N/A' }}
    </div>

    <div class="mb-4">
        <strong>Notes:</strong>
        <div class="message-body">
            {{ $document->notes ?: 'No notes.' }}
        </div>
    </div>

    <div class="mb-4">
        <strong>File:</strong>
        @if ($document->file_path)
            <div class="mt-2">
                <a href="{{ \App\Support\Uploads::url($document->file_path) }}" target="_blank" rel="noopener">
                    {{ $document->original_name ?: 'Download file' }}
                </a>
                @if ($document->file_size)
                    <span class="text-muted small">({{ number_format($document->file_size / 1024, 0) }} KB)</span>
                @endif
                <a class="btn btn-outline-primary btn-sm ms-2" href="{{ route('documents.download', $document) }}">Download</a>
            </div>
            @if ($isImage)
                <div class="message-attachment-grid mt-3">
                    <a class="message-attachment-link" href="{{ \App\Support\Uploads::url($document->file_path) }}" data-lightbox="document-file">
                        <img src="{{ \App\Support\Uploads::url($document->file_path) }}" alt="Document file">
                    </a>
                </div>
            @endif
        @else
            <div class="mt-2 text-muted">No file uploaded.</div>
        @endif
    </div>

    <div class="message-card-footer">
        <span>Posted by {{ $document->user?->name ?? 'Unknown' }}</span>
        <span>{{ optional($time)->format('l, d F, Y g:i A') }}</span>
    </div>
</div>
@endsection
