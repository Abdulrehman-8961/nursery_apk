@extends('layouts.app')

@section('page_heading', 'Lesson Details')

@section('content')
@php
    $childNames = $lesson->children->pluck('name')->implode(', ');
    $time = $lesson->recorded_at ?? $lesson->created_at;
    $durationHours = intdiv((int) ($lesson->duration_minutes ?? 0), 60);
    $durationMins = (int) ($lesson->duration_minutes ?? 0) % 60;
@endphp

<div class="section-card">
    <div class="section-header">
        <div>
            <h2 class="section-title">Lesson</h2>
            <p class="section-subtitle">{{ $lesson->room?->name ?? 'All rooms' }}</p>
        </div>
    </div>

    <div class="mb-3">
        <strong>Children:</strong>
        {{ $childNames ?: 'None' }}
    </div>

    <div class="mb-3">
        <strong>Start:</strong>
        {{ optional($time)->format('l, d F, Y g:i A') }}
    </div>

    <div class="mb-3">
        <strong>Until:</strong>
        {{ optional($lesson->until_at)->format('l, d F, Y g:i A') ?: 'N/A' }}
    </div>

    <div class="mb-3">
        <strong>Duration:</strong>
        {{ $durationHours }}h {{ $durationMins }}m
    </div>

    <div class="mb-3">
        <strong>Title:</strong>
        <div class="mt-2">{{ $lesson->title ?: 'N/A' }}</div>
    </div>

    <div class="mb-3">
        <strong>Notes:</strong>
        <div class="message-body">{{ $lesson->notes ?: 'No notes.' }}</div>
    </div>

    <div class="mb-3">
        <strong>Visibility:</strong>
        <div class="mt-2">
            {{ $lesson->staff_only ? 'Only visible to staff (private)' : 'Visible to all' }}
        </div>
    </div>

    <div class="mb-4">
        <strong>File:</strong>
        <div class="mt-2">
            @if ($lesson->file_path)
                <a href="{{ \App\Support\Uploads::url($lesson->file_path) }}" target="_blank" rel="noopener">
                    {{ $lesson->original_name ?: 'View file' }}
                </a>
            @else
                No file attached.
            @endif
        </div>
    </div>

    <div class="message-card-footer">
        <span>Posted by {{ $lesson->user?->name ?? 'Unknown' }}</span>
        <span>{{ optional($time)->format('l, d F, Y g:i A') }}</span>
    </div>
</div>
@endsection

