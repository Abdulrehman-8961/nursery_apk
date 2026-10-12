@extends('layouts.app')

@section('page_heading', 'Need Details')

@section('content')
@php
    $childNames = $need->children->pluck('name')->implode(', ');
    $time = $need->recorded_at ?? $need->created_at;
    $items = collect($need->need_items ?? [])->filter()->values();
@endphp

<div class="section-card">
    <div class="section-header">
        <div>
            <h2 class="section-title">Need</h2>
            <p class="section-subtitle">{{ $need->room?->name ?? 'All rooms' }}</p>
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
        <strong>Items:</strong>
        @if ($items->isEmpty())
            <div class="mt-2 text-muted">None selected.</div>
        @else
            <div class="mt-2">{{ $items->implode(', ') }}</div>
        @endif
    </div>

    <div class="mb-3">
        <strong>Need:</strong>
        <div class="mt-2">{{ $need->note ?: 'N/A' }}</div>
    </div>

    <div class="mb-4">
        <strong>Extra Notes:</strong>
        <div class="message-body">
            {{ $need->extra_note ?: 'No notes.' }}
        </div>
    </div>

    <div class="message-card-footer">
        <span>Posted by {{ $need->user?->name ?? 'Unknown' }}</span>
        <span>{{ optional($time)->format('l, d F, Y g:i A') }}</span>
    </div>
</div>
@endsection

