@extends('layouts.app')

@section('page_heading', 'Name To Face Details')

@section('content')
@php
    $childNames = $entry->children->pluck('name')->implode(', ');
    $time = $entry->recorded_at ?? $entry->created_at;
    $locations = collect([
        $entry->target_room ? 'Room' : null,
        $entry->target_playground ? 'Playground' : null,
    ])->filter()->values()->implode(', ');
@endphp

<div class="section-card">
    <div class="section-header">
        <div>
            <h2 class="section-title">Name to Face</h2>
            <p class="section-subtitle">{{ $entry->room?->name ?? 'All rooms' }}</p>
        </div>
    </div>

    <div class="mb-3">
        <strong>When:</strong>
        {{ optional($time)->format('l, d F, Y g:i A') }}
    </div>

    <div class="mb-3">
        <strong>Locations:</strong>
        {{ $locations ?: 'None selected' }}
    </div>

    <div class="mb-3">
        <strong>Selection Mode:</strong>
        {{ $entry->selected_scope === 'in' ? 'In' : 'All' }}
    </div>

    <div class="mb-3">
        <strong>Selected Count:</strong>
        {{ (int) $entry->selected_count }}
    </div>

    <div class="mb-3">
        <strong>Children:</strong>
        {{ $childNames ?: 'None' }}
    </div>

    <div class="mb-4">
        <strong>Notes:</strong>
        <div class="message-body">{{ $entry->note ?: 'No notes.' }}</div>
    </div>

    <div class="message-card-footer">
        <span>Posted by {{ $entry->user?->name ?? 'Unknown' }}</span>
        <span>{{ optional($time)->format('l, d F, Y g:i A') }}</span>
    </div>
</div>
@endsection

