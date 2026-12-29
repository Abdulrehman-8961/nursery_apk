@extends('layouts.app')

@section('page_heading', 'Nappy Details')

@section('content')
<div class="section-card">
    <div class="section-header">
        <div>
            <h2 class="section-title">Nappy</h2>
            <p class="section-subtitle">{{ $diaper->room?->name ?? 'All rooms' }}</p>
        </div>
    </div>

    <div class="mb-3">
        <strong>Children:</strong>
        {{ $diaper->children->pluck('name')->implode(', ') ?: 'None' }}
    </div>
    <div class="mb-3">
        <strong>Type:</strong> {{ strtoupper(str_replace('_', ' + ', $diaper->type ?? 'N/A')) }}
    </div>
    <div class="mb-3">
        <strong>Notes:</strong>
        <div class="mt-2">{{ $diaper->note ?? 'No note' }}</div>
        @if ($diaper->extra_note)
            <div class="mt-2 text-muted">{{ $diaper->extra_note }}</div>
        @endif
    </div>
    <div class="mb-3">
        <strong>Options:</strong>
        <div class="mt-2">
            @php
                $options = [];
                if ($diaper->open_air_accident) $options[] = 'Open-Air Accident';
                if ($diaper->diaper_cream) $options[] = 'Nappy Cream';
                if ($diaper->diaper_leak) $options[] = 'Nappy Leak';
            @endphp
            {{ $options ? implode(', ', $options) : 'None' }}
        </div>
    </div>
    @if (in_array($diaper->type, ['bm', 'bm_wet', 'wet'], true))
        <div class="mb-3">
            <strong>Quantity:</strong> {{ $diaper->quantity ?? 'N/A' }}
        </div>
    @endif

    @if (in_array($diaper->type, ['bm', 'bm_wet'], true))
        <div class="mb-3">
            <strong>Stool:</strong>
            <div class="mt-2">
                Consistency: {{ $diaper->stool_consistency ?? 'N/A' }}<br>
                Colour: {{ $diaper->stool_color ?? 'N/A' }}
            </div>
        </div>
    @endif

    @if (!empty($diaper->image_paths))
        <div class="mb-4">
            <strong>Attachments</strong>
            <div class="message-attachment-grid mt-2">
                @foreach ($diaper->image_paths as $path)
                    <a class="message-attachment-link" href="{{ \App\Support\Uploads::url($path) }}" data-lightbox="diaper-attachments">
                        <img src="{{ \App\Support\Uploads::url($path) }}" alt="Nappy attachment">
                    </a>
                @endforeach
            </div>
        </div>
    @endif

    <div class="message-card-footer">
        <span>Posted by {{ $diaper->user?->name ?? 'Unknown' }}</span>
        <span>{{ optional($diaper->changed_at ?? $diaper->created_at)->format('l, d F, Y g:i A') }}</span>
    </div>
</div>
@endsection



